<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RichTextSafetyTest extends TestCase
{
    private function rich(array $nodes): string
    {
        return RichText::PREFIX . json_encode($nodes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function test_plain_html_is_escaped(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', RichText::render('<script>alert(1)</script>'));
    }

    public function test_supported_formatting_is_rendered(): void
    {
        $this->assertSame('<p><strong>Bold</strong><em>Italic</em></p>', RichText::render($this->rich([['p', [], [['strong', [], ['Bold']], ['em', [], ['Italic']]]]])));
    }

    #[DataProvider('unsafeLinks')]
    public function test_unsafe_link_is_rendered_as_text_without_href(string $url): void
    {
        $this->assertSame('<span>Link</span>', RichText::render($this->rich([['a', ['href' => $url], ['Link']]])));
    }
    public static function unsafeLinks(): array
    {
        return [['javascript:alert(1)'], ['data:text/html,test'], ['file:///C:/test'], ['//example.com'], ["https://example.com/\npath"], ['https://example.com/with space'], ['http://']];
    }

    public function test_https_link_uses_safe_external_link_attributes(): void
    {
        $html = RichText::render($this->rich([['a', ['href' => 'https://example.com/?a=1&b=2', 'onclick' => 'alert(1)'], ['Link']]]));
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function test_unapproved_tags_and_attributes_are_removed(): void
    {
        $html = RichText::render($this->rich([['iframe', ['src' => 'https://example.com'], ['Text']], ['span', ['color' => 'red', 'background' => 'url(x)', 'onclick' => 'alert(1)'], ['Safe']]]));
        $this->assertSame('Text<span>Safe</span>', $html);
    }

    public function test_approved_colors_are_preserved(): void
    {
        $html = RichText::render($this->rich([['span', ['color' => '#28222c', 'background' => '#eae5e3'], ['Text']]]));
        $this->assertSame('<span style="color:#28222c;background-color:#eae5e3;">Text</span>', $html);
    }

    public function test_empty_rich_text_normalizes_to_null(): void
    {
        $this->assertNull(RichText::normalize($this->rich([['p', [], [" \n", ['br', [], []]]]])));
    }

    public function test_malformed_json_is_escaped_not_executed(): void
    {
        $raw = RichText::PREFIX . '<img src=x onerror=alert(1)>';
        $this->assertStringNotContainsString('<img', RichText::render($raw));
        $this->assertStringContainsString('&lt;img', RichText::render($raw));
    }
}
