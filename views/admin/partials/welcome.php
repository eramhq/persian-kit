<?php
/**
 * Welcome notice shown after a fresh install until it is dismissed.
 *
 * @var string $dismissWelcomeUrl Nonce-protected URL that hides the notice.
 */

defined('ABSPATH') || exit;

// Variables here are local to View::load(), not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$dismissUrl = $args['dismissWelcomeUrl'] ?? '';
$dismissNonce = function_exists('wp_create_nonce') ? wp_create_nonce('persian_kit_dismiss_welcome') : '';

$tzString = (string) get_option('timezone_string', '');
$gmtOffset = (float) get_option('gmt_offset', 0);
$siteLocale = function_exists('get_locale') ? (string) get_locale() : '';
$showUtcWarning = $tzString === '' && abs($gmtOffset) < 0.001 && ($siteLocale === 'fa' || str_starts_with($siteLocale, 'fa_'));
?>
<?php // Not a .notice: WordPress would move it above the page content. ?>
<section
    class="persian-kit-welcome"
    aria-labelledby="persian-kit-welcome-title"
    x-data="{ visible: true }"
    x-show="visible"
>
    <img class="persian-kit-welcome__logo" src="<?php echo esc_url(\PersianKit\Components\Icon::logoUrl()); ?>" alt="" width="40" height="40">
    <div class="persian-kit-welcome__body">
        <div class="persian-kit-welcome__top">
            <h2 id="persian-kit-welcome-title"><?php esc_html_e('Welcome to Persian Kit', 'persian-kit'); ?></h2>
            <a
                class="persian-kit-welcome__close"
                href="<?php echo esc_url($dismissUrl); ?>"
                aria-label="<?php esc_attr_e('Dismiss', 'persian-kit'); ?>"
                title="<?php esc_attr_e('Dismiss', 'persian-kit'); ?>"
                @click.prevent="visible = false; if (window.ajaxurl) { fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'persian_kit_dismiss_welcome', _ajax_nonce: '<?php echo esc_js($dismissNonce); ?>' }) }).catch(() => {}); }"
            >&times;</a>
        </div>
        <p><?php esc_html_e('Turn each part on or off below. Your saved posts are not changed.', 'persian-kit'); ?></p>
        <div class="persian-kit-welcome__pills">
            <span class="persian-kit-welcome__pill is-on"><?php esc_html_e('Jalali dates: On', 'persian-kit'); ?></span>
            <span class="persian-kit-welcome__pill is-on"><?php esc_html_e('Search ی/ک: On', 'persian-kit'); ?></span>
            <span class="persian-kit-welcome__pill is-on"><?php esc_html_e('Persian slugs: On', 'persian-kit'); ?></span>
            <span class="persian-kit-welcome__pill"><?php esc_html_e('Persian digits: Off', 'persian-kit'); ?></span>
        </div>
        <?php if ($showUtcWarning) : ?>
            <p class="persian-kit-welcome__tz persian-kit-warning">
                <?php esc_html_e('Your WordPress timezone is UTC+0. Set it to Tehran (Asia/Tehran) so Jalali dates do not shift by a day around midnight.', 'persian-kit'); ?>
                <a href="<?php echo esc_url(admin_url('options-general.php#timezone_string')); ?>">
                    <?php esc_html_e('General Settings', 'persian-kit'); ?>
                </a>
            </p>
        <?php endif; ?>
    </div>
</section>
