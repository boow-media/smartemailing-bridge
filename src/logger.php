<?php
namespace SEB;

if (!defined('ABSPATH')) exit;

class Logger
{
    const OPT_LOG = 'se_bridge_event_log';
    const CAP     = 50;

    public static function add(array $entry): void
    {
        $log = get_option(self::OPT_LOG, []);
        if (!is_array($log)) $log = [];
        $entry['ts'] = current_time('mysql');
        $log[] = $entry;
        if (count($log) > self::CAP) {
            $log = array_slice($log, -self::CAP);
        }
        update_option(self::OPT_LOG, $log, false);
    }

    public static function get(): array
    {
        $log = get_option(self::OPT_LOG, []);
        return is_array($log) ? $log : [];
    }

    public static function clear(): void
    {
        update_option(self::OPT_LOG, [], false);
    }

    public static function exportCsv(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Nedostatečná oprávnění');
        }
        check_admin_referer('seb_export_csv');

        $log = self::get();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=smartemailing-bridge-log.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['cas','typ','email','kod','detail']);

        foreach ($log as $row) {
            $ts     = $row['ts'] ?? '';
            $type   = $row['type'] ?? '';
            $em     = $row['email'] ?? '';
            $code   = $row['code'] ?? '';
            $detail = wp_json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            fputcsv($out, [$ts, $type, $em, $code, $detail]);
        }
        fclose($out);
        exit;
    }
}

add_action('admin_post_seb_export_csv', function () {
    Logger::exportCsv();
});
