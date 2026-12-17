<?php
/**
 * Digit conversion module settings partial.
 *
 * @var array $moduleSettings Current settings for the digit_conversion module.
 */

defined('ABSPATH') || exit;

// Variables here are local to View::load(), not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$moduleSettings = $args['moduleSettings'] ?? [];
$hasWoo = function_exists('WC');

$options = [
    'dates'   => ['label' => __('Jalali dates', 'persian-kit'), 'model' => 'dates'],
    'numbers' => ['label' => __('Post and comment counts', 'persian-kit'), 'model' => 'numbers'],
];

if ($hasWoo) {
    $options['prices'] = ['label' => __('Shop prices', 'persian-kit'), 'model' => 'prices'];
    $options['emails'] = [
        'label' => __('WooCommerce emails', 'persian-kit'),
        'help'  => __('Order numbers, prices, quantities and dates. Phone numbers, postcodes and links keep English digits.', 'persian-kit'),
        'model' => 'emails',
    ];
}

$datesOn   = !empty($moduleSettings['dates']);
$numbersOn = !empty($moduleSettings['numbers']);
$pricesOn  = !empty($moduleSettings['prices']);
$emailsOn  = !empty($moduleSettings['emails']);
?>
<fieldset x-data="{ dates: <?php echo $datesOn ? 'true' : 'false'; ?>, numbers: <?php echo $numbersOn ? 'true' : 'false'; ?>, prices: <?php echo $pricesOn ? 'true' : 'false'; ?>, emails: <?php echo $emailsOn ? 'true' : 'false'; ?> }">
    <legend class="persian-kit-options__legend"><?php esc_html_e('Also in:', 'persian-kit'); ?></legend>
    <ul class="persian-kit-options">
        <?php foreach ($options as $settingKey => $option) : ?>
            <?php
            \PersianKit\Components\View::load('admin/partials/checkbox-option', $option + [
                'moduleKey'  => 'digit_conversion',
                'settingKey' => $settingKey,
                'checked'    => !empty($moduleSettings[$settingKey]),
            ]);
            ?>
        <?php endforeach; ?>
    </ul>
    <?php if (!$hasWoo) : ?>
        <input type="hidden" name="persian_kit_settings[digit_conversion][prices]" value="<?php echo $pricesOn ? '1' : '0'; ?>">
        <input type="hidden" name="persian_kit_settings[digit_conversion][emails]" value="<?php echo $emailsOn ? '1' : '0'; ?>">
    <?php endif; ?>
    <div class="persian-kit-live-preview" aria-live="polite">
        <div class="persian-kit-live-preview__item">
            <strong><?php esc_html_e('Date', 'persian-kit'); ?></strong>
            <span x-text="dates ? '۲۶ آذر ۱۴۰۵' : '26 آذر 1405'"></span>
        </div>
        <div class="persian-kit-live-preview__item">
            <strong><?php esc_html_e('Counts', 'persian-kit'); ?></strong>
            <span x-text="numbers ? '۱۲' : '12'"></span>
        </div>
        <?php if ($hasWoo) : ?>
            <div class="persian-kit-live-preview__item">
                <strong><?php esc_html_e('Price', 'persian-kit'); ?></strong>
                <span x-text="prices ? '۱,۴۵۰,۰۰۰' : '1,450,000'"></span>
            </div>
        <?php endif; ?>
    </div>
</fieldset>
