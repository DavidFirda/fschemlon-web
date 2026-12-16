# Ako si web spustiť doma (Windows) a upravovať ho

Web si spustíš na vlastnom počítači v programe **Local**. Je zadarmo a pripraví všetko, čo WordPress potrebuje (PHP, databázu aj e-maily). Na internete z toho nič nie je, kým to sám neprenesieš.

## 0. Najrýchlejšie: vyskúšať v prehliadači

Otvor **https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/DavidFirda/fschemlon-web/main/blueprint.json**. Asi o minútu máš celý web vo WordPresse, prihlásený ako administrátor, so skúšobným koncertom s predajom vstupeniek. Beží len v tvojom prehliadači a po zatvorení karty sa zmeny stratia. Na skutočnú prácu slúži Local nižšie.

## 1. Spustenie (asi 15 minút, prvýkrát)

1. **Nainštaluj Local:** stiahni ho z localwp.com (Windows) a nainštaluj. Pri prvom spustení môžeš registráciu preskočiť.
2. **Vytvor stránku:** v Local klikni **+** → *Create a new site*.
   - Názov: `fschemlon`.
   - Prostredie: *Preferred* (alebo *Custom* s PHP 8.3 a webovým serverom nginx).
   - Meno a heslo administrátora si zvoľ a zapamätaj.
3. **Skopíruj tému a plugin:**
   - V Local pod názvom stránky klikni *Go to site folder*. Otvorí sa priečinok `…\Local Sites\fschemlon\`.
   - Choď do `app\public\wp-content\`.
   - Z rozbaleného `fschemlon-wordpress.zip` skopíruj:
     - `wp-content\themes\chemlon` → do `app\public\wp-content\themes\`,
     - `wp-content\plugins\chemlon` → do `app\public\wp-content\plugins\`,
     - `CLAUDE.md` → do `app\public\wp-content\` (pravidlá pre Claude Code).
4. **Zapni web:** v Local klikni *Start site* a potom *WP Admin*. Prihlás sa.
5. **Slovenčina:** Settings → General → Site Language → **Slovenčina** → Save.
6. **Polylang:** Pluginy → Pridať nový → do vyhľadávania napíš „Polylang“ → Inštalovať → Aktivovať. Sprievodcu Polylangu preskoč (jazyky nastaví import).
7. **Zapni web súboru:**
   - Pluginy → *FS Chemlon – obsah a vstupenky* → **Aktivovať**,
   - Vzhľad → Témy → *FS Chemlon* → **Aktivovať**.
8. **Import obsahu:** Nástroje → **Import FS Chemlon** → Importovať obsah. Trvá asi minútu. Potom klikni na názov webu vľavo hore, alebo v Local na *Open site*.

Ďalšie spustenie už je len: otvor Local → *Start site* → *Open site*.

**Skúšobný nákup:** web je v testovacom režime, nič sa neplatí. Vyber miesta pri koncerte, vyplň údaje a klikni „Zaplatiť (test)“. E-maily, ktoré by web poslal zákazníkovi, uvidíš v Local v časti *Tools → Mailpit*. Tak si skontroluješ aj potvrdenie so vstupenkami.

Koncert na skúšku: Vystúpenia → Pridať.
- Zvoľ „Náš koncert … predaj vstupeniek“ a dátum v budúcnosti.
- V časti Ceny vstupeniek pridaj napr. „Dospelí, 12“.
- Klikni Zverejniť.

**Ukázať web niekomu inému:** v Local zapni *Live Link* (treba sa prihlásiť do bezplatného účtu Local). Dostaneš dočasnú adresu, ktorú pošleš Mišovi alebo Tomášovi.

## 2. Čo upravuješ v administrácii a čo v kóde

Toto je najdôležitejšie pochopiť:

| Čo chceš zmeniť | Kde | Kam sa to uloží |
|---|---|---|
| Texty, nadpisy, fotky, poradie častí úvodu, prechody, kartičky ľudí, koncerty, ceny, albumy, menu, logo | **v administrácii WordPressu** | do **databázy** (kód sa nemení) |
| Vzhľad, ktorý sa v administrácii nastaviť nedá (rozloženie, farby, nové funkcie, nové polia) | **v súboroch témy a pluginu** (cez Claude Code) | do **súborov** v `wp-content\themes\chemlon` a `wp-content\plugins\chemlon` |

- Úpravy v administrácii **nemenia kód** a kód sa podľa nich sám neprepisuje. Obsah žije v databáze, kód je len „šablóna“, ktorá ho zobrazí.
- Keď zmeníš kód, **stačí obnoviť stránku v prehliadači (F5)**. Nič sa nekompiluje ani nespúšťa.

### Úpravy kódu cez Claude Code

1. Otvor terminál (PowerShell) a prejdi do priečinka webu:
   `cd "$HOME\Local Sites\fschemlon\app\public\wp-content"`
2. Spusti `claude` a napíš, čo chceš zmeniť. Napríklad: „v pätičke chcem pridať odkaz na YouTube“ alebo „karty programov nech majú väčšie fotky“.
3. Claude Code si prečíta `CLAUDE.md` (pravidlá projektu) a upraví súbory. Výsledok vidíš po F5 v prehliadači.

**Odporúčanie:** pred prvou úpravou si v tom priečinku zapni git (`git init`, potom `git add . && git commit -m "zaciatok"`). Každú zmenu sa dá vrátiť a Tomášovi pošleš presne to, čo sa zmenilo, napríklad cez súkromný repozitár na GitHube. Claude Code ti s tým pomôže.

## 3. Obrázky – každý sa dá zmeniť

- **Prepínač „Obrázky“** v hornej čiernej lište (keď si prihlásený a pozeráš web) označí každý obrázok na stránke. Ukáže:
  - **názov súboru** a **veľkosť v pixeloch**,
  - **kde sa nastavuje**, napríklad „Blok Úvod s fotkami na tejto stránke“ alebo „Obrázok stránky zložky“,
  - **zelený rámik** = kvalita v poriadku, **červený** = fotka je na to miesto malá (napíše, koľko pixelov treba),
  - odkazy **Zmeniť** (otvorí stránku, kde sa obrázok vyberá), **V knižnici médií** a **Otvoriť** (celá fotka).

  Prepínač si pamätá stav, kým ho nevypneš.
- **V editore bloku** sú pri každej fotke náhľad, názov súboru a rozmer, pri malej fotke aj červené upozornenie. Tlačidlom **Zmeniť fotku** vyberieš inú z knižnice alebo nahráš novú.
- **Logo:** Vzhľad → Prispôsobiť → Identita webu → Logo.
  - Bez vlastného loga sa použije vstavaný nápis Chemlon.
  - Logo s priehľadným pozadím web sám prefarbí (modré v hlavičke, biele na fotkách). Ak ho chceš v pôvodných farbách, zaškrtni „Logo vo vlastných farbách“.
- **Ikona webu** (v karte prehliadača): Vzhľad → Prispôsobiť → Identita webu → Ikona webu.
- **Obrázok pri zdieľaní** na Facebooku: Vzhľad → Prispôsobiť → FS Chemlon.
- **Fotky stránok, zložiek, programov, koncertov a albumov:** v editore danej stránky vpravo „Obrázok“. Fotky albumu sú v bloku Galéria.

### Najlepšia kvalita

- Web si nechá **originál fotky až do 4000 px** (WordPress by ich inak zmenšil na 2560 px). Menšie verzie robí v **kvalite 90** (WordPress inak 82).
- Každému návštevníkovi posiela **najväčšiu verziu, ktorú jeho obrazovka využije**, aj na ostrých a veľkých displejoch. Do lupy (zväčšenie fotky po kliknutí) ide originál.
- **Terajšie fotky sú z pôvodného webu a majú väčšinou len 1344 px.** Prepínač „Obrázky“ ukáže, ktoré treba vymeniť. Najlepšie sú **originály z fotoaparátu alebo od fotografa**. Na fotky cez celú šírku obrazovky (úvod, pozadia) aspoň **2400 px na šírku**, na ostatné aspoň 1200 px.
- Fotku nahráš v Médiá → Pridať (alebo rovno pri výbere v bloku). Ak chceš vymeniť súbor tak, aby sa zmenil všade naraz, nainštaluj plugin **Enable Media Replace**. Pri fotke v knižnici sa potom objaví „Nahradiť médium“.

## 4. Ako sa to potom dostane na ostrý web

- **Kód** (téma a plugin): Tomášovi pošleš priečinky `themes\chemlon` a `plugins\chemlon` (zip alebo git). On ich nahrá na hosting podľa `NASADENIE.md`.
- **Obsah, ktorý si nastavil doma**, napríklad nové fotky a texty, je v databáze tvojho Local webu. Máš dve možnosti:
  1. **Preniesť celý web** naraz pluginom *All-in-One WP Migration*: doma Export → súbor → na serveri Import. Hodí sa pri prvom spustení.
  2. Na serveri spustiť **Import FS Chemlon** a úpravy obsahu robiť už priamo tam.

  Po spustení ostrého webu odporúčame upravovať obsah už len na ňom. Doma len skúšať a meniť kód.
- Ak web doma „rozbiješ“, nič sa nedeje. V Local ho zmažeš a za 15 minút máš nový.
