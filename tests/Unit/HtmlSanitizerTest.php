<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_keeps_basic_formatting(): void
    {
        $html = '<h2>Returns</h2><p>Within <strong>7 days</strong>, <em>unused</em>.</p><ul><li>One</li></ul>';

        $this->assertSame($html, HtmlSanitizer::clean($html));
    }

    public function test_removes_scripts_styles_and_event_handlers(): void
    {
        $clean = HtmlSanitizer::clean('<p onclick="alert(1)" style="color:red" class="x">Hi</p><script>alert(1)</script><style>p{}</style><iframe src="https://x"></iframe>');

        $this->assertSame('<p>Hi</p>', $clean);
    }

    public function test_unwraps_unknown_tags_but_keeps_text(): void
    {
        $this->assertSame('<p>Hello world</p>', HtmlSanitizer::clean('<div><p>Hello <font color="red">world</font></p></div>'));
    }

    public function test_strips_dangerous_link_schemes(): void
    {
        foreach (['javascript:alert(1)', ' JaVaScRiPt:alert(1)', "java\tscript:alert(1)", 'javascript&colon;alert(1)', 'data:text/html,x', 'vbscript:x'] as $href) {
            $clean = HtmlSanitizer::clean('<a href="' . $href . '">x</a>');
            $this->assertStringNotContainsString('href', $clean, $href);
        }
    }

    public function test_keeps_safe_links_and_secures_new_tabs(): void
    {
        $this->assertSame('<a href="mailto:info@amsukham.com">mail</a>', HtmlSanitizer::clean('<a href="mailto:info@amsukham.com">mail</a>'));
        $this->assertSame('<a href="/contact">c</a>', HtmlSanitizer::clean('<a href="/contact">c</a>'));
        $this->assertSame(
            '<a href="https://example.com" target="_blank" rel="noopener noreferrer">e</a>',
            HtmlSanitizer::clean('<a href="https://example.com" target="_blank" rel="opener">e</a>')
        );
    }

    public function test_handles_empty_input_and_utf8(): void
    {
        $this->assertSame('', HtmlSanitizer::clean(null));
        $this->assertSame('', HtmlSanitizer::clean('   '));
        $this->assertSame('<p>₹5000 – साड़ी</p>', HtmlSanitizer::clean('<p>₹5000 – साड़ी</p>'));
    }
}
