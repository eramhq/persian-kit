<?php

namespace PersianKit\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use PersianKit\Dependencies\Eram\Abzar\Validation\LegalId;
use PersianKit\Modules\WooCommerce\CallForPrice;
use PersianKit\Modules\WooCommerce\CheckoutInputNormalizer;
use PersianKit\Modules\WooCommerce\CheckoutValidator;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/src/functions.php';

class EnhancementsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        Functions\when('__')->returnArg();
        Functions\when('wp_strip_all_tags')->alias('strip_tags');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_number_to_words_accepts_decimal_strings(): void
    {
        $this->assertSame('یکصد و بیست و سه ممیز پنج', persian_kit_number_to_words('۱۲۳٫۵'));
    }

    public function test_currency_parse_handles_persian_toman_strings(): void
    {
        $amount = persian_kit_currency_parse('۱،۵۰۰،۰۰۰ تومان');

        $this->assertSame(1500000, $amount->inToman());
        $this->assertSame(15000000, $amount->inRials());
    }

    public function test_call_for_price_accepts_tel_links(): void
    {
        $this->assertSame('02112345678', CallForPrice::sanitizeLink('tel:02112345678'));
        $this->assertSame('+982112345678', CallForPrice::sanitizeLink('TEL:+۹۸۲۱۱۲۳۴۵۶۷۸'));
    }

    public function test_checkout_validator_mobile_only_rejects_landlines(): void
    {
        $validator = new CheckoutValidator(true);

        $landline = $validator->addressErrors(['country' => 'IR', 'phone' => '02188776655'], 'billing');
        $mobile   = $validator->addressErrors(['country' => 'IR', 'phone' => '09123456789'], 'billing');

        $this->assertArrayHasKey('phone', $landline);
        $this->assertSame([], $mobile);
    }

    public function test_national_id_error_accepts_legal_id_when_enabled(): void
    {
        $legalId = LegalId::fake();

        $this->assertNotNull(CheckoutValidator::nationalIdError($legalId, false));
        $this->assertNull(CheckoutValidator::nationalIdError($legalId, true));
    }

    public function test_checkout_normalizer_normalizes_phone_to_local_and_supports_e164_filter(): void
    {
        $normalizer = new CheckoutInputNormalizer();

        $this->assertSame('09123456789', $normalizer->normalizePhone('+۹۸ ۹۱۲-۳۴۵-۶۷۸۹', 'IR'));
        $this->assertSame('+1 555-123-4567', $normalizer->normalizePhone('+۱ ۵۵۵-۱۲۳-۴۵۶۷', 'US'));
        $this->assertSame('OFF20', $normalizer->normalizeCouponCode('OFF۲۰'));

        Filters\expectApplied('persian_kit_woocommerce_phone_format')->once()->andReturn('e164');
        $this->assertSame('+989123456789', $normalizer->normalizePhone('۰۹۱۲۳۴۵۶۷۸۹', 'IR'));
    }
}
