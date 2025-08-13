<?php
namespace SEB;

if (!defined('ABSPATH')) exit;

class Admin
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);

        // handler pro mazání logu přes admin-post (žádný blik, čistá URL)
        add_action('admin_post_seb_clear_log', [self::class, 'handleClearLog']);
    }

    public static function menu(): void
    {
        add_options_page(
            __('SmartEmailing Bridge', 'smartemailing-bridge'),
            __('SmartEmailing Bridge', 'smartemailing-bridge'),
            'manage_options',
            'se-bridge',
            [self::class, 'renderPage']
        );
    }

    public static function registerSettings(): void
    {
        register_setting('se_bridge', Helpers::OPT_USERNAME);
        register_setting('se_bridge', Helpers::OPT_API_KEY);
        register_setting('se_bridge', Helpers::OPT_DEFAULT_LIST);
        register_setting('se_bridge', Helpers::OPT_SECRET);
        register_setting('se_bridge', Helpers::OPT_USE_CONFIRMED);
    }

    public static function assets($hook): void
    {
        if ($hook !== 'settings_page_se-bridge') return;
        wp_enqueue_style('seb-admin', SEB_PLUGIN_URL . 'assets/admin.css', [], '1.0.0');
        wp_enqueue_script('seb-admin', SEB_PLUGIN_URL . 'assets/admin.js', [], '1.0.0', true);
    }

    /**
     * Admin-post handler pro vymazání logu (bez mezikroku/prázdné stránky).
     */
    public static function handleClearLog(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('Nedostatečná oprávnění', 'smartemailing-bridge'));
        }
        check_admin_referer('seb_clear_log');

        Logger::clear();

        // nastavíme krátký transient pro hezkou hlášku po redirectu
        set_transient('seb_notice', ['type' => 'success', 'text' => __('Log byl vymazán.', 'smartemailing-bridge')], 15);

        $url = add_query_arg(['page' => 'se-bridge', 'tab' => 'logs'], admin_url('options-general.php'));
        wp_safe_redirect($url, 303);
        exit;
    }

    public static function renderPage(): void
    {
        if (!current_user_can('manage_options')) return;

        $active = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'general';
        $tabs = [
            'general' => __('Obecné', 'smartemailing-bridge'),
            'logs'    => __('Protokol', 'smartemailing-bridge'),
            'help'    => __('Nápověda', 'smartemailing-bridge'),
        ];

        echo '<div class="wrap"><h1>' . esc_html__('SmartEmailing Bridge', 'smartemailing-bridge') . '</h1>';

        echo '<h2 class="nav-tab-wrapper">';
        foreach ($tabs as $slug => $label) {
            $class = ($active === $slug) ? ' nav-tab-active' : '';
            echo '<a href="' . esc_url(admin_url('options-general.php?page=se-bridge&tab=' . $slug)) . '" class="nav-tab' . $class . '">' . esc_html($label) . '</a>';
        }
        echo '</h2>';

        // zobrazíme případnou hlášku z transientu
        if ($notice = get_transient('seb_notice')) {
            delete_transient('seb_notice');
            $cls = ($notice['type'] ?? '') === 'success' ? 'notice-success' : 'notice-info';
            echo '<div class="notice ' . esc_attr($cls) . ' is-dismissible"><p>' . esc_html($notice['text']) . '</p></div>';
        }

        if ($active === 'general') {
            self::tabGeneral();
        } elseif ($active === 'logs') {
            self::tabLogs();
        } else {
            self::tabHelp();
        }

        echo '</div>';
    }

    private static function tabGeneral(): void
    {
        ?>
        <form method="post" action="options.php">
            <?php settings_fields('se_bridge'); do_settings_sections('se_bridge'); ?>
            <table class="form-table seb-form-table" role="presentation">
                <tr>
                    <th><label for="<?php echo esc_attr(Helpers::OPT_USERNAME); ?>"><?php _e('SmartEmailing Username (e‑mail)', 'smartemailing-bridge'); ?></label></th>
                    <td><input name="<?php echo esc_attr(Helpers::OPT_USERNAME); ?>" id="<?php echo esc_attr(Helpers::OPT_USERNAME); ?>" type="text" class="regular-text" value="<?php echo esc_attr(get_option(Helpers::OPT_USERNAME,'')); ?>"></td>
                </tr>
                <tr>
                    <th><label for="<?php echo esc_attr(Helpers::OPT_API_KEY); ?>"><?php _e('SmartEmailing API Key', 'smartemailing-bridge'); ?></label></th>
                    <td><input name="<?php echo esc_attr(Helpers::OPT_API_KEY); ?>" id="<?php echo esc_attr(Helpers::OPT_API_KEY); ?>" type="password" class="regular-text" value="<?php echo esc_attr(get_option(Helpers::OPT_API_KEY,'')); ?>"></td>
                </tr>
                <tr>
                    <th><label for="<?php echo esc_attr(Helpers::OPT_DEFAULT_LIST); ?>"><?php _e('Výchozí List ID', 'smartemailing-bridge'); ?></label></th>
                    <td><input name="<?php echo esc_attr(Helpers::OPT_DEFAULT_LIST); ?>" id="<?php echo esc_attr(Helpers::OPT_DEFAULT_LIST); ?>" type="number" class="small-text" value="<?php echo esc_attr(get_option(Helpers::OPT_DEFAULT_LIST,'')); ?>"></td>
                </tr>
                <tr>
                    <th><label for="<?php echo esc_attr(Helpers::OPT_SECRET); ?>"><?php _e('X‑SE‑Token', 'smartemailing-bridge'); ?></label></th>
                    <td>
                        <input name="<?php echo esc_attr(Helpers::OPT_SECRET); ?>" id="<?php echo esc_attr(Helpers::OPT_SECRET); ?>" type="text" class="regular-text" value="<?php echo esc_attr(get_option(Helpers::OPT_SECRET,'')); ?>">
                        <button type="button" class="button" id="seb-generate-token"><?php _e('Vygenerovat', 'smartemailing-bridge'); ?></button>
                        <p class="description"><?php _e('Tuto hodnotu je nutné uvést ve webhooku v hlavičce', 'smartemailing-bridge'); ?> <code>X-SE-Token</code>.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="<?php echo esc_attr(Helpers::OPT_USE_CONFIRMED); ?>"><?php _e('Status při přidání do listu', 'smartemailing-bridge'); ?></label></th>
                    <td>
                        <select name="<?php echo esc_attr(Helpers::OPT_USE_CONFIRMED); ?>" id="<?php echo esc_attr(Helpers::OPT_USE_CONFIRMED); ?>">
                            <option value="yes" <?php selected(get_option(Helpers::OPT_USE_CONFIRMED,'yes'),'yes'); ?>><?php _e('confirmed (okamžité zařazení)', 'smartemailing-bridge'); ?></option>
                            <option value="no"  <?php selected(get_option(Helpers::OPT_USE_CONFIRMED,'yes'),'no');  ?>><?php _e('bez statusu (ponechá DOi/automation)', 'smartemailing-bridge'); ?></option>
                        </select>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Uložit změny', 'smartemailing-bridge')); ?>
        </form>
        <?php
    }

    private static function tabLogs(): void
    {
        $log = Logger::get();
        if (!$log) {
            echo '<p>' . esc_html__('Zatím žádné záznamy.', 'smartemailing-bridge') . '</p>';
        } else {
            echo '<p>' . sprintf(esc_html__('Zobrazeno posledních %d záznamů (max %d).', 'smartemailing-bridge'), count($log), Logger::CAP) . '</p>';
            echo '<table class="widefat striped seb-log-table"><thead><tr><th>' . esc_html__('Čas', 'smartemailing-bridge') . '</th><th>' . esc_html__('Typ', 'smartemailing-bridge') . '</th><th>' . esc_html__('E‑mail', 'smartemailing-bridge') . '</th><th>' . esc_html__('Kód', 'smartemailing-bridge') . '</th><th>' . esc_html__('Detail', 'smartemailing-bridge') . '</th></tr></thead><tbody>';
            foreach (array_reverse($log) as $row) {
                $ts   = esc_html($row['ts'] ?? '');
                $type = esc_html($row['type'] ?? '');
                $em   = esc_html($row['email'] ?? '');
                $code = esc_html((string)($row['code'] ?? ''));
                $detail = esc_html(wp_json_encode(array_diff_key($row, ['ts'=>1,'type'=>1,'email'=>1,'code'=>1]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                echo "<tr><td>{$ts}</td><td>{$type}</td><td>{$em}</td><td>{$code}</td><td class='seb-log-detail'>{$detail}</td></tr>";
            }
            echo '</tbody></table>';
        }

        echo '<div class="seb-log-actions">';
        // teď přes admin-post (žádný blik, čistá URL)
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="seb-log-action-form">';
        wp_nonce_field('seb_clear_log');
        echo '<input type="hidden" name="action" value="seb_clear_log">';
        submit_button(__('Vymazat log', 'smartemailing-bridge'), 'secondary', 'submit', false);
        echo '</form>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="seb-log-action-form">';
        wp_nonce_field('seb_export_csv');
        echo '<input type="hidden" name="action" value="seb_export_csv">';
        submit_button(__('Exportovat CSV', 'smartemailing-bridge'), 'secondary', 'submit', false);
        echo '</form>';
        echo '</div>';
    }

    private static function tabHelp(): void
    {
        $site  = home_url();
        $token = esc_html(get_option(Helpers::OPT_SECRET,'(váš token)'));
        $list  = (int)get_option(Helpers::OPT_DEFAULT_LIST, 0);
        ?>
        <h2><?php _e('Webhook – rychlý návod', 'smartemailing-bridge'); ?></h2>
        <p><strong><?php _e('URL:', 'smartemailing-bridge'); ?></strong><br>
            <code><?php echo esc_html($site); ?>/wp-json/se-bridge/v1/contact</code>
        </p>

        <p><strong><?php _e('Hlavička:', 'smartemailing-bridge'); ?></strong><br>
            <code>X-SE-Token: <?php echo $token; ?></code>
        </p>

        <p><strong><?php _e('Field Map (doporučené):', 'smartemailing-bridge'); ?></strong></p>
        <ul class="seb-help-list">
            <li><code>email</code> → <code>{E-mail}</code></li>
            <li><code>name</code> → <code>{Jméno}</code></li>
            <li><code>surname</code> → <code>{Příjmení}</code></li>
            <li><code>cellphone</code> → <code>{Telefon}</code></li>
            <li><code>listId</code> → <code><?php echo $list ? $list : 'X'; ?></code></li>
        </ul>
        <p><?php _e('Endpoint pošle data do SmartEmailingu (API v3) na', 'smartemailing-bridge'); ?> <code>/contacts</code>.</p>
        <?php
    }
}
