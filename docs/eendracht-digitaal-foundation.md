# Eendracht Digitaal – hosting en configuratie

Dit document beschrijft de actuele technische inrichting. Het vervangt oudere instructies die uitgingen van een mapstructuur buiten de document root; de huidige PHP-bootstrap leest configuratie uit de afgeschermde map `site/config/`.

## Omgevingen
| Omgeving | Hostnaam | Git-/deployroute | Database |
|---|---|---|---|
| TEST | `test.vb74.nl` | `develop` → automatische TEST-deployment na merge | Afzonderlijke TEST-database |
| PRODUCTIE | `productie.vb74.nl` | Afzonderlijke, handmatige en beschermde vrijgave | Afzonderlijke PRODUCTIE-database |

Productie wordt nooit automatisch bijgewerkt door een merge naar `develop`. Vraag altijd expliciete goedkeuring voordat een productie-release wordt uitgevoerd.

## Applicatieconfiguratie
`site/app/bootstrap.php` bepaalt de omgeving op basis van `HTTP_HOST`:
- `productie.vb74.nl` → `site/config/productie.php`
- overige hosts (waaronder TEST) → `site/config/test.php`

Elk configuratiebestand retourneert een PHP-array met minimaal `DB_HOST`, `DB_NAME`, `DB_USER` en `DB_PASSWORD`. Optioneel: `APP_TIMEZONE`. PHP-FPM-omgevingsvariabelen hebben voorrang op waarden uit het bestand.

**Belangrijk:** de map `config` wordt door de root-`.htaccess` geblokkeerd voor HTTP-verzoeken. Houd de configuratiebestanden uitsluitend op de server, zet ze nooit in Git en deel nooit wachtwoorden in tickets, chat of documentatie. Controleer bij hostingwijzigingen of de bestandsrechten en HTTP-blokkade blijven werken.

## Database en migraties
Gebruik MySQL/MariaDB met `utf8mb4`, aparte databasegebruikers en aparte databases voor TEST en PRODUCTIE. De SQL-bestanden staan in `site/database/migrations/` en worden in oplopende volgorde uitgevoerd.

1. `001_initial_schema.sql` – organisaties, personen, accounts, rollen, lidmaatschappen, muziekcatalogus en basisdomeinen.
2. `002_eendracht_digitaal_modules.sql` – bladmuziekbestanden, producten, evenementen en verkoop/bestellingen.
3. `003_members_import_actions.sql` – instrument bij leden, type evenement/actie en productkoppelingen.
4. `004_user_invitations.sql` – eenmalige accountuitnodigingen.
5. `005_mail_and_password_resets.sql` – SMTP-instellingen en wachtwoordresets.
6. `006_music_work_type.sql` – Type-veld bij muziekstukken.\n7. `007_facebook_news.sql` – Facebook-nieuwsberichten en synchronisatiestatus.\n8. `008_agenda_module.sql` – agenda-items, bijlagen en rollen voor onderdelen.\n9. `009_content_management.sql` – CMS-pagina's en menu-items.\n10. `010_content_media.sql` – mediabibliotheek. Vereist PHP GD met WebP-ondersteuning voor conversie en een schrijfbare uploadmap.\n11. `011_vereniging_menu_bestuur.sql` – menu-indeling en bestuursinformatie.\n12. `012_fanfare_slagwerk_repetities.sql` – bijgewerkte fanfare-/slagwerkgroepinhoud, dirigenten op de ensemblepagina's en repetitiesubmenu's. Deze migratie hoort bij PR #47 en is nog niet bevestigd als uitgevoerd.

Voer migraties eerst uit op TEST en controleer de werking. Voer ze pas op PRODUCTIE uit als de bijbehorende applicatieversie expliciet is vrijgegeven. Voer een niet-idempotente migratie niet nogmaals uit als de kolom al bestaat.

## Deployments en Git
- `main`: historische/baseline branch; niet de dagelijkse integratiebranch.
- `develop`: integratiebranch en bron voor TEST.
- `feature/*` en `fix/*`: werkbranches; wijziging via pull request.
- GitHub Actions voert PHP-syntaxcontrole uit voor pull requests naar `develop`. De TEST-deployment gebruikt GitHub Actions en FTPS-secrets.
- FTPS-host, gebruiker, token/wachtwoord en remote directory worden uitsluitend als GitHub Secrets beheerd. Zet waarden nooit in YAML of documentatie.
- Controleer na merge de Actions-run en daarna de TEST-site. Een succesvolle workflow is geen vervanging voor functionele acceptatietest.

## Applicatieonderdelen
- Publieke verenigingswebsite met CMS-pagina's, menu-indeling en mediabibliotheek; daarnaast de aparte OPMAAT-route.\n- Fanfare- en slagwerkgroeppagina's tonen de repetitie-informatie en het profiel van de bijbehorende dirigent. Het submenu Repetities verwijst naar de repetitiesectie op dezelfde pagina.
- Beheeromgeving `/beheer`: leden, rollen/toegang, bladmuziek, producten, evenementen/acties, bestellingen en betalingen.
- Publieke bestelroute `/bestellen`.
- Account activeren via `/account-activeren`; wachtwoord aanvragen/resetten via `/wachtwoord-vergeten` en `/wachtwoord-resetten`.
- SMTP-instellingen voor bevoegde beheerders via `/beheer/mailinstellingen`.
- PDF-bladmuziek staat in beschermde serveropslag onder `site/storage/music`; de database bewaart bestandsmetadata.

## Beveiliging en privacy
- PDO prepared statements en server-side validatie.
- Beheersessies, CSRF-tokens en rolgebaseerde toegang.
- Wachtwoorden worden gehasht; uitnodigings- en resetlinks gebruiken gehashte, eenmalige tokens met vervaltijd.
- SMTP-wachtwoord wordt versleuteld opgeslagen. De huidige sleutelafleiding is gekoppeld aan `DB_PASSWORD`; bij wijziging van de databasewachtwoordconfiguratie moeten SMTP-gegevens opnieuw worden opgeslagen.
- Gebruik geen echte persoonsgegevens in testdata tenzij daarvoor een expliciete grondslag en passende beveiliging zijn geregeld.

## Onderhoud van documentatie
Bij iedere feature- of fix-PR:
1. Controleer of README, dit document, `docs/technisch-overzicht.md` en `docs/website-wiki.md` nog kloppen.
2. Werk de beheerpagina **Techniek & documentatie** bij als zichtbare functionaliteit, rollen, routes, migraties, tools of deploymentafspraken wijzigen.
3. Vermeld nieuwe migraties en uitvoervolgorde in de PR-beschrijving.
4. Houd branchstatussen actueel; vermeld alleen branches die nog actief zijn.
5. Noteer wat daadwerkelijk is getest en wat nog niet is getest. Claim nooit een deployment zonder een geslaagde Actions-run.
