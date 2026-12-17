<?php

namespace PersianKit\Modules\AdminFont;

use PersianKit\Abstracts\AbstractModule;
use PersianKit\Container\ServiceContainer;

defined('ABSPATH') || exit;

class AdminFontModule extends AbstractModule
{
    /** Bundled fonts: setting value => CSS font-family. */
    public const FONTS = [
        'vazirmatn'            => 'Vazirmatn',
        'noto-sans-arabic'     => 'Noto Sans Arabic',
        'ibm-plex-sans-arabic' => 'IBM Plex Sans Arabic',
    ];

    public static function key(): string
    {
        return 'admin_font';
    }

    public static function label(): string
    {
        return __('Admin font', 'persian-kit');
    }

    public static function description(): string
    {
        return __('A Persian font for the admin when it is in Persian.', 'persian-kit');
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return ['enabled' => true, 'font' => 'vazirmatn', 'login_font' => true];
    }

    public function register(ServiceContainer $container): void
    {
    }

    public function boot(ServiceContainer $container): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueueFont']);
        if ($this->setting('login_font')) {
            add_action('login_enqueue_scripts', [$this, 'enqueueLoginFont']);
        }
    }

    public function settingsView(): ?string
    {
        return 'admin/partials/admin-font-settings';
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    public function sanitizeSettings(array $values): array
    {
        $font = is_string($values['font'] ?? null) ? strtolower(trim($values['font'])) : '';

        return [
            'enabled'    => !empty($values['enabled']),
            'font'       => isset(self::FONTS[$font]) ? $font : 'vazirmatn',
            'login_font' => !empty($values['login_font']),
        ];
    }

    public function enqueueFont(): void
    {
        if (!$this->isPersianOrRtlAdmin()) {
            return;
        }

        $this->enqueueFontStylesheet();
    }

    public function enqueueLoginFont(): void
    {
        if (!$this->isPersianOrRtlLogin()) {
            return;
        }

        $this->enqueueFontStylesheet();
    }

    private function enqueueFontStylesheet(): void
    {
        wp_enqueue_style(
            'persian-kit-admin-font',
            PERSIAN_KIT_URL . 'public/css/admin-font.css',
            [],
            PERSIAN_KIT_VERSION
        );

        $font = $this->setting('font');
        $family = is_string($font) && isset(self::FONTS[$font]) ? self::FONTS[$font] : self::FONTS['vazirmatn'];

        wp_add_inline_style(
            'persian-kit-admin-font',
            ":root { --persian-kit-admin-font: '{$family}'; }"
        );
    }

    /**
     * The font only covers Persian/Arabic script, so other admin languages keep
     * WordPress's default font stack.
     */
    private function isPersianOrRtlAdmin(): bool
    {
        $locale = get_user_locale();

        return $locale === 'fa' || str_starts_with($locale, 'fa_') || is_rtl();
    }

    private function isPersianOrRtlLogin(): bool
    {
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();

        return $locale === 'fa' || str_starts_with($locale, 'fa_') || is_rtl();
    }
}
