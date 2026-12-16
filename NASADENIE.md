# FS Chemlon – nový web vo WordPresse: nasadenie

Návod je pre toho, kto spravuje hosting a WordPress (Tomáš). Celý postup trvá zhruba hodinu. Najviac času zaberie nastavenie Stripe a e-mailov.

## Čo je v balíku

| Priečinok / súbor | Čo to je |
|---|---|
| `wp-content/themes/chemlon/` | Téma **FS Chemlon**: vzhľad, svetlá a tmavá verzia, šablóny. Nemá build krok (čisté PHP, CSS a JS). |
| `wp-content/plugins/chemlon/` | Plugin **FS Chemlon – obsah a vstupenky**: vystúpenia, programy, albumy, bloky úvodnej stránky, kartičky ľudí a predaj vstupeniek na miesta so Stripe. |
| `wp-content/plugins/chemlon/import/` | Obsah pôvodného webu (texty SK + EN, 30 fotiek). Po importe sa dá zmazať. |
| `balicky/` | Tie isté dva priečinky ako ZIP na nahratie cez Pluginy / Vzhľad → Pridať → Nahrať. |
| `CLAUDE.md` | Pravidlá projektu pre AI (Claude Code a pod.). |
| `TESTOVANIE-DOMA.md` | Spustenie webu na vlastnom počítači v programe Local a úpravy cez Claude Code. |
| `.wp-env.json` | Lokálny vývoj cez `@wordpress/env` (Docker). |
| `nastroje/` | Test celého predaja (`e2e.py`), generovanie anglických prekladov, export z pôvodnej aplikácie. |

Téma a plugin patria k sebe. Téma bez pluginu zobrazí len upozornenie.

## Požiadavky

- **WordPress 7.2** (aktuálna verzia), slovenská inštalácia.
- **PHP 8.1 alebo novšie** (odporúčame 8.3), rozšírenia `curl`, `gd` alebo `imagick`, `intl`, `mbstring`.
- **MySQL 8 alebo MariaDB 10.6+** (tabuľky InnoDB – kvôli transakciám pri rezervácii miest).
- **HTTPS** je povinné. Bez neho nefunguje platba ani kamera pri kontrole vstupeniek.
- **Cron na serveri** (každých 5 minút), aby sa nezaplatené objednávky rušili načas.
- Plugin **Polylang** (zadarmo, z wordpress.org) pre anglickú verziu.

## Odporúčaný postup: nový WordPress vedľa starého

Dnešný web beží na WordPress 5.0.3 s Divi 4.0.6 (2019). Aktualizácia o sedem rokov a výmena Divi za novú tému by bola riskantná. Čistšie je postaviť nový web na novej inštalácii a doménu prepnúť, až keď je všetko odskúšané.

1. **Záloha starého webu** (súbory + databáza). Nechajte si ju aspoň rok.
2. **Nová inštalácia WordPress 7.2** na subdoméne, napr. `novy.fschemlon.sk`, v slovenčine. V Nastavenia → Čítanie zapnite „Odradiť vyhľadávače…“, kým web nie je ostrý.
3. **Polylang:** Pluginy → Pridať → „Polylang“ → Nainštalovať a aktivovať. Sprievodcu Polylangu môžete preskočiť, jazyky nastaví import.
4. **Plugin a téma:** nahrajte `balicky/chemlon-plugin.zip` (Pluginy → Pridať → Nahrať) a aktivujte. Potom `balicky/chemlon-tema.zip` (Vzhľad → Témy → Pridať → Nahrať) a aktivujte.
   *Alternatíva:* skopírujte oba priečinky z `wp-content/` cez FTP/SSH alebo git.
5. **Import obsahu:** Nástroje → **Import FS Chemlon** → Importovať obsah. Import:
   - pridá jazyky slovenčina (predvolený) a English (`en_GB`),
   - nahrá fotky, stránky, zložky, programy, albumy, vystúpenia a kartičky ľudí, v oboch jazykoch a prepojené,
   - zostaví úvodnú stránku z blokov, menu (hlavné, pätička – web, pätička – dokumenty) a stránku Program,
   - vytvorí stránky Pokladňa, Objednávka, Môj účet a Reklamácia,
   - nastaví trvalé odkazy `/%postname%/`, časové pásmo a registráciu zákazníkov.

   Import sa dá spustiť znova, už naimportované veci preskočí. Cez WP-CLI: `wp chemlon import`.
6. **Nastavenia predaja:** Vstupenky → Nastavenia – doplňte presný názov združenia, sídlo, IČO, e-mail a telefón. Tieto údaje sa dopĺňajú do obchodných podmienok aj do e-mailov.
7. **Stripe, e-maily a cron** podľa častí nižšie.
8. **Skúšobný nákup** v testovacom režime, potom so Stripe testovacími kľúčmi (karta `4242 4242 4242 4242`), až potom ostré kľúče.
9. **Prepnutie domény:** presuňte web na `fschemlon.sk` (alebo prepnite doménu na hostingu) a prepíšte adresy:
   `wp search-replace 'https://novy.fschemlon.sk' 'https://fschemlon.sk' --all-tables`
   Potom vypnite „Odradiť vyhľadávače“, v Stripe zmeňte adresu webhooku a uložte Nastavenia → Trvalé odkazy.

## wp-config.php

Pridajte nad riadok `/* That's all, stop editing! */`:

```php
// Stripe – kľúče patria sem, nie do databázy (Vstupenky → Nastavenia ich potom len zobrazí ako nastavené)
define('CHEMLON_STRIPE_SECRET', 'sk_live_...');          // najprv sk_test_...
define('CHEMLON_STRIPE_WEBHOOK_SECRET', 'whsec_...');

// WP-Cron spúšťa cron servera, nie návštevníci (pozri nižšie)
define('DISABLE_WP_CRON', true);

// Bezpečnosť
define('DISALLOW_FILE_EDIT', true);   // žiadny editor súborov v administrácii
define('FORCE_SSL_ADMIN', true);
define('WP_AUTO_UPDATE_CORE', 'minor');
```

Voliteľne `define('CHEMLON_SECRET', '64 náhodných znakov');` – kľúč na podpisovanie odkazov na objednávky. Ak ho nezadáte, plugin si ho vygeneruje a uloží do databázy. **Po spustení predaja ho nemeňte**, inak prestanú platiť odkazy v e-mailoch zákazníkov.

## Cron (každých 5 minút)

Nezaplatené objednávky sa rušia po 60 minútach (dá sa zmeniť) a v noci sa anonymizujú staré objednávky. Na hostingu nastavte cron:

```
*/5 * * * * wget -q -O - "https://fschemlon.sk/wp-cron.php?doing_wp_cron" >/dev/null 2>&1
```

alebo, ak je na serveri WP-CLI: `*/5 * * * * cd /cesta/k/webu && wp cron event run --due-now --quiet`.

Aj bez cronu sa nezaplatené objednávky po uplynutí času zrušia pri najbližšom výbere miest, takže miesta neostanú zablokované natrvalo. Cron zaručí, že sa uvoľnia presne včas.

## Stripe

1. Účet na stripe.com pre občianske združenie (IBAN, overenie štatutára).
2. **Developers → API keys:** tajný kľúč `sk_test_…` / `sk_live_…` → `CHEMLON_STRIPE_SECRET`.
3. **Developers → Webhooks → Add endpoint:**
   - URL: `https://fschemlon.sk/wp-json/chemlon/v1/stripe`
   - udalosti: `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.expired`
   - podpisový kľúč `whsec_…` → `CHEMLON_STRIPE_WEBHOOK_SECRET`
4. Vstupenky → Nastavenia → Platby → **Stripe Checkout** → Uložiť.

Platí sa na stránke Stripe, takže údaje o karte nikdy neprídu na náš server (PCI DSS SAQ A). Poplatok pri bežnej európskej karte je 1,5 % + 0,25 €. Mesačný poplatok nie je. Ak platba príde neskoro a miesta medzitým kúpil niekto iný, plugin ju sám vráti.

## E-maily

Potvrdenia so vstupenkami a obchodnými podmienkami idú cez `wp_mail()`. Na spoľahlivé doručovanie nainštalujte **WP Mail SMTP** (alebo ekvivalent) a napojte ho na schránku domény (napr. `vstupenky@fschemlon.sk`). Pre doménu nastavte SPF, DKIM a DMARC. V Vstupenky → Nastavenia → E-maily zadajte odosielateľa z tej istej domény.

## Používatelia a role

| Rola | Čo môže |
|---|---|
| Administrátor | všetko (pár ľudí, s dvojfaktorovým prihlásením) |
| **Editor** (Mišo) | obsah webu, vystúpenia a celý predaj: objednávky, sedadlá, kódy, reklamácie, kontrola vstupu. Nemení nastavenia platby. |
| **Uvádzač** | len Vstupenky → Kontrola pri vstupe (skenovanie QR kódov mobilom) |
| Odberateľ | zákazník: v administrácii nič nevidí, objednávky má na stránke Môj účet |

Zákazníci môžu nakupovať aj bez registrácie. Odkaz na objednávku im vždy príde e-mailom.

## Bezpečnosť

Plugin už obsahuje tieto opatrenia:

- vypnuté XML-RPC,
- základné bezpečnostné hlavičky,
- skrytý zoznam používateľov v REST API,
- podpísané odkazy na objednávky,
- kontrolu oprávnení a nonce pri každej akcii v administrácii,
- obmedzenie počtu rezervácií a reklamácií z jednej IP,
- záznam zmien (Vstupenky → Záznam zmien),
- GDPR export a výmaz údajov (Nástroje → Export / Vymazanie osobných údajov),
- anonymizáciu objednávok 180 dní po koncerte.

Doplňte:

- **Two Factor** (oficiálny plugin WordPress) pre administrátorov a editorov,
- obmedzenie pokusov o prihlásenie (hosting, Cloudflare alebo plugin, napr. Limit Login Attempts Reloaded),
- **zálohy** – denne databázu, týždenne súbory (hosting alebo UpdraftPlus),
- automatické aktualizácie pluginov (Polylang, SMTP, Two Factor) a pravidelnú aktualizáciu WordPressu.

## Výkon a SEO

- Téma načíta 1 CSS a 1 JS súbor (bez jQuery), písma sú priložené (žiadne Google Fonts) a fotky majú `srcset` a lenivé načítanie.
- **Cache stránok** (podľa hostingu LiteSpeed Cache, WP Super Cache a pod.) je v poriadku. Pokladňa, objednávka a účet posielajú `DONOTCACHEPAGE` a hlavičky proti cache. Pre istotu ich v cache plugine vylúčte: `/pokladna/`, `/objednavka/`, `/ucet/`, `/en/checkout/`, `/en/order/`, `/en/my-account/` a `wp-json/chemlon/`.
- Mapa stránok je jadrová (`/wp-sitemap.xml`). Polylang k nej pridá jazyky.
- Ak nainštalujete SEO plugin (The SEO Framework, Yoast, Rank Math), téma prestane vypisovať vlastné meta značky.

## Ako sa web upravuje

- **Úvodná stránka** = stránka „Úvod“ v editore blokov. Každá časť je blok z kategórie **FS Chemlon** (Úvod s fotkami, Najbližšie vystúpenia, O súbore, Zložky súboru, Pre deti a rodičov, Kde sme hrali, Fotogaléria, Výročie, Pozvite nás, Podpora a partneri). V bočnom paneli sa mení variant, **prechod nad časťou** (vlna, oblúk, šikmo, čipka, rovno), texty a fotky. Poradie sa mení presúvaním blokov. Editor ukazuje časť presne tak, ako bude na webe.
- **Prechod nad pätičkou** a tlačidlo tmavého režimu: Vzhľad → Prispôsobiť → FS Chemlon.
- **Zložky súboru** = stránky so šablónou „Zložka súboru“. Fotka je obrázok stránky, text karty je zhrnutie. Poradie určuje pole „Poradie“.
- **Kartičky ľudí** = blok „Ľudia (kartičky)“ v ktorejkoľvek stránke.
- **Programy súboru** = Programy súboru v menu administrácie. Kartičky sa zobrazujú na stránke Program a Pre organizátorov.
- **Fotogaléria** = albumy. Fotky sa pretiahnu naraz do bloku Galéria v albume. Anglický album použije fotky slovenského, takže fotky sa nahrávajú len raz.
- **Anglická verzia:** pri každej stránke je v bočnom paneli Polylang „+“ na vytvorenie prekladu. Názov a popis webu v angličtine sú v Jazyky → Preklady reťazcov.
- **Obrázky:** prepínač „Obrázky“ v hornej lište (pre prihlásených editorov) ukáže pri každom obrázku na stránke názov súboru, rozmer, kde sa nastavuje, odkaz na zmenu a varovanie, ak je fotka na svoje miesto malá. Logo: Vzhľad → Prispôsobiť → Identita webu (bez neho platí vstavaný nápis Chemlon). Obrázok na zdieľanie: Prispôsobiť → FS Chemlon. Originály fotiek sa ponechávajú do 4000 px a menšie verzie majú kvalitu 90.
- **Údaje v obchodných podmienkach** (názov, IČO, lehota storna…) sú skratky `[chemlon_udaj kluc="org_ico"]`. Menia sa na jednom mieste, v Nastaveniach.

## Predaj vstupeniek

1. **Vystúpenia → Pridať:** názov, popis, obrázok. V poli „Termín, miesto a predaj“ zvoľte „Náš koncert … predaj vstupeniek“ a začiatok. V „Ceny vstupeniek“ pridajte druhy (napr. Dospelí 12 €, Deti 6 €). Zverejniť.
2. **Vstupenky → Sedadlá a predaj:** miesta predané mimo webu, rezervácie (s poznámkou), nepredávané miesta. Predvolené nepredávané miesta celej sály sú v Pláne sály.
3. **Zákazník:**
   - vyberie miesta (pravidlo: v rade bez medzery),
   - má 60 minút na zaplatenie,
   - vyplní údaje a súhlas,
   - zaplatí cez Stripe,
   - dostane e-mail s odkazom na vstupenky s QR kódmi a s obchodnými podmienkami v prílohe.
4. **Storno:** zákazník najneskôr 14 dní pred koncertom na stránke objednávky; usporiadateľ kedykoľvek v Objednávky → detail (s vrátením ľubovoľnej sumy cez Stripe). Lehoty a poplatky sa nastavujú v Nastaveniach aj pri koncerte.
5. **Pri vstupe:** Vstupenky → Kontrola pri vstupe na mobile (kamera, HTTPS) alebo ručné zadanie kódu. Záloha: Prehľad predaja → Stiahnuť zoznam (CSV).
6. **Zrušenie koncertu:** Sedadlá a predaj → Prehľad predaja → Zrušiť podujatie. Všetkým vráti peniaze a pošle e-mail.

## Lokálny vývoj

- **wp-env (Docker):** `npx @wordpress/env start` v priečinku balíka → http://localhost:8888 (admin / password). Potom Nástroje → Import FS Chemlon.
- **LocalWP:** nová stránka, skopírujte priečinky z `wp-content/`, nainštalujte Polylang.
- Test celého predaja: `python3 nastroje/e2e.py` (testuje tlačidlá, platbu, webhook, storno, kontrolu vstupu aj administráciu). Cesty a prihlasovacie údaje sú v hlavičke skriptu.
- Po zmene textov v PHP: `php nastroje/build-translations.php` vygeneruje anglické preklady (`languages/*.po`, `.mo`, `.l10n.php`). Chýbajúce preklady vypíše a doplnia sa do `nastroje/translations-en.php`.

## Otvorené body (mimo kódu)

- Presné údaje OZ (názov, sídlo, IČO) a kontrola obchodných podmienok a zásad ochrany osobných údajov advokátom.
- Stanovy OZ (oslobodenie vstupného od dane), predaj na mieste a e-kasa.
- Zmluva so Stripe a overenie účtu.
- Oznámenie podujatia mestu 7 dní vopred a SOZA – podľa dokumentu o legislatíve v projekte.
