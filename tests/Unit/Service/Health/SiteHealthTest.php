<?php

namespace PersianKit\Tests\Unit\Service\Health;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery;
use PersianKit\Core\ConflictDetector;
use PersianKit\Core\SettingsManager;
use PersianKit\Service\Health\SiteHealth;
use PHPUnit\Framework\TestCase;

class SiteHealthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        if (!defined('PERSIAN_KIT_VERSION')) {
            define('PERSIAN_KIT_VERSION', '1.0.4');
        }

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('admin_url')->alias(static fn (string $path = ''): string => 'https://example.com/wp-admin/' . $path);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_warns_when_persian_site_uses_utc_zero(): void
    {
        Functions\when('get_option')->alias(static fn (string $key, mixed $default = false) => match ($key) {
            'timezone_string' => '',
            'gmt_offset'      => 0,
            default           => $default,
        });
        Functions\when('get_locale')->justReturn('fa_IR');

        $health = new SiteHealth(Mockery::mock(SettingsManager::class), Mockery::mock(ConflictDetector::class));
        $result = $health->testTimezone();

        $this->assertSame('recommended', $result['status']);
        $this->assertStringContainsString('UTC+0', $result['label']);
    }

    public function test_passes_when_tehran_timezone_is_set(): void
    {
        Functions\when('get_option')->alias(static fn (string $key, mixed $default = false) => match ($key) {
            'timezone_string' => 'Asia/Tehran',
            'gmt_offset'      => 3.5,
            default           => $default,
        });
        Functions\when('get_locale')->justReturn('fa_IR');

        $health = new SiteHealth(Mockery::mock(SettingsManager::class), Mockery::mock(ConflictDetector::class));
        $result = $health->testTimezone();

        $this->assertSame('good', $result['status']);
    }

    public function test_adds_debug_info_section(): void
    {
        Functions\when('get_option')->alias(static fn (string $key, mixed $default = false) => match ($key) {
            'timezone_string' => 'Asia/Tehran',
            'gmt_offset'      => 3.5,
            default           => $default,
        });

        $settings = Mockery::mock(SettingsManager::class);
        $settings->shouldReceive('all')->andReturn([
            'date_conversion'  => ['enabled' => true],
            'digit_conversion' => ['enabled' => false],
        ]);

        $conflicts = Mockery::mock(ConflictDetector::class);
        $conflicts->shouldReceive('reports')->andReturn([]);

        $info = (new SiteHealth($settings, $conflicts))->addDebugInfo([]);

        $this->assertArrayHasKey('persian-kit', $info);
        $this->assertSame('date_conversion', $info['persian-kit']['fields']['active_modules']['value']);
        $this->assertSame('Asia/Tehran', $info['persian-kit']['fields']['timezone']['value']);
    }
}
