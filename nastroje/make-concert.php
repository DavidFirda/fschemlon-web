<?php
// Creates (or refreshes) a test concert with seat sale 20 days ahead, with an English twin.
$existing = get_posts(['post_type' => 'chemlon_koncert', 'meta_key' => '_chemlon_test', 'meta_value' => '1', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'lang' => '']);
$id = $existing[0] ?? wp_insert_post(['post_type' => 'chemlon_koncert', 'post_title' => 'Vianočný koncert 2026', 'post_name' => 'vianocny-koncert-test', 'post_status' => 'publish', 'post_content' => "<!-- wp:paragraph -->\n<p>Koledy, vinše a tance zo Zemplína. Účinkujú všetky zložky súboru.</p>\n<!-- /wp:paragraph -->"]);
pll_set_post_language($id, 'sk');
$starts = wp_date('Y-m-d 19:00:00', time() + 20 * DAY_IN_SECONDS);
foreach (['_chemlon_test' => '1', '_chemlon_starts_at' => $starts, '_chemlon_venue' => 'MsKS Humenné – divadelná sála, Gorkého 1, Humenné', '_chemlon_performers' => 'FS Chemlon, ĽH Sokolej, DFS Chemloňáčik', '_chemlon_mode' => 'sale', '_chemlon_cancelled' => 0] as $k => $v) update_post_meta($id, $k, $v);
set_post_thumbnail($id, (int)get_posts(['post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => 'media:24', 'lang' => ''])[0]);
global $wpdb;
if (!$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . chemlon_table('ticket_types') . ' WHERE concert_id = %d', $id))) {
    foreach ([['Dospelí', 'Adults', 1200, '', ''], ['Deti a študenti', 'Children and students', 600, 'do 26 rokov', 'up to 26 years'], ['Čestná vstupenka', 'Complimentary', 0, 'len s kódom', 'with a code only']] as $i => [$n, $ne, $p, $note, $notee]) {
        $wpdb->insert(chemlon_table('ticket_types'), ['concert_id' => $id, 'name' => $n, 'name_en' => $ne, 'price_cents' => $p, 'note' => $note, 'note_en' => $notee, 'sort' => $i, 'active' => 1]);
    }
}
$en = pll_get_post($id, 'en');
if (!$en) {
    $en = wp_insert_post(['post_type' => 'chemlon_koncert', 'post_title' => 'Christmas concert 2026', 'post_name' => 'christmas-concert-test', 'post_status' => 'publish', 'post_content' => "<!-- wp:paragraph -->\n<p>Carols, wishes and dances from Zemplín.</p>\n<!-- /wp:paragraph -->"]);
    pll_set_post_language($en, 'en');
    pll_save_post_translations(['sk' => $id, 'en' => $en]);
    update_post_meta($en, '_chemlon_venue', 'MsKS Humenné – theatre hall, Gorkého 1, Humenné');
}
chemlon_mirror_concert_meta($id);
echo json_encode(['id' => $id, 'en' => $en, 'url' => get_permalink($id), 'en_url' => get_permalink($en)]);
