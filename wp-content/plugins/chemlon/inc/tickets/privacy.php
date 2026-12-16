<?php
/**
 * GDPR: orders appear in WordPress' tools Nástroje → Export / Vymazanie osobných údajov.
 * Erasing keeps the order numbers and amounts (accounting) and removes name, e-mail and phone.
 */

defined('ABSPATH') || exit;

add_filter('wp_privacy_personal_data_exporters', function (array $exporters): array {
    $exporters['chemlon-orders'] = [
        'exporter_friendly_name' => 'Objednávky vstupeniek',
        'callback' => function (string $email, int $page = 1): array {
            global $wpdb;
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . chemlon_table('orders') . ' WHERE email = %s ORDER BY id', $email), ARRAY_A);
            $data = [];
            foreach ($rows as $o) {
                $data[] = [
                    'group_id' => 'chemlon-orders',
                    'group_label' => 'Objednávky vstupeniek',
                    'item_id' => 'order-' . $o['id'],
                    'data' => [
                        ['name' => 'Číslo', 'value' => $o['number']],
                        ['name' => 'Podujatie', 'value' => get_the_title((int)$o['concert_id'])],
                        ['name' => 'Meno', 'value' => $o['name']],
                        ['name' => 'E-mail', 'value' => $o['email']],
                        ['name' => 'Telefón', 'value' => $o['phone']],
                        ['name' => 'Stav', 'value' => chemlon_order_status($o['status'])[0]],
                        ['name' => 'Suma', 'value' => chemlon_money((int)$o['total_cents'])],
                        ['name' => 'Vytvorená', 'value' => $o['created_at']],
                    ],
                ];
            }
            return ['data' => $data, 'done' => true];
        },
    ];
    return $exporters;
});

add_filter('wp_privacy_personal_data_erasers', function (array $erasers): array {
    $erasers['chemlon-orders'] = [
        'eraser_friendly_name' => 'Objednávky vstupeniek',
        'callback' => function (string $email, int $page = 1): array {
            global $wpdb;
            $orders = chemlon_table('orders');
            $active = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $orders WHERE email = %s AND status IN ('hold','pending')", $email));
            $n = (int)$wpdb->query($wpdb->prepare("UPDATE $orders SET name = 'anonymizované', email = '', phone = '', user_id = NULL, anonymized_at = %s WHERE email = %s AND status NOT IN ('hold','pending')", chemlon_now(), $email));
            $wpdb->query($wpdb->prepare('UPDATE ' . chemlon_table('complaints') . " SET name = 'anonymizované', email = '' WHERE email = %s AND status <> 'new'", $email));
            return [
                'items_removed' => $n > 0,
                'items_retained' => $active > 0,
                'messages' => $active ? ['Rozpracované objednávky ostali – vymažú sa po ich vypršaní.'] : [],
                'done' => true,
            ];
        },
    ];
    return $erasers;
});
