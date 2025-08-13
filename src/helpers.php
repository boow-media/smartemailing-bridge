<?php
namespace SEB;

if (!defined('ABSPATH')) exit;

class Helpers
{
    public const OPT_USERNAME      = 'se_bridge_username';
    public const OPT_API_KEY       = 'se_bridge_api_key';
    public const OPT_DEFAULT_LIST  = 'se_bridge_default_list';
    public const OPT_SECRET        = 'se_bridge_secret';
    public const OPT_USE_CONFIRMED = 'se_bridge_use_confirmed';

    public static function authHeader(): string
    {
        $username = get_option(self::OPT_USERNAME, '');
        $apiKey   = get_option(self::OPT_API_KEY, '');
        return 'Basic ' . base64_encode($username . ':' . $apiKey);
    }

    /**
     * Normalizace mobilu do E.164:
     * - "00" -> "+", např. 00420… => +420…
     * - pokud už začíná "+", jen pročistí
     * - pokud je domácí formát bez předvolby (např. 9 číslic), doplní výchozí kód (CZ: +420)
     * - nic neduplikuje (když už je +420…, nechá tak)
     */
    public static function normalizeCellphone(string $raw, string $defaultCc = '+420'): string
    {
        $raw = trim($raw);
        if ($raw === '') return '';

        // odstraň mezery/pomlčky/závorky apod., nech jen číslice a +
        $clean = preg_replace('/[^\d\+]/', '', $raw) ?? '';

        // 00xxx -> +xxx
        if (strpos($clean, '00') === 0) {
            $clean = '+' . substr($clean, 2);
        }

        // už v mezinárodním formátu
        if (strpos($clean, '+') === 0) {
            return '+' . preg_replace('/\D/', '', substr($clean, 1));
        }

        // bez + a bez 00: může to být domácí formát
        $digits = preg_replace('/\D/', '', $clean);

        // pokud už začíná národním kódem (např. 420…), jen přidej +
        if (strpos($digits, '420') === 0) {
            return '+' . $digits;
        }

        // typicky CZ: 9 číslic -> doplň default
        if (strlen($digits) === 9) {
            return $defaultCc . $digits;
        }

        // fallback – přilep default
        return $defaultCc . $digits;
    }

    public static function httpPostJson(string $url, array $payload): array
    {
        $json = wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = [
            'Content-Type'  => 'application/json; charset=utf-8',
            'Accept'        => 'application/json',
            'Authorization' => self::authHeader(),
        ];
        $res  = wp_remote_post($url, [
            'method'      => 'POST',
            'headers'     => $headers,
            'body'        => $json,
            'timeout'     => 25,
            'data_format' => 'body',
        ]);
        $code = is_wp_error($res) ? 500 : wp_remote_retrieve_response_code($res);
        $body = is_wp_error($res) ? $res->get_error_message() : wp_remote_retrieve_body($res);
        $parsed = json_decode($body, true);

        return [
            'request'       => ['url'=>$url, 'headers'=>$headers, 'body'=>$payload],
            'response_code' => $code,
            'response_body' => $parsed ?: $body,
        ];
    }

    public static function buildContactPayload(array $args): array
    {
        $email         = $args['email'];
        $name          = $args['name'] ?? '';
        $surname       = $args['surname'] ?? '';
        $cellphoneRaw  = $args['cellphone'] ?? '';
        $listIds       = $args['list_ids'] ?? [];
        $useConfirmed  = $args['use_confirmed'] ?? true;

        $lists = [];
        foreach ($listIds as $lid) {
            $row = ['id' => (int)$lid];
            if ($useConfirmed) $row['status'] = 'confirmed';
            $lists[] = $row;
        }

        $payload = [
            'emailaddress' => $email,
            'contactlists' => $lists,
        ];
        if ($name !== '')        $payload['name']      = $name;
        if ($surname !== '')     $payload['surname']   = $surname;             // dle dokumentace
        if ($cellphoneRaw !== '')$payload['cellphone'] = self::normalizeCellphone($cellphoneRaw, '+420');

        return $payload;
    }

    public static function generateToken(int $len = 32): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $out = '';
        for ($i=0; $i<$len; $i++) {
            $out .= $chars[random_int(0, strlen($chars)-1)];
        }
        return $out;
    }
}
