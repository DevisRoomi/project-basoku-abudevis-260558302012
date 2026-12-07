<?php

namespace Tests\Unit;

use App\Support\CheckoutHelper;
use PHPUnit\Framework\TestCase;

class CheckoutHelperTest extends TestCase
{
    public function test_normalize_phone_strips_spaces_dashes_dots_and_parentheses(): void
    {
        $this->assertSame('+6285122797969', CheckoutHelper::normalizePhone(' +62 (851) 2279-7969 '));
        $this->assertSame('081234567890', CheckoutHelper::normalizePhone('0812.3456-7890'));
        $this->assertSame('', CheckoutHelper::normalizePhone('   '));
        $this->assertSame('', CheckoutHelper::normalizePhone(null));
    }

    public function test_canonical_phone_digits_converts_local_and_international_formats_to_62(): void
    {
        $this->assertSame('6285122797969', CheckoutHelper::canonicalPhoneDigits('0851-2279-7969'));
        $this->assertSame('6285122797969', CheckoutHelper::canonicalPhoneDigits('+62 851 2279 7969'));
        $this->assertSame('6285122797969', CheckoutHelper::canonicalPhoneDigits('6285122797969'));
        $this->assertSame('6285122797969', CheckoutHelper::canonicalPhoneDigits('85122797969'));
        $this->assertSame('', CheckoutHelper::canonicalPhoneDigits('---'));
        $this->assertSame('', CheckoutHelper::canonicalPhoneDigits(null));
    }

    public function test_normalize_indonesian_decimal_handles_thousands_commas_and_small_decimals(): void
    {
        $this->assertSame(10000.0, CheckoutHelper::normalizeIndonesianDecimal('10.000'));
        $this->assertSame(140000.5, CheckoutHelper::normalizeIndonesianDecimal('140.000,50'));
        $this->assertSame(12.5, CheckoutHelper::normalizeIndonesianDecimal('12,5'));
        $this->assertSame(0.5, CheckoutHelper::normalizeIndonesianDecimal('0.500'));
        $this->assertSame(15000.0, CheckoutHelper::normalizeIndonesianDecimal(15000));
        $this->assertNull(CheckoutHelper::normalizeIndonesianDecimal(''));
        $this->assertNull(CheckoutHelper::normalizeIndonesianDecimal('bukan-angka'));
        $this->assertNull(CheckoutHelper::normalizeIndonesianDecimal(null));
    }

    public function test_format_order_code_pads_legacy_integer_ids(): void
    {
        $this->assertSame('#BSK-00007', CheckoutHelper::formatOrderCode(7));
        $this->assertSame('#BSK-12345', CheckoutHelper::formatOrderCode(12345));
    }
}
