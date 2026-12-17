<?php

namespace PersianKit\Modules\WooCommerce;

use PersianKit\Modules\DateConversion\DatePicker;
use PersianKit\Modules\DateConversion\JalaliScript;

defined('ABSPATH') || exit;

/**
 * Jalali dates in WooCommerce Analytics and on the WooCommerce home: the
 * wc-admin pages load public/js/woocommerce-analytics-dates.js, which puts
 * Jalali versions of WooCommerce's and WordPress's date helpers in place
 * right after each one loads, before the screens read them.
 */
class WooAnalyticsDates
{
    public const HANDLE = 'persian-kit-woocommerce-analytics-dates';

    /** The scripts replaced, by handle, and the installer run right after each. */
    private const INSTALLERS = [
        'wp-date'      => 'installWpDate',
        'wp-api-fetch' => 'installApiFetch',
        'wc-date'      => 'installWcDate',
        'wc-csv'       => 'installCsvExport',
    ];

    public function register(): void
    {
        // After WooCommerce registers its scripts (10) and enqueues the page's (15).
        add_action('admin_enqueue_scripts', [$this, 'enqueue'], 20);
    }

    public function enqueue(string $hookSuffix = ''): void
    {
        if ($hookSuffix !== 'woocommerce_page_wc-admin' || !wp_script_is('wc-date', 'registered')) {
            return;
        }

        JalaliScript::register();
        // The calendar component for custom ranges and its locale, without date-field.js's DOM observer.
        DatePicker::enqueuePicker();
        wp_enqueue_style(
            self::HANDLE,
            PERSIAN_KIT_URL . 'public/css/woocommerce-analytics-dates.css',
            [],
            PERSIAN_KIT_VERSION
        );

        wp_register_script(
            self::HANDLE,
            PERSIAN_KIT_URL . 'public/js/woocommerce-analytics-dates.js',
            [JalaliScript::HANDLE],
            PERSIAN_KIT_VERSION,
            true
        );

        wp_add_inline_script(
            self::HANDLE,
            'window.persianKitAnalyticsDates = ' . wp_json_encode([
                // As WooCommerce groups weeks on the server.
                'startOfWeek' => (int) get_option('start_of_week', 0),
                'labels'      => [
                    'weekOf'       => __('Week of', 'persian-kit'),
                    /* translators: %s: the name of a date column in a report, such as Date. */
                    'jalaliColumn' => __('%s (Jalali)', 'persian-kit'),
                ],
            ]) . ';',
            'before'
        );

        // The script loads before each script it replaces: none of them
        // depends on it, so it would print too late otherwise.
        $scripts = wp_scripts();
        foreach (self::INSTALLERS as $handle => $installer) {
            $script = $scripts->query($handle, 'registered');
            if (!$script instanceof \_WP_Dependency) {
                continue;
            }

            if (!in_array(self::HANDLE, $script->deps, true)) {
                $script->deps[] = self::HANDLE;
            }
            wp_add_inline_script(
                $handle,
                sprintf('window.PersianKitAnalyticsDates && window.PersianKitAnalyticsDates.%s();', $installer),
                'after'
            );
        }
    }
}
