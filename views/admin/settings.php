<?php
/**
 * Main settings page template.
 *
 * @var array<string, array>        $modules              Module data by module key.
 * @var array<string, list<string>> $groups               Module keys by tab.
 * @var array                       $integrations         The Integrations tab's cards (AdminPage::integrationCards()).
 * @var array<string, string>       $tabs                 Tab labels by tab name.
 * @var string                      $activeTab            The tab shown first.
 * @var array                       $compatibilityReports Compatibility guidance cards.
 * @var bool                        $showWelcome          Whether to show the first-run notice.
 * @var string                      $dismissWelcomeUrl    URL that hides the first-run notice.
 * @var string                      $seenNonce            Nonce for recording that the integrations were seen, or ''.
 */

defined('ABSPATH') || exit;

// Variables here are local to View::load(), not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$modules = $args['modules'] ?? [];
$groups = $args['groups'] ?? [];
$tabs = $args['tabs'] ?? [];
$activeTab = $args['activeTab'] ?? 'display';
$compatibilityReports = $args['compatibilityReports'] ?? [];
$showWelcome = !empty($args['showWelcome']);
$seenNonce = $args['seenNonce'] ?? '';

// Every panel but the active one starts hidden. Hidden inputs still submit,
// so Save sends the settings of every tab.
?>
<div
    class="wrap persian-kit-wrap"
    x-data="persianKitTabs"
    <?php if ($seenNonce !== '') : ?>
        data-seen-nonce="<?php echo esc_attr($seenNonce); ?>"
    <?php endif; ?>
>
    <?php
    \PersianKit\Components\View::load('admin/partials/header', [
        'tabs'      => $tabs,
        'activeTab' => $activeTab,
    ]);
    ?>
    <?php // WordPress moves admin notices to just after this line, below the header. ?>
    <hr class="wp-header-end">

    <div class="persian-kit-content">
        <?php
        // "Settings saved." from options.php; WordPress shows it by itself only under the Settings menu.
        settings_errors();
        ?>

        <?php if ($showWelcome) : ?>
            <?php
            \PersianKit\Components\View::load('admin/partials/welcome', [
                'dismissWelcomeUrl' => $args['dismissWelcomeUrl'] ?? '',
            ]);
            ?>
        <?php endif; ?>

        <?php if (!empty($compatibilityReports)) : ?>
            <?php
            \PersianKit\Components\View::load('admin/partials/compatibility-guidance', [
                'compatibilityReports' => $compatibilityReports,
            ]);
            ?>
        <?php endif; ?>

        <form id="persian-kit-settings-form" method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
            <?php settings_fields(\PersianKit\Core\SettingsRegistrar::GROUP); ?>

            <?php foreach (array_keys($tabs) as $tab) : ?>
                <?php
                if ($tab === 'tools') {
                    continue;
                }
                ?>
                <div id="persian-kit-panel-<?php echo esc_attr($tab); ?>" class="persian-kit-panel" role="tabpanel" tabindex="0" aria-labelledby="persian-kit-tab-<?php echo esc_attr($tab); ?>"<?php echo $tab === $activeTab ? '' : ' hidden'; ?>>
                    <?php if ($tab === 'woocommerce') : ?>
                        <?php
                        foreach ($groups['woocommerce'] ?? [] as $moduleKey) {
                            \PersianKit\Components\View::load('admin/partials/woocommerce-tab', ['module' => $modules[$moduleKey]]);
                        }
                        ?>
                    <?php elseif ($tab === 'integrations') : ?>
                        <?php \PersianKit\Components\View::load('admin/partials/integrations-tab', $args['integrations'] ?? []); ?>
                    <?php else : ?>
                        <?php foreach ($groups[$tab] ?? [] as $moduleKey) : ?>
                            <?php
                            $moduleData = $modules[$moduleKey];
                            \PersianKit\Components\View::load('admin/partials/module-toggle', [
                                'moduleKey'         => $moduleData['key'],
                                'moduleLabel'       => $moduleData['label'],
                                'moduleIcon'        => $moduleData['icon'],
                                'moduleDescription' => $moduleData['description'],
                                'module'            => $moduleData['instance'],
                                'moduleSettings'    => $moduleData['settings'],
                            ]);
                            ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="persian-kit-savebar"<?php echo $activeTab === 'tools' ? ' hidden' : ''; ?>>
                <?php submit_button(__('Save changes', 'persian-kit'), 'primary', 'submit', false); ?>
                <span class="persian-kit-savebar__status" role="status" aria-live="polite" x-show="dirty" x-cloak>
                    <?php esc_html_e('Unsaved changes', 'persian-kit'); ?>
                </span>
            </div>
        </form>

        <?php // Outside the settings form: the fix tool's inputs are not settings. ?>
        <div id="persian-kit-panel-tools" class="persian-kit-panel" role="tabpanel" tabindex="0" aria-labelledby="persian-kit-tab-tools"<?php echo $activeTab === 'tools' ? '' : ' hidden'; ?>>
            <?php \PersianKit\Components\View::load('admin/partials/tools', $args['tools'] ?? []); ?>
        </div>

        <?php \PersianKit\Components\View::load('admin/partials/footer'); ?>
    </div>
</div>
