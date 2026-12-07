<?php
declare(strict_types=1);

// Run from the Aurora repository root. Validate every anchor before writing.
$root = getcwd();
if (!$root || !is_file($root.'/artisan')) { fwrite(STDERR, "Run in Aurora project root.\n"); exit(1); }
$writes = [];
function editFile(string $path, callable $transform): void {
    global $root,$writes;
    $full=$root.'/'.$path;
    $original=file_get_contents($full);
    if ($original===false) { throw new RuntimeException('Missing '.$path); }
    $text=str_replace("\r\n","\n",$original);
    $new=$transform($text);
    if ($new!==$text) { $writes[$full]=str_contains($original,"\r\n")?str_replace("\n","\r\n",$new):$new; }
}
function replaceOnce(string $text,string $old,string $new): string {
    if (str_contains($text,$new)) { return $text; }
    if (substr_count($text,$old)!==1) { throw new RuntimeException('Expected exactly one anchor: '.substr($old,0,110)); }
    return str_replace($old,$new,$text);
}
try {
    editFile('resources/views/components/mascot.blade.php', static function(string $s):string {
        $s=replaceOnce($s,"'staticRoom' => false])","'staticRoom' => false, 'subject' => null])");
        $s=replaceOnce($s,'$isLink = $customizable &&','$isLink = $subject === null && $customizable &&');
        return replaceOnce($s,'$service->renderForDisplay(auth()->user(), $selection, $pose)','$service->renderForDisplay($subject ?? auth()->user(), $selection, $pose)');
    });
    editFile('resources/views/public/stats.blade.php',static function(string $s):string {
        $old='    <div class="pr-panel pr-stats">';
        $new=<<<'BLADE'
    <section class="pr-panel pp-mascot-panel" aria-labelledby="pp-mascot-title" data-public-mascot>
        <h2 id="pp-mascot-title" class="pr-section-title">{{ t('mascot.title') }}</h2>
        <div class="pp-mascot-stage" data-mascot-scene="pending">
            <x-mascot :subject="$user" :customizable="false" />
            <div class="aurora-mascot-scene-placeholder" aria-hidden="true"><span class="aps-shape"></span></div>
            <div class="aurora-mascot-scene-error" role="status">{{ t('mascot.preview_error') }}</div>
            @if(false){{-- no edit actions or private inventory are rendered here --}}@endif
        </div>
    </section>
    <div class="pr-panel pr-stats">
BLADE;
        $new=str_replace("            @if(false){{-- no edit actions or private inventory are rendered here --}}@endif\n",'', $new);
        return replaceOnce($s,$old,$new);
    });
    editFile('resources/css/frontend/pages/public.css',static function(string $s):string {
        $css=<<<'CSS'

/* Public profile: read-only companion scene; scoped to this page. */
.public-profile-page .pr-sidebar {
    display: grid;
    gap: 22px;
}

.public-profile-page .pp-mascot-panel {
    min-width: 0;
}

.public-profile-page .pp-mascot-stage {
    position: relative;
    isolation: isolate;
    width: 100%;
    aspect-ratio: 1;
    border-radius: var(--radius-md, 13px);
    overflow: hidden;
    background: var(--color-bg-soft, #f4f0ed);
}

.public-profile-page .pp-mascot-stage .aurora-mascot-stack {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    transform: none;
    isolation: isolate;
    pointer-events: none;
}

.public-profile-page .pp-mascot-stage .aurora-mascot-stack:has(> [data-mascot-layer="background"]) > .aurora-mascot-layer:not([data-mascot-layer="background"]) {
    inset: auto;
    left: 15%;
    bottom: 12%;
    width: 70%;
    height: 70%;
}

.public-profile-page .pp-mascot-stage > .aps-shape {
    position: absolute;
    inset: 15%;
    border-radius: var(--radius-md, 13px);
}
CSS;
        return str_contains($s,'/* Public profile: read-only companion scene;')?$s:rtrim($s)."\n".$css."\n";
    });
    $skeleton='<section class="pr-panel pp-mascot-panel"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><div class="pp-mascot-stage"><span class="aps-shape"></span></div></section>';
    $anchor='<aside class="pr-sidebar aps-profile-game"><div class="pr-panel pr-stats">';
    $replacement='<aside class="pr-sidebar aps-profile-game">'.$skeleton.'<div class="pr-panel pr-stats">';
    editFile('resources/views/components/profile-skeletons.blade.php',static fn(string $s):string=>replaceOnce($s,$anchor,$replacement));
    editFile('resources/js/generated/page-skeletons.json',static function(string $s)use($anchor,$replacement):string {
        $data=json_decode($s,true,512,JSON_THROW_ON_ERROR);
        if (!is_string($data['public-profile']??null)) { throw new RuntimeException('Missing public-profile skeleton'); }
        $updated=replaceOnce($data['public-profile'],$anchor,$replacement);
        if ($updated===$data['public-profile']) return $s;
        // Match the exact JSON encoding used in the existing generated file.
        $old=substr(json_encode($anchor,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),1,-1);
        $new=substr(json_encode($replacement,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),1,-1);
        if (!str_contains($s,$old)) {
            $old=substr(json_encode($anchor,JSON_THROW_ON_ERROR),1,-1);
            $new=substr(json_encode($replacement,JSON_THROW_ON_ERROR),1,-1);
        }
        $result=replaceOnce($s,$old,$new);
        if (json_decode($result,true,512,JSON_THROW_ON_ERROR)['public-profile']!==$updated) throw new RuntimeException('Unexpected generated skeleton result');
        return $result;
    });
    editFile('tests/Feature/PublicProfilePrivacyTest.php',static function(string $s):string {
        $method=<<<'TEST'
    public function test_public_mascot_uses_profile_owner_not_viewer_and_is_read_only(): void
    {
        $viewer = $this->onboardedUser();
        $owner = $this->onboardedUser();
        DB::table('community_participants')->insert([
            ['user_id' => $viewer->id, 'joined_at' => now()],
            ['user_id' => $owner->id, 'joined_at' => now()],
        ]);
        $this->partialMock(\App\Services\MascotService::class, function (\Mockery\MockInterface $mock) use ($owner): void {
            $mock->shouldReceive('renderForDisplay')->once()
                ->withArgs(fn($subject, $selection, $pose): bool => $subject instanceof \App\Models\User && $subject->is($owner) && $selection === null && $pose === null)
                ->andReturn(['mode' => 'layered', 'image' => null, 'layers' => ['body' => 'images/mascot/public-profile-owner-test.png']]);
        });
        $url = route('public.show', ['locale' => 'lt', 'user' => $owner->id]);
        $this->actingAs($viewer)->get($url)->assertOk()
            ->assertSee('data-public-mascot', false)
            ->assertSee('images/mascot/public-profile-owner-test.png', false)
            ->assertDontSee('aurora-mascot-edit-indicator', false);
        DB::table('community_participants')->where('user_id', $owner->id)->delete();
        $this->get($url)->assertNotFound();
    }

    public function test_hidden_viewer_does_not_render_public_mascot_panel(): void
    {
        $owner = $this->onboardedUser();
        $owner->preferences()->updateOrCreate(['user_id' => $owner->id], ['gamification_level' => 'hidden']);
        $this->actingAs($owner)->get(route('public.show', ['locale' => 'lt', 'user' => $owner->id]))
            ->assertOk()->assertDontSee('data-public-mascot', false);
    }

TEST;
        if(str_contains($s,'test_public_mascot_uses_profile_owner_not_viewer_and_is_read_only')) return $s;
        $anchor='    public function test_owner_can_preview_profile_without_community_membership(): void';
        return replaceOnce($s,$anchor,$method.$anchor);
    });
    foreach($writes as $file=>$content) { if(file_put_contents($file,$content)===false)throw new RuntimeException('Write failed: '.$file); echo 'Updated '.substr($file,strlen($root)+1).PHP_EOL; }
    echo $writes?'Public mascot patch applied.':'Already applied.'; echo PHP_EOL;
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
