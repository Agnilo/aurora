<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

final class LegalDocumentController extends Controller
{
    public function show(string $locale, string $document): Response
    {
        // Drafts must not be published before the release review is complete.
        abort_unless(app()->environment(['local', 'testing']), 404);
        $documentLocale = in_array($locale, ['lt', 'en'], true) ? $locale : 'lt';
        abort_unless(in_array($document, ['privacy', 'terms', 'cookies'], true), 404);

        $path = base_path('docs/legal/' . $documentLocale . '/' . $document . '.md');
        abort_unless(is_file($path) && is_readable($path), 404);
        $markdown = file_get_contents($path);
        abort_if($markdown === false, 404);
        // The translated UI supplies the single page heading.
        $markdown = preg_replace('/^# [^\r\n]+\r?\n/', '', $markdown, 1) ?? $markdown;
        $html = new HtmlString(Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));

        return response()->view('legal.show', compact('document', 'html', 'documentLocale'))
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
