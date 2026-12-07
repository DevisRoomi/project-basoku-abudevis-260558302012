<?php

namespace App\Support;

class ChatMarkdownFormatter
{
    /**
     * Konversi teks Markdown balasan konsultan AI menjadi HTML aman (XSS-escaped terlebih dulu)
     * dengan whitelist ketat HANYA untuk tautan WhatsApp resmi kios BASOKU.
     */
    public static function toSafeHtml(string $rawMessage, ?string $allowedWaDigits = null): string
    {
        $escapedHtml = htmlspecialchars($rawMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $formattedHtml = preg_replace('/^#{1,3}\s+(.+)$/m', '<span class="block font-bold text-[#2D4235] mt-2 mb-0.5">$1</span>', $escapedHtml) ?? $escapedHtml;
        $formattedHtml = preg_replace('/^\s*[-*_]{3,}\s*$/m', '<hr class="my-2 border-[#26221E]/15">', $formattedHtml) ?? $formattedHtml;
        $formattedHtml = preg_replace('/^\s*[\*\-]\s+/m', '&bull; ', $formattedHtml) ?? $formattedHtml;
        $formattedHtml = preg_replace('/\*\*(.+?)\*\*/s', '<strong class="font-bold text-[#26221E]">$1</strong>', $formattedHtml) ?? $formattedHtml;
        $formattedHtml = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em class="italic">$1</em>', $formattedHtml) ?? $formattedHtml;
        $formattedHtml = preg_replace('/`([^`]+)`/', '<code class="px-1 py-0.5 rounded bg-[#F4EFE6] text-[11px] font-mono">$1</code>', $formattedHtml) ?? $formattedHtml;

        $kioskWaDigits = $allowedWaDigits !== null
            ? CheckoutHelper::canonicalPhoneDigits($allowedWaDigits)
            : CheckoutHelper::kioskWhatsAppDigits();

        if ($kioskWaDigits !== '') {
            $quotedKioskDigits = preg_quote($kioskWaDigits, '/');
            $formattedHtml = preg_replace(
                '/\[([^\]]+)\]\((https:\/\/wa\.me\/'.$quotedKioskDigits.'(?![0-9])(?:\?text=[A-Za-z0-9%._~+\-]+)?)\)/',
                '<a href="$2" target="_blank" rel="noopener noreferrer" class="underline decoration-[#2D4235]/60 font-bold text-[#2D4235] hover:text-[#8B231A]">$1</a>',
                $formattedHtml
            ) ?? $formattedHtml;
            $formattedHtml = preg_replace(
                '/(?<!href=")(?<!>)(https:\/\/wa\.me\/'.$quotedKioskDigits.'(?![0-9])(?:\?text=[A-Za-z0-9%._~+\-]+)?)/',
                '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline decoration-[#2D4235]/60 font-bold text-[#2D4235] hover:text-[#8B231A] break-all">$1</a>',
                $formattedHtml
            ) ?? $formattedHtml;
        }

        return nl2br($formattedHtml);
    }
}
