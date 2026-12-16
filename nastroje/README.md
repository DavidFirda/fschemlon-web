# Nástroje

| Súbor | Na čo |
|---|---|
| `e2e.py` | Test celého predaja na lokálnom webe (Python 3 + `requests`). Nastavte `CHEMLON_BASE` (adresa webu), `CHEMLON_WP` (priečinok WordPressu), `CHEMLON_ADMIN` a `CHEMLON_ADMIN_PASS`. Do `wp-content/mu-plugins/` dajte `mail-catcher.php`, aby sa e-maily neodosielali. |
| `wp.php`, `make-concert.php` | Pomocníci testu (spúšťajú PHP s WordPressom, vytvoria testovací koncert o 20 dní). |
| `build-translations.php` | Vygeneruje anglické preklady témy a pluginu (`.po`, `.mo`, `.l10n.php`). |
| `extract.php`, `slovnik-en.php`, `translations-en.php` | Zoznam textov na preklad, slovník z prvej verzie webu a doplnené preklady. |
| `export-old-app.php` | Export obsahu zo samostatnej PHP aplikácie (prvá verzia webu) do `import/content.json`. |

Testovací web nikdy nespúšťajte proti ostrej databáze: test maže objednávky.
