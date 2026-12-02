<?php

namespace Tests\Feature;

use App\Models\TaskPriority;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\AuroraModuleTestCase;

#[Group('performance')]
class PerformanceMeasurementTest extends AuroraModuleTestCase
{
    public function test_private_page_performance_with_increasing_activity_counts(): void
    {
        $priority = TaskPriority::where('name', 'Medium')->firstOrFail();
        $today = today('Europe/Vilnius')->toDateString();
        $pages = [
            'dashboard' => '/lt/dashboard',
            'goals' => '/lt/plans?tab=goals',
            'tasks' => '/lt/plans?tab=tasks',
            'habits' => '/lt/plans?tab=habits',
            'calendar' => '/lt/calendar?date=' . $today,
            'progress' => '/lt/progress',
        ];
        $sizes = [
            ['small', 10, 3, 2],
            ['large', 250, 25, 25],
        ];
        $previous = [0, 0, 0];
        $results = [];

        foreach ($sizes as [$size, $tasks, $habits, $goals]) {
            for ($i = $previous[2]; $i < $goals; $i++) {
                $this->goal(['title' => 'Performance goal ' . $i, 'deadline' => $today]);
            }
            for ($i = $previous[0]; $i < $tasks; $i++) {
                $this->task([
                    'title' => 'Performance task ' . $i,
                    'priority_id' => $priority->id,
                    'scheduled_on' => $today,
                    'completed_at' => $i % 5 === 0 ? now() : null,
                ]);
            }
            for ($i = $previous[1]; $i < $habits; $i++) {
                $habit = $this->habit([
                    'title' => 'Performance habit ' . $i,
                    'priority_id' => $priority->id,
                    'points' => 10,
                ]);
                if ($i % 5 === 0) {
                    $habit->completions()->create([
                        'period_start' => $habit->period(),
                        'category_id' => $this->area->id,
                        'completed_at' => now(),
                        'awarded_xp' => 10,
                    ]);
                }
            }
            $previous = [$tasks, $habits, $goals];
            $this->assertDatabaseCount('tasks', $tasks);
            $this->assertDatabaseCount('habits', $habits);
            $this->assertDatabaseCount('goals', $goals);

            foreach (['manual', 'system'] as $mode) {
                $this->preference(['xp_mode' => $mode, 'gamification_level' => 'subtle']);
                foreach ($pages as $page => $url) {
                    // Exclude the first request (template/translation warm-up and XP reconciliation).
                    $this->actingAs($this->owner->fresh())->get($url)->assertOk();
                    $times = $counts = $sqlTimes = $bytes = [];
                    $shapes = [];
                    for ($sample = 0; $sample < 3; $sample++) {
                        $this->actingAs($this->owner->fresh());
                        DB::flushQueryLog();
                        DB::enableQueryLog();
                        try {
                            $start = hrtime(true);
                            $response = $this->get($url);
                            $elapsed = (hrtime(true) - $start) / 1e6;
                            $queries = DB::getQueryLog();
                        } finally {
                            DB::disableQueryLog();
                            DB::flushQueryLog();
                        }
                        $response->assertOk();
                        $body = $response->getContent();
                        $this->assertIsString($body);
                        $this->assertNotSame('', $body);
                        $times[] = $elapsed;
                        $counts[] = count($queries);
                        $sqlTimes[] = array_sum(array_column($queries, 'time'));
                        $bytes[] = strlen($body);
                        foreach ($queries as $query) {
                            $sql = $query['query'];
                            $shapes[$sql] = ($shapes[$sql] ?? 0) + 1;
                        }
                    }
                    arsort($shapes);
                    $results[] = [
                        'size' => $size, 'mode' => $mode, 'page' => $page,
                        'median_ms' => round($this->median($times), 2),
                        'max_ms' => round(max($times), 2),
                        'median_queries' => $this->median($counts),
                        'max_queries' => max($counts),
                        'median_sql_ms' => round($this->median($sqlTimes), 2),
                        'median_html_bytes' => $this->median($bytes),
                        'repeated_sql' => array_slice($shapes, 0, 3, true),
                    ];
                }
            }
        }

        fwrite(STDOUT, "\nPerformance measurements (3 warm samples per page, isolated SQLite memory DB):\n");
        fwrite(STDOUT, "size,mode,page,median_ms,max_ms,median_queries,max_queries,median_sql_ms,median_html_bytes\n");
        foreach ($results as $row) {
            $data = $row;
            unset($data['repeated_sql']);
            fwrite(STDOUT, implode(',', $data) . "\n");
        }
        fwrite(STDOUT, "\nMost repeated SQL statements for large datasets (counts across three requests):\n");
        foreach ($results as $row) {
            if ($row['size'] !== 'large') {
                continue;
            }
            fwrite(STDOUT, $row['mode'] . '/' . $row['page'] . "\n");
            foreach ($row['repeated_sql'] as $sql => $count) {
                fwrite(STDOUT, $count . ' x ' . preg_replace('/\s+/', ' ', $sql) . "\n");
            }
        }
        $this->assertCount(24, $results);
    }

    private function median(array $values): float
    {
        sort($values, SORT_NUMERIC);
        return (float) $values[intdiv(count($values), 2)];
    }
}
