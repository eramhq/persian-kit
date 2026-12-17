<?php
/**
 * Admin Font module settings partial.
 *
 * @var array $moduleSettings Current settings for the admin_font module.
 */

defined('ABSPATH') || exit;

// Variables here are local to View::load(), not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$moduleSettings = $args['moduleSettings'] ?? [];

$availableFonts = \PersianKit\Modules\AdminFont\AdminFontModule::FONTS;

$currentFont = $moduleSettings['font'] ?? 'vazirmatn';
if (!is_string($currentFont) || !isset($availableFonts[$currentFont])) {
    $currentFont = 'vazirmatn';
}
$loginFont = array_key_exists('login_font', $moduleSettings) ? !empty($moduleSettings['login_font']) : true;
$fontMap = wp_json_encode($availableFonts);
?>
<ul
    class="persian-kit-options"
    x-data="{ font: '<?php echo esc_js($currentFont); ?>', families: <?php echo esc_attr((string) $fontMap); ?> }"
>
    <li class="persian-kit-option persian-kit-option--select">
        <label class="persian-kit-option__label" for="persian-kit-admin-font">
            <?php esc_html_e('Font', 'persian-kit'); ?>
        </label>
        <select id="persian-kit-admin-font" name="persian_kit_settings[admin_font][font]" x-model="font">
            <?php foreach ($availableFonts as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($currentFont, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div
            class="persian-kit-specimen"
            dir="rtl"
            lang="fa"
            :style="'font-family: \'' + (families[font] || 'Vazirmatn') + '\', sans-serif'"
        >
            <p class="persian-kit-specimen__headline"><?php esc_html_e('پیش‌نمایش زنده فونت — کیت فارسی وردپرس', 'persian-kit'); ?></p>
            <p class="persian-kit-specimen__body"><?php esc_html_e('سفارش #۱۲۴۵ در تاریخ ۲۶ آذر ۱۴۰۵ به مبلغ ۱,۴۵۰,۰۰۰ تومان ثبت شد. حروف گ چ پ ژ و نیم‌فاصله «می‌شود».', 'persian-kit'); ?></p>
        </div>
    </li>
    <?php
    \PersianKit\Components\View::load('admin/partials/checkbox-option', [
        'moduleKey'  => 'admin_font',
        'settingKey' => 'login_font',
        'label'      => __('Also apply on the login screen', 'persian-kit'),
        'help'       => __('Uses the same Persian font on wp-login.php when the site is in Persian or RTL.', 'persian-kit'),
        'checked'    => $loginFont,
    ]);
    ?>
</ul>
