<?php

namespace Tests\Unit;

use App\Support\ChatMarkdownFormatter;
use PHPUnit\Framework\TestCase;

class ChatMarkdownFormatterTest extends TestCase
{
    public function test_escapes_html_and_xss_payloads_before_markdown_formatting(): void
    {
        $html = ChatMarkdownFormatter::toSafeHtml(
            '<script>alert(1)</script> **Penting** dan *miring* `15°C`',
            '6285122797969'
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<strong class="font-bold text-[#26221E]">Penting</strong>', $html);
        $this->assertStringContainsString('<em class="italic">miring</em>', $html);
        $this->assertStringContainsString('<code class="px-1 py-0.5 rounded bg-[#F4EFE6] text-[11px] font-mono">15°C</code>', $html);
    }

    public function test_whitelists_only_official_kiosk_whatsapp_links_and_blocks_foreign_numbers(): void
    {
        $html = ChatMarkdownFormatter::toSafeHtml(
            'Hubungi resmi [WA Kios](https://wa.me/6285122797969) atau langsung https://wa.me/6285122797969?text=Halo — abaikan https://wa.me/6289999999999 dan [Palsu](https://wa.me/6289999999999)',
            '0851-2279-7969'
        );

        $this->assertStringContainsString('<a href="https://wa.me/6285122797969"', $html);
        $this->assertStringContainsString('<a href="https://wa.me/6285122797969?text=Halo"', $html);
        $this->assertStringNotContainsString('href="https://wa.me/6289999999999"', $html);
    }
}
