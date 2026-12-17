<?php
/** Nástroje → Import FS Chemlon: one button that imports the content of the previous website. */

defined('ABSPATH') || exit;

add_action('admin_menu', function (): void {
    add_management_page('Import FS Chemlon', 'Import FS Chemlon', 'manage_options', 'chemlon-import', 'chemlon_admin_import');
});

function chemlon_admin_import(): void
{
    $ready = is_readable(CHEMLON_IMPORT_DIR . '/content.json');
    $log = get_transient('chemlon_import_log_' . get_current_user_id());
    delete_transient('chemlon_import_log_' . get_current_user_id());
    ?>
    <div class="wrap">
      <h1>Import obsahu FS Chemlon</h1>
      <p>Nahrá texty (slovensky aj anglicky), fotky, zložky, programy, albumy, kartičky ľudí, vystúpenia, úvodnú stránku a menu z pôvodného webu.</p>
      <ul class="ul-disc">
        <li>Pred importom zapnite tému <strong>FS Chemlon</strong> a plugin <strong>Polylang</strong> (inak sa naimportuje len slovenčina).</li>
        <li>Import sa dá spustiť znova – čo už bolo naimportované, preskočí.</li>
        <li>Po importe môžete priečinok <code>wp-content/plugins/chemlon/import</code> zmazať.</li>
      </ul>
      <?php if ($log): ?><div class="notice notice-success"><p><strong>Import prebehol:</strong></p><pre style="white-space:pre-wrap"><?php echo esc_html(implode("\n", $log)); ?></pre></div><?php endif; ?>
      <?php if (!$ready): ?>
        <div class="notice notice-warning inline"><p>Priečinok s obsahom na import (<code>import/content.json</code>) v plugine nie je.</p></div>
      <?php else: ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="chemlon_import">
          <?php wp_nonce_field('chemlon_import'); ?>
          <?php submit_button('Importovať obsah', 'primary large'); ?>
        </form>
      <?php endif; ?>
      <h2 id="rozlozenie">Rovnaké rozloženie v angličtine</h2>
      <p>Poradie častí úvodnej stránky a ich vzhľad (varianty, prechody, fotky, prepínače) sa skopírujú zo slovenskej úvodnej stránky do anglickej. Anglické texty ostanú. Predošlá verzia anglickej stránky ostane v jej Revíziách.</p>
      <?php if ($sync = get_transient('chemlon_sync_log_' . get_current_user_id())): delete_transient('chemlon_sync_log_' . get_current_user_id()); ?>
        <div class="notice notice-success inline"><p><?php echo implode('<br>', array_map('esc_html', $sync)); ?></p></div>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="chemlon_sync_layout">
        <?php wp_nonce_field('chemlon_sync_layout'); ?>
        <?php submit_button('Skopírovať rozloženie do angličtiny', 'secondary'); ?>
      </form>
    </div>
    <?php
}

add_action('admin_post_chemlon_sync_layout', function (): void {
    if (!current_user_can('edit_pages')) {
        wp_die('Na túto akciu nemáte oprávnenie.', '', ['response' => 403]);
    }
    check_admin_referer('chemlon_sync_layout');
    set_transient('chemlon_sync_log_' . get_current_user_id(), chemlon_sync_front_layout(), 10 * MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('tools.php?page=chemlon-import#rozlozenie'));
    exit;
});

add_action('admin_post_chemlon_import', function (): void {
    if (!current_user_can('manage_options')) {
        wp_die('Na túto akciu nemáte oprávnenie.', '', ['response' => 403]);
    }
    check_admin_referer('chemlon_import');
    set_transient('chemlon_import_log_' . get_current_user_id(), chemlon_run_import(), 10 * MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('tools.php?page=chemlon-import'));
    exit;
});
