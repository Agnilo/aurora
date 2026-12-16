<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use App\Services\Admin\TranslationAdminService;
use App\Services\TranslationService;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class TranslationCsvRoundTripTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['lt' => true, 'en' => true, 'fr' => false] as $code => $active) {
            Language::updateOrCreate(['code' => $code], ['name' => strtoupper($code), 'is_active' => $active, 'is_default' => $code === 'lt']);
        }
        TranslationGroup::firstOrCreate(['key' => 'csv_roundtrip'], ['name' => 'CSV test']);
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    private function add(string $code, string $value): Translation
    {
        return Translation::create(['group' => 'csv_roundtrip', 'key' => 'hello', 'language_code' => $code, 'value' => $value]);
    }

    public function test_export_includes_missing_inactive_language_without_creating_rows(): void
    {
        $this->add('lt', 'Labas');
        $this->add('en', "Hello, \"world\"\nAgain");
        $handle = fopen('php://temp', 'w+');
        $this->assertIsResource($handle);
        $values = [];
        try {
            app(TranslationAdminService::class)->export($handle);
            rewind($handle);
            $this->assertSame(['group', 'key', 'language_code', 'value'], fgetcsv($handle, 0, ',', '"', ''));
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($row[0] === 'csv_roundtrip' && $row[1] === 'hello') {
                    $values[$row[2]] = $row[3];
                }
            }
        } finally {
            fclose($handle);
        }
        $this->assertSame('Labas', $values['lt']);
        $this->assertSame("Hello, \"world\"\nAgain", $values['en']);
        $this->assertSame('', $values['fr']);
        $this->assertDatabaseMissing('translations', ['group' => 'csv_roundtrip', 'language_code' => 'fr']);
    }

    public function test_import_updates_existing_ids_skips_blanks_and_flushes_cache(): void
    {
        $lt = $this->add('lt', 'Labas');
        $en = $this->add('en', 'Hello');
        app(TranslationService::class)->flushCache();
        app()->setLocale('lt');
        $this->assertSame('Labas', t('csv_roundtrip.hello'));
        $path = tempnam(sys_get_temp_dir(), 'aurora-csv-');
        $this->assertIsString($path);
        file_put_contents($path, "\xEF\xBB\xBFgroup,key,language_code,value\ncsv_roundtrip,hello,lt,Sveiki\ncsv_roundtrip,hello,en,\ncsv_roundtrip,hello,fr,Bonjour\ncsv_roundtrip,blank,fr,   \ncsv_roundtrip,unknown,xx,No\n");
        try {
            $summary = app(TranslationAdminService::class)->import($path, overwrite: true);
            $this->assertSame(['added' => 1, 'updated' => 1, 'skipped' => 2, 'invalid' => 1, 'groups' => 0], $summary);
            $again = app(TranslationAdminService::class)->import($path, overwrite: true);
            $this->assertSame(0, $again['added']);
            $this->assertSame(0, $again['updated']);
        } finally {
            unlink($path);
        }
        $this->assertDatabaseHas('translations', ['id' => $lt->id, 'value' => 'Sveiki']);
        $this->assertDatabaseHas('translations', ['id' => $en->id, 'value' => 'Hello']);
        $this->assertDatabaseHas('translations', ['group' => 'csv_roundtrip', 'key' => 'hello', 'language_code' => 'fr', 'value' => 'Bonjour']);
        $this->assertDatabaseMissing('translations', ['group' => 'csv_roundtrip', 'key' => 'blank']);
        $this->assertSame('Sveiki', t('csv_roundtrip.hello'));
    }

    public function test_admin_http_import_overwrites_existing_translation(): void
    {
        $existing = $this->add('lt', 'Labas');
        $csv = "group,key,language_code,value\ncsv_roundtrip,hello,lt,Sveiki\n";
        $this->post('/lt/admin/translations/import', ['file' => UploadedFile::fake()->createWithContent('translations.csv', $csv)])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('translations', ['id' => $existing->id, 'value' => 'Sveiki']);
    }
}
