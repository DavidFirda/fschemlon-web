# FS Chemlon – web vo WordPresse (pravidlá pre AI asistentov)

Web Folklórneho súboru Chemlon z Humenného: klasická téma + jeden plugin + Polylang. Žiadny build krok,
žiadny Composer ani npm v produkcii. Texty v kóde sú **slovensky** (zdroj prekladov), angličtina je v `languages/`.

## Štruktúra

- `wp-content/themes/chemlon/` – vzhľad. `functions.php`, `inc/template-tags.php` (rozloženie blokov na stránke,
  hlavičky stránok), `inc/customizer.php`, šablóny (`front-page.php`, `page.php`, `template-zlozka.php`,
  `template-sekcie.php`, `single-chemlon_*.php`), `assets/css/site.css` (jediné CSS webu), `assets/js/site.js`
  (jediný JS webu, bez knižníc), `assets/js/boot.js` (vkladá sa inline do `<head>`: tmavý režim bez bliknutia).
- `wp-content/plugins/chemlon/` – dáta a funkcie.
  - `inc/post-types.php` – vystúpenia (`chemlon_koncert`), programy (`chemlon_program`), albumy (`chemlon_album`).
  - `inc/blocks.php` + `views/blocks/*.php` + `assets/js/blocks.js` – bloky „FS Chemlon“ (dynamické, render v PHP,
    editor cez ServerSideRender). Definície polí sú v `chemlon_block_defs()`; JS sa z nich generuje sám.
  - `inc/tickets/*` – predaj: `orders.php` (rezervácia, platba, storno), `seats.php` + `hall.php` (sála, pravidlo
    medzier), `stripe.php`, `mail.php`, `front.php` (formuláre cez admin-post.php), `rest.php` (`/wp-json/chemlon/v1/`).
  - `inc/admin/*` – menu Vstupenky vo wp-admin.
  - `inc/import.php` – jednorazový import obsahu z `import/content.json`.
  - `inc/persons.php` – Osoby (`chemlon_osoba`): spoločné údaje o človeku pre celý web; blok Ľudia ukladá len `[{id, role}]`.
  - `inc/layout.php` – rovnaké rozloženie v angličtine: `chemlon_copy_layout()` skopíruje poradie blokov a ich vzhľad
    (varianty, prechody, fotky, prepínače) zo slovenskej stránky do prekladu, texty prekladu ostanú.
  - `inc/qr.php` – QR kód na platbu PAY by square (`chemlon_paybysquare()`, `chemlon_qr_svg()`), bez externých služieb.
  - `inc/vysivka.php` – motívy výšivky z košieľ (`chemlon_vysivka()`, `chemlon_vzor()`).
  - `inc/images.php` – kvalita fotiek (originály do 4000 px, kvalita 90, srcset do 4000 px) a prepínač „Obrázky“
    pre editorov. Obrázky vždy vypisovať cez `chemlon_img()` a pri kartách iných príspevkov nastaviť
    `chemlon_img_ctx(['place' => …, 'owner' => ID])`, aby prepínač vedel, kde sa obrázok mení.
  - `inc/i18n.php` – Polylang: predaj a sedadlá patria vždy **slovenskému originálu** koncertu (`chemlon_original()`),
    anglický preklad má len texty.

## Pravidlá

- Bezpečnosť: každý výstup escapovať (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), každý SQL cez
  `$wpdb->prepare`, každá akcia v administrácii `check_admin_referer` + `current_user_can`.
  Verejné formuláre: `chemlon_check_form()` (kontrola pôvodu + nonce pre prihlásených).
- Oprávnenia: `chemlon_manage_tickets` (admin, editor), `chemlon_checkin` (aj rola Uvádzač),
  nastavenia platby `manage_options`.
- Peniaze sú vždy v centoch (int), dátumy lokálny čas `Y-m-d H:i:s` (`chemlon_now()`, `chemlon_ts()`, `chemlon_local()`).
- Dvojitý predaj miesta bráni primárny kľúč `chemlon_seat_locks (concert_id, seat_id)`. Nemeniť bez náhrady.
- Texty pre návštevníkov vždy cez `__('…', 'chemlon')`. Po zmene spustiť `php nastroje/build-translations.php`
  a chýbajúce anglické texty doplniť do `nastroje/translations-en.php`. Slovenské množné číslo: `chemlon_plural()`.
- Administrácia je len slovenská (bez `__()` je v poriadku).
- Žiadne externé CDN, písma ani skripty (GDPR, výkon). Nové JS bez build kroku, kompatibilné s `wp.*` globálmi.
- Dizajn: farby a písma sú v `site.css` (CSS premenné), svetlá aj tmavá verzia (`html[data-theme="dark"]`).
  Písma: `--display` Fraunces (nadpisy), `--text` Literata (bežný text, odseky, perex), `--font` Instrument Sans (menu, tlačidlá, formuláre, popisky).
  Text stránok ide cez celú šírku (bez bočného panela – používateľ ho nechce). Stránky zložiek končia „Spoznajte tiež“ (`chemlon_theme_other_groups()`).
  Akcent v nadpise sa píše hviezdičkami: `Zložky *súboru*` → `chemlon_accent()`.

## Testovanie

- `python3 nastroje/e2e.py` – celý predaj na lokálnom webe (výber miest, pravidlo medzier, pokladňa, zľava,
  testovacia platba, vstupenky s QR, kontrola vstupu, storno, vypršanie, Stripe webhook s podpisom, anglická verzia,
  reklamácia, stránky administrácie). Nastavenie: premenné `CHEMLON_BASE`, `CHEMLON_WP` v hlavičke skriptu.
- `php -l` na zmenených súboroch; `debug.log` musí byť bez chýb z `chemlon`.
- Vizuálne skontrolovať svetlú aj tmavú verziu, mobil aj desktop, SK aj `/en/`.
