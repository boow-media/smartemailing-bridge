<?php
namespace SEB;

use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) exit;

class Api
{
    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        register_rest_route('se-bridge/v1', '/ping', [
            'methods'  => 'GET',
            'callback' => function(){ return new WP_REST_Response(['ok'=>true,'pong'=>true], 200); },
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('se-bridge/v1', '/contact', [
            'methods'  => 'POST',
            'callback' => [self::class, 'handleContact'],
            'permission_callback' => '__return_true',
        ]);
    }

    public static function handleContact(WP_REST_Request $req)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        // Token
        $expected = get_option(Helpers::OPT_SECRET, '');
        $got = $req->get_header('x-se-token');
        if ($expected && $expected !== $got) {
            Logger::add([
                'type'   => 'reject',
                'reason' => 'unauthorized',
                'ip'     => $ip,
                'payload'=> $req->get_params()
            ]);
            return new WP_REST_Response(['error'=>'Unauthorized'], 401);
        }

        // Povinný email
        $email = sanitize_email($req->get_param('email'));
        if (!is_email($email)) {
            Logger::add([
                'type'   => 'reject',
                'reason' => 'invalid-email',
                'ip'     => $ip,
                'payload'=> $req->get_params()
            ]);
            return new WP_REST_Response(['error'=>'Invalid email'], 400);
        }

        // Volitelné (aliasy přijmeme, interně sjednotíme)
        $name      = sanitize_text_field($req->get_param('name'));
        $surname   = sanitize_text_field($req->get_param('surname') ?: $req->get_param('last_name'));
        $cellphone = sanitize_text_field(
            $req->get_param('cellphone')
            ?: $req->get_param('phone_mobile')
            ?: $req->get_param('mobile')
            ?: $req->get_param('phone')
            ?: $req->get_param('telefon')
        );

        // Listy: podporujeme listId (single) i listIds (pole)
        $listIds = [];

        // listIds jako pole
        $listIdsParam = $req->get_param('listIds');
        if (is_array($listIdsParam)) {
            foreach ($listIdsParam as $lid) {
                $lid = (int) trim((string)$lid);
                if ($lid > 0) $listIds[] = $lid;
            }
        }

        // fallback: single listId
        $single = $req->get_param('listId');
        if ($single !== null && $single !== '') {
            $single = (int) trim((string)$single);
            if ($single > 0) $listIds[] = $single;
        }

        // fallback: default z nastavení
        if (empty($listIds)) {
            $default = (int) get_option(Helpers::OPT_DEFAULT_LIST, 0);
            if ($default > 0) $listIds[] = $default;
        }

        // po všech pokusech pořád nic?
        if (empty($listIds)) {
            Logger::add([
                'type'   => 'reject',
                'reason' => 'missing-listId',
                'ip'     => $ip,
                'payload'=> $req->get_params()
            ]);
            return new WP_REST_Response(['error'=>'Missing listId'], 400);
        }

        // Přihlašovací údaje
        $username = get_option(Helpers::OPT_USERNAME, '');
        $apiKey   = get_option(Helpers::OPT_API_KEY, '');
        if (!$username || !$apiKey) {
            Logger::add([
                'type'   => 'error',
                'reason' => 'missing-credentials',
                'ip'     => $ip
            ]);
            return new WP_REST_Response(['error'=>'SmartEmailing credentials not configured'], 500);
        }

        $useConfirmed = get_option(Helpers::OPT_USE_CONFIRMED, 'yes') === 'yes';

        // Payload a volání do SE
        $contact = Helpers::buildContactPayload([
            'email'         => $email,
            'name'          => $name,
            'surname'       => $surname,
            'cellphone'     => $cellphone,
            'list_ids'      => array_values(array_unique($listIds)),
            'use_confirmed' => $useConfirmed,
        ]);

        $res  = Helpers::httpPostJson('https://app.smartemailing.cz/api/v3/contacts', $contact);
        $code = (int) $res['response_code'];

        Logger::add([
            'type'  => ($code >= 200 && $code < 300) ? 'success' : 'fail',
            'email' => $email,
            'code'  => $code,
            'ip'    => $ip,
            'req'   => $contact,
            'resp'  => $res['response_body'],
        ]);

        if ($code >= 200 && $code < 300) {
            return new WP_REST_Response(['ok'=>true], 200);
        }
        return new WP_REST_Response(['error'=>$res['response_body']], $code ?: 500);
    }
}
