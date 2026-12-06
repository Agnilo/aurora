<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Explicit one-time price refresh; normal DatabaseSeeder still preserves admin edits. */
final class MascotPriceBalanceSeeder extends Seeder
{
    public function run(): void
    {
        $raw = file_get_contents(database_path('data/mascot-price-balance.json'));
        if ($raw === false) {
            throw new RuntimeException('Missing mascot price balance data.');
        }
        $rules = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $messages = DB::transaction(function () use ($rules): array {
            $messages = [];
            $changed = 0;
            $protected = [];
            foreach (DB::table('mascot_character_defaults')->get() as $default) {
                $protected[$default->slot . ':' . $default->item_key] = true;
            }
            foreach (array_merge([config('mascot.defaults', [])], array_values(config('mascot.character_defaults', []))) as $defaults) {
                foreach ($defaults as $slot => $key) {
                    if (is_string($key)) {
                        $protected[$slot . ':' . $key] = true;
                    }
                }
            }
            foreach ($rules as $rule) {
                $identity = $rule['slot'] . ':' . $rule['key'];
                $query = DB::table('mascot_items')->where('slot', $rule['slot'])->where('key', $rule['key']);
                $item = (clone $query)->lockForUpdate()->first();
                if (!$item) {
                    $messages[] = "Skipped missing item: $identity";
                    continue;
                }
                if ((int) $item->price === $rule['new']) {
                    continue;
                }
                if ((int) $item->price !== $rule['old'] || ($rule['new'] > 0 && isset($protected[$identity]))) {
                    $messages[] = "Skipped customized/default item: $identity";
                    continue;
                }
                $changed += $query->where('price', $rule['old'])->update(['price' => $rule['new'], 'updated_at' => now()]);
            }
            $messages[] = "A.7 database: $changed prices changed.";
            return $messages;
        });
        foreach ($messages as $message) {
            $this->command?->info($message);
        }
    }
}
