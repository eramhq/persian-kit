<?php

namespace PersianKit\Service\Health;

use PersianKit\Core\ConflictDetector;
use PersianKit\Core\SettingsManager;

defined('ABSPATH') || exit;

/**
 * Adds Persian Kit diagnostics to WordPress Site Health (Tools -> Site Health):
 * - Info tab: active modules, timezone, intl extension, and detected conflicts.
 * - Status tab: warns Persian sites running on UTC+0 (common cause of off-by-one
 *   Jalali dates around midnight).
 */
class SiteHealth
{
    private SettingsManager $settings;
    private ConflictDetector $conflicts;

    public function __construct(SettingsManager $settings, ConflictDetector $conflicts)
    {
        $this->settings = $settings;
        $this->conflicts = $conflicts;
    }

    public function register(): void
    {
        add_filter('debug_information', [$this, 'addDebugInfo']);
        add_filter('site_status_tests', [$this, 'addStatusTests']);
    }

    /**
     * @param array<string, array<string, mixed>> $info
     * @return array<string, array<string, mixed>>
     */
    public function addDebugInfo(array $info): array
    {
        $all = $this->settings->all();
        $enabled = [];
        foreach ($all as $key => $moduleSettings) {
            if (!empty($moduleSettings['enabled'])) {
                $enabled[] = $key;
            }
        }

        $tzString = (string) get_option('timezone_string', '');
        $gmtOffset = (string) get_option('gmt_offset', '0');
        $timezone = $tzString !== '' ? $tzString : 'UTC' . ($gmtOffset >= 0 ? '+' : '') . $gmtOffset;

        $reports = $this->conflicts->reports($all);
        $conflictNames = array_values(array_filter(array_map(
            static fn (array $r): string => is_string($r['name'] ?? null) ? $r['name'] : '',
            $reports
        )));

        $info['persian-kit'] = [
            'label'  => __('Persian Kit', 'persian-kit'),
            'fields' => [
                'version' => [
                    'label' => __('Version', 'persian-kit'),
                    'value' => PERSIAN_KIT_VERSION,
                ],
                'active_modules' => [
                    'label' => __('Active modules', 'persian-kit'),
                    'value' => $enabled !== [] ? implode(', ', $enabled) : __('None', 'persian-kit'),
                ],
                'timezone' => [
                    'label' => __('Site timezone', 'persian-kit'),
                    'value' => $timezone,
                ],
                'intl_extension' => [
                    'label' => __('PHP intl extension', 'persian-kit'),
                    'value' => extension_loaded('intl') ? __('Available', 'persian-kit') : __('Not installed', 'persian-kit'),
                ],
                'conflicts' => [
                    'label' => __('Overlapping plugins', 'persian-kit'),
                    'value' => $conflictNames !== [] ? implode(', ', $conflictNames) : __('None', 'persian-kit'),
                ],
            ],
        ];

        return $info;
    }

    /**
     * @param array<string, array<string, mixed>> $tests
     * @return array<string, array<string, mixed>>
     */
    public function addStatusTests(array $tests): array
    {
        $tests['direct']['persian_kit_timezone'] = [
            'label' => __('Persian Kit site timezone', 'persian-kit'),
            'test'  => [$this, 'testTimezone'],
        ];

        return $tests;
    }

    /**
     * @return array<string, mixed>
     */
    public function testTimezone(): array
    {
        $tzString = (string) get_option('timezone_string', '');
        $gmtOffset = (float) get_option('gmt_offset', 0);
        $locale = function_exists('get_locale') ? (string) get_locale() : '';
        $isUtc = $tzString === '' && abs($gmtOffset) < 0.001;
        $isPersianSite = $locale === 'fa' || str_starts_with($locale, 'fa_');

        if ($isUtc && $isPersianSite) {
            return [
                'label'       => __('Your Persian site is using UTC+0', 'persian-kit'),
                'status'      => 'recommended',
                'badge'       => [
                    'label' => __('Persian Kit', 'persian-kit'),
                    'color' => 'orange',
                ],
                'description' => sprintf(
                    '<p>%s</p>',
                    esc_html__('Your WordPress timezone is set to UTC+0. Set it to Tehran (Asia/Tehran) or your local city so Jalali dates do not shift by a day around midnight.', 'persian-kit')
                ),
                'actions'     => sprintf(
                    '<p><a href="%s">%s</a></p>',
                    esc_url(admin_url('options-general.php#timezone_string')),
                    esc_html__('Update timezone in General Settings', 'persian-kit')
                ),
                'test'        => 'persian_kit_timezone',
            ];
        }

        return [
            'label'       => __('Site timezone is configured for Jalali dates', 'persian-kit'),
            'status'      => 'good',
            'badge'       => [
                'label' => __('Persian Kit', 'persian-kit'),
                'color' => 'blue',
            ],
            'description' => sprintf(
                '<p>%s</p>',
                esc_html__('Your site timezone is set, so Jalali dates match your local day boundary.', 'persian-kit')
            ),
            'actions'     => '',
            'test'        => 'persian_kit_timezone',
        ];
    }
}
