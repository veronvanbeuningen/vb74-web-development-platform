# Technisch overzicht – Eendracht Digitaal

**Documentstatus:** 28 december 2026  
**Repository:** veronvanbeuningen/vb74-web-development-platform  
**Gebruikershandleiding:** [Beheerwiki](website-wiki.md)

## 1. Doel en scope
Eendracht Digitaal is een maatwerk PHP-applicatie en geen WordPress-installatie. De repository bevat gedeelde basisfunctionaliteit voor Muziekvereniging Eendracht Afferden en Muziekschool OPMAAT. Dit document is bedoeld voor technisch beheer, ontwikkelaars en degene die deployments en databasewijzigingen uitvoert.

## 2. Architectuur en componenten
| Onderdeel | Locatie / status |
|---|---|
| Publieke applicatie | site/index.php |
| Beheerapplicatie | site/admin/index.php |
| Presentatie | site/assets/css/site.css en site/assets/css/admin.css |
| Bootstrap | site/app/bootstrap.php |
| Beschermde configuratie | site/config/ (niet in Git) |
| Database-migraties | site/database/migrations/ |
| Mailhelper | site/app/mailer.php |
| Facebook-sync | site/cron/facebook-news-sync.php |
| Bestandsopslag | site/storage/ en media-uploadmap |
| CI/CD | .github/workflows/ |

Server-rendered PHP bouwt de pagina's op. PDO verzorgt de verbinding met MySQL/MariaDB. Apache rewrite-regels en .htaccess verzorgen routing en afscherming.

De publieke navigatie gebruikt responsive CSS in `site/assets/css/site.css`. Op mobiel staat de socialmedia-rij (`.mobile-nav-socials`) direct na de laatste menuoptie in de uitklapbare navigatie. De mobiele navigatie groeit mee met de inhoud (`min-height: 0`, `max-height: none`, `overflow: visible`); de socialmedia-rij heeft een gewone bovenmarge en wordt niet met een automatische flexmarge naar de onderkant van het scherm geduwd.

## 3. Technische versies en verificatie
| Onderdeel | Bekend / bevestigd | Nog te verifiëren |
|---|---|---|
| PHP | CI-workflow configureert PHP 8.6. | Werkelijke PHP-runtime op TEST en PRODUCTIE en benodigde extensies. |
| Node.js | TEST-workflow configureert Node.js 22. | Alleen relevant als package.json/package-lock.json wordt gebruikt. |
| Database | MySQL-compatibel, PDO, InnoDB en utf8mb4. | Exacte MySQL- of MariaDB-distributie en serverversie. |
| Webserver | Apache rewrite/.htaccess-inrichting. | Exacte versie en modules op hosting. |
| TEST-transport | GitHub Actions publiceert via FTPS op poort 21. | Hostingaccount en remote directory bij wijzigingen controleren. |
| Mail | Eigen SMTP-helper met TLS en versleutelde SMTP-credentials. | Actuele provider, host, poort en modus via beheerinstellingen. |

De repository bewijst niet welke PHP-runtime op de hosting is geselecteerd. Controleer dit per omgeving in het WebReus-paneel. Publiceer geen phpinfo-pagina en documenteer geen geheimen.

## 4. Omgevingen en configuratie
| Omgeving | Host | Branch / deployment | Database |
|---|---|---|---|
| TEST | https://vb74.nl/eendracht/test/ | develop; automatische deployment via GitHub Actions/FTPS | c27433_eendracht_test (eerder bevestigd) |
| PRODUCTIE | https://vb74.nl/eendracht/productie/ | Afzonderlijke handmatige beschermde vrijgave | Eigen productieconfiguratie en database |

De padgebaseerde installaties staan onder `web/eendracht/test` en `web/eendracht/productie`, relatief aan de FTPS-startmap (één niveau boven `web`). `site/app/bootstrap.php` herkent omgevingen aan de hand van `/eendracht/test` en `/eendracht/productie`, met behoud van legacy-hostdetectie voor de oude subdomeinen. `app_url()` maakt interne links en redirects subdirectory-bewust; `app_absolute_url()` bouwt volledige URL's voor e-mailuitnodigingen en wachtwoordherstel op met hetzelfde installatiepad. `APP_ORIGIN` kan optioneel de domein-origin overschrijven (zonder subdirectory). De HTML-uitvoercontrole herschrijft root-relatieve `href`, `src`, `action`, `formaction`, `poster` en `data-src`-attributen voor installaties in een subdirectory. De beheeromgeving haalt de actuele rolcodes bij elk verzoek opnieuw op uit `organization_user_roles`; sessie-inhoud is niet leidend voor autorisatie. De route- en actieautorisatie scheidt platform-/organisatiebeheer, bestuur (uitsluitend Vereniging beheer), Website beheer en communicatie (Website & communicatie plus Techniek), ledenadministratie en agenda-leesrechten. Een account met alleen `membership_admin` kan uitsluitend de ledenmodule gebruiken en leden aanmaken, wijzigen, importeren en exporteren. Bestuur heeft de verenigingsbeheerfuncties maar geen systeembeheer. Alleen platform-/organisatiebeheerders kunnen rollen toekennen. Accountactivering beëindigt een eventuele bestaande `eendracht_admin`-sessie in dezelfde browser. Een bestaand gebruikersaccount wordt bij roltoekenning niet opnieuw gekoppeld aan een ander ledenrecord als het al een `person_id` heeft.

De applicatie gebruikt respectievelijk `site/config/test.php` en `site/config/productie.php`; deze bestanden blijven buiten Git. TEST en PRODUCTIE hebben elk een eigen database en sessiecookiepad. Omgevingsvariabelen hebben voorrang op configuratiebestanden.

Databasegebruikers, wachtwoorden en configuratiebestanden mogen niet in Git worden opgenomen. De .htaccess-afscherming van interne mappen is onderdeel van de beveiligingsgrens.

## 5. Branch- en releasemodel
- develop is de integratiebranch en bron voor TEST.
- feature/* en fix/* zijn werkbranches.
- Pull requests naar develop zijn de standaardroute.
- Merge naar develop start Test and deploy TEST.
- Productie wordt alleen via de afzonderlijke handmatige workflow en beschermde GitHub Environment vrijgegeven. De productie-remote map is `web/eendracht/productie`; `PROD_BASE_URL` hoort `https://vb74.nl/eendracht/productie` te bevatten.
- Een TEST-merge is geen productie-release.

Na iedere merge: controleer de workflowrun op completed/success, controleer de TEST-website, controleer benodigde handmatige migraties en registreer de werkelijk uitgevoerde functionele tests. Een merge of lege statusrespons is op zichzelf geen bewijs dat deployment is geslaagd.

## 6. TEST-workflow
Bestand: .github/workflows/test-and-deploy-test.yml.

De workflow haalt de code op, configureert PHP 8.6 en Node.js 22, voert scripts/test.sh uit, maakt met scripts/package.sh een release-artifact, uploadt het artifact en publiceert dit via SamKirkland/FTP-Deploy-Action v4.3.5 met expliciete FTPS naar `web/eendracht/test`. Daarna voert `scripts/smoke-test.sh` een TEST-smoketest uit op `TEST_BASE_URL` (standaard `https://vb74.nl/eendracht/test`) met marker `TESTOMGEVING`.

De workflow verwijdert niet de volledige remote directory. FTPS-gegevens staan als secrets in de GitHub Environment test. Configbestanden worden alleen aangemaakt als ze nog ontbreken; bestaande configuratie wordt niet overschreven.

**Belangrijk:** de workflow voert geen SQL-migraties uit en maakt geen databaseback-up.

## 7. Database-migraties 001–024
SQL-migraties staan in site/database/migrations en moeten handmatig worden uitgevoerd. Controleer de actuele schema-status en maak vooraf een passende back-up.

| Nr. | Bestand | Doel |
|---|---|---|
| 001 | 001_initial_schema.sql | Basisstructuur organisatie, personen, accounts, rollen, lidmaatschappen en muziekcatalogus. |
| 002 | 002_eendracht_digitaal_modules.sql | Bladmuziekbestanden, verkoop, producten, evenementen en orders. |
| 003 | 003_members_import_actions.sql | Aanvullende ledenimport- en actie-/productrelaties. |
| 004 | 004_user_invitations.sql | Accountuitnodigingen. |
| 005 | 005_mail_and_password_resets.sql | Mailinstellingen en wachtwoordherstel. |
| 006 | 006_music_work_type.sql | Type-veld bij muziekstukken. |
| 007 | 007_facebook_news.sql | Facebook-nieuws en synchronisatiestatus. |
| 008 | 008_agenda_module.sql | Agenda-items, bijlagen en doelgroep-/onderdeelrollen. |
| 009 | 009_content_management.sql | CMS-pagina's en menu-items. |
| 010 | 010_content_media.sql | Mediabibliotheek. |
| 011 | 011_vereniging_menu_bestuur.sql | Verenigingsmenu en bestuursinformatie. |
| 012 | 012_fanfare_slagwerk_repetities.sql | Ensemble-inhoud, dirigentenprofielen en repetitiesubmenu's. |
| 013 | 013_public_menu_structure.sql | Publieke menu-indeling. |
| 014 | 014_public_pages_sponsors.sql | Publieke pagina's en sponsorstructuur. |
| 015 | 015_content_media_tags_homepage.sql | Fototags en homepage-selectie. |
| 016 | 016_eendracht_history_and_ensemble_updates.sql | Historie en ensemble-updates. |
| 017 | 017_public_forms_settings_and_submissions.sql | Instellingen en inzendingen openbare formulieren. |
| 018 | 018_content_media_title.sql | Optionele titel bij mediabestanden. |
| 019 | 019_content_page_image_tag.sql | Fototag voor hoofdafbeelding CMS-pagina. |
| 020 | 020_homepage_youtube_videos.sql | Twee YouTube-items voor homepagegalerij. |
| 021 | 021_seasonal_atmosphere.sql | Instellingen voor de seizoenssfeer op de publieke website. |
| 022 | 022_add_website_communication_role.sql | Rol Website beheer en communicatie. |
| 023 | 023_oliebollenactie_and_order_management.sql | Verkoopdeadlines, QR-betaalinstructies per product/actie, afhaal- en bezorggegevens en beheer van verkooporders. |
| 024 | 024_event_images.sql | Afbeeldingspad bij evenementen/acties (`events.image_path`). |

Migratiebestanden tonen wat in code beschikbaar is, niet wat op een specifieke database is toegepast. Migraties 016 en 017 zijn eerder als geïmporteerd in TEST bevestigd. Migraties 022, 023 en 024 zijn door de gebruiker als geïmporteerd in TEST bevestigd. Migratie 021 maakt de tabel `seasonal_atmosphere_settings` aan; 022 voegt de rol `website_communication` toe; 023 breidt verkoop en bestellingen uit; 024 voegt `events.image_path` toe. Verifieer overige statussen rechtstreeks op de database. Verifieer de status van overige migraties rechtstreeks op de database. Voer een niet-idempotente migratie niet blind opnieuw uit.

## 8. Functionele modules en opslag

De beheer-navigatie groepeert verenigingsfuncties onder **Vereniging beheer**: Ledenadministratie (`module=leden`), Bladmuziekarchief (`module=bladmuziek`), Verkoop & concertkaarten (`module=verkoop`) en Agenda (`module=agenda`). **Website & communicatie** bevat de CMS-, formulier-, media-, nieuws-, statistieken-, sfeer- en sponsorfuncties. **Techniek** bevat e-mailinstellingen, PHP-errorlog, status en de website-wiki.
- CMS: content_pages en content_menu_items; beheer via module=pagina.
- Formulieren: public_form_settings en public_form_submissions; beheer via module=formulieren. De instellingenpagina toont per formulier (contact, membership, volunteer, club100 en sponsor) een eigen kaart met bestemmingsmailadres en een directe link naar de bijbehorende inzendingen. De knop 'Ingezonden formulieren' opent alle inzendingen; de lijst ondersteunt filtering via de queryparameter form. De parameter wordt alleen geaccepteerd voor bekende form-codes. Statussen zijn new, in_progress, handled en archived.
- Media: content_media; beheer via module=media. Afbeeldingsverwerking vereist PHP GD met WebP-ondersteuning. Verwijderen verloopt via een aparte controle-/previewdialoog en een afzonderlijke resultaatdialoog. De server controleert organisatie-eigendom en het aantal verwijderde database-records; fysieke uploads worden alleen verwijderd wanneer het opgeloste pad aantoonbaar binnen de uploadmap valt. Een mislukte bestandsopruiming wordt als gedeeltelijk resultaat gemeld.
- Sponsoren: content_sponsors; beheer via module=sponsoren.
- Facebook: facebook_news_posts en facebook_news_sync_state; beheer via module=nieuws.
- Agenda: agenda-items en bijlagen; doelgroepcontrole op basis van rollen/groepen.
- Leden/accounts: personen, lidmaatschappen, gebruikers, rollen en uitnodigingen.
- Muziek: muziekcatalogus en PDF-partituren in site/storage/music.
- Verkoop: producten, evenementen/acties, bestellingen, orderregels en handmatig geregistreerde betalingen. Betaal-QR-afbeeldingen worden via de bestaande veilige media-upload (JPG/PNG/WebP naar WebP) opgeslagen; het bestaande payment_qr_url-veld bevat nu het interne bestandspad. Bij een actie wordt een ingestelde actie-QR voor het totaalbedrag getoond; anders kunnen de QR-codes van bestelde producten worden getoond.

## 9. CMS versus vaste pagina's
De CMS-module beheert records in content_pages en content_menu_items. De publieke routering en een aantal pagina's/secties zijn rechtstreeks in site/index.php geprogrammeerd. De site gebruikt dus een gemengd model: CMS-tekst en menu-instellingen worden via beheer gewijzigd; vaste templates, bijzondere landingspagina's, formulieren en interacties vragen een codewijziging. Een vaste pagina kan tegelijk CMS- of mediabibliotheekgegevens ophalen.

## 10. Integraties en servervoorwaarden
- Facebook: Page ID, Page Access Token, cron-secret en eventuele IP-allowlist in beschermde serverconfiguratie. Het Page Access Token wordt verkregen via een Meta-systeemgebruiker die aan de app en Facebook-pagina is toegewezen; zie docs/facebook-news.md.
- Formulieren: openbare formulieren gebruiken Cloudflare Turnstile.
- Media: PHP GD met WebP-ondersteuning en een schrijfbare uploadmap zijn nodig.
- Mail: eigen SMTP-helper met TLS; na wijziging van databasegeheim de mailconfiguratie controleren.
- PDF's: partituren staan in site/storage/music en worden via de gecontroleerde beheerroute aangeboden.

## 11. Beveiliging en privacy
- PDO prepared statements en server-side validatie.
- Sessiebeheer, CSRF-tokens en rolgebaseerde toegangscontrole.
- Wachtwoorden met PHP password hashing; uitnodigings- en reset-tokens gehasht en tijdelijk geldig.
- SMTP-credentials versleuteld opgeslagen; controleer mailconfiguratie bij rotatie van databasegeheimen.
- Uploads op bestandstype en omvang valideren; bestanden afgeschermd opslaan.
- Configuratie, tokens, wachtwoorden en persoonsgegevens nooit committen.
- Beperk exports en toegang tot leden- en bestelgegevens.

## 12. Back-up en herstel
Deployment en databasebeheer zijn afzonderlijke processen. TEST-deployment uploadt applicatiebestanden, maar migreert of back-upt geen database. Database- en bestandsback-ups moeten via de hosting-/beheerprocedure afzonderlijk zijn ingericht en gecontroleerd. Zie docs/it-continuity-disaster-recovery.md.

## 13. Documentatie en wijzigingsproces
Bij wijzigingen aan functionaliteit, rollen, routes, database, hosting of deployment moeten docs/website-wiki.md, docs/technisch-overzicht.md en de ingebouwde wiki in site/admin/index.php worden bijgewerkt. Voeg migraties en uitvoeringsvolgorde toe, en vermeld in de PR welke tests daadwerkelijk zijn uitgevoerd.

## Ledenadministratie en rolbeheer
De beheerinterface combineert lidgegevens en accountrollen op één bewerkformulier. Het aparte overzicht voor roltoekenning is verwijderd. Bestaande leden kunnen worden gezocht op naam, e-mailadres of lidnummer. Nieuw lid toevoegen en CSV-import/-export zijn ingeklapt weergegeven.

Bij een update van een bestaand lid worden geselecteerde bestaande accountrollen direct bijgewerkt; deze actie maakt geen uitnodiging aan en verstuurt geen e-mail. Bij het aanmaken van een nieuw lid kunnen rollen worden meegegeven. Alleen wanneer bij die nieuwe registratie rollen zijn gekozen, wordt een nieuw gebruikersaccount met een 48-uurs activatielink aangemaakt en de uitnodiging verzonden. De lidsoort wordt intern op `Lid` gezet. Rolbeheer blijft beperkt tot organisatiebeheerders en platformbeheerders; platform-/organisatiebeheerrollen kunnen alleen door een platformbeheerder worden toegekend.


### Autorisaties Bestuur en Website beheer
De rol `board` heeft uitsluitend toegang tot de modules onder Vereniging beheer: agenda, bladmuziekarchief, ledenadministratie en verkoop/concertkaarten. De aparte rol `website_communication` heeft toegang tot Website & communicatie en Techniek (e-mailinstellingen, PHP-errorlog, status en website-wiki), maar niet tot Vereniging beheer en niet tot roltoekenning. Alleen `organization_admin` en `platform_admin` kunnen rollen toekennen en beheren.

### Homepageblok Actueel
Het homepageblok Actueel haalt maximaal vier items op uit `events` met `organization_id`, `sales_open=1`, `starts_at>NOW()` en `event_type IN ('event','action')`, oplopend op `starts_at`. Concerten linken rechtstreeks naar `/kaarten?event=<event_id>`; acties naar `/acties`. De `/kaarten`-route laadt `site/shop/index.php` en filtert bij een geldige `event`-queryparameter op het betreffende evenement. De legacy-route `/bestellen` wordt intern herschreven naar `shop/index.php`; gebruik geen externe relatieve redirect naar `kaarten`, omdat die op padgebaseerde hosting het fysieke serverpad in de browser-URL kan laten belanden. Facebook-nieuws blijft in de rechterkolom. De twee kolommen worden op smalle schermen gestapeld. De selectie is dynamisch; er is geen extra migratie nodig.



## Verkoopuitbreiding – migratie 023
Migratie 023 voegt verkoopdeadlines, QR-betaalinstructies per product/actie en afhaal-/bezorggegevens aan bestellingen toe. De oliebollenactie met zes productvarianten wordt idempotent klaargezet. Bestellingen zijn per actie/ticket te filteren en als CSV te exporteren. QR-betaling is handmatig en wordt niet automatisch gevalideerd.


## Migratie 024 – afbeeldingen bij verkoopacties
`024_event_images.sql` voegt `events.image_path` toe. Beheer gebruikt de bestaande veilige image-uploadhelper (WebP-conversie) en content_media voor bibliotheekselectie; de publieke bestelpagina toont de gekoppelde afbeelding boven het formulier.


### Migraties 025 en 026 – muziekgenres en BUMA-uitvoeringen
`025_music_genres_and_buma.sql` voegt de beheerde genrecatalogus en de tabel `music_work_performances` toe voor BUMA-uitvoeringen die aan een muziekstuk zijn gekoppeld. `026_music_work_multiple_genres.sql` voegt `music_work_genres` toe als many-to-many-koppeltabel, zodat één muziekstuk meerdere genres kan hebben. De applicatie gebruikt de genres in toevoegen, bewerken, CSV-import/export, filteren en het muziekoverzicht.

In het formulier **Muziekstuk toevoegen** kunnen BUMA-uitvoeringen direct worden geregistreerd. De velden voor uitvoeringsjaren accepteren meerdere jaartallen, gescheiden door spaties of puntkomma's (bijvoorbeeld `2024 2025; 2026`). Bij bewerken worden BUMA-registraties per concertnaam gegroepeerd; de jaren binnen een concertgroep kunnen gezamenlijk worden aangepast en er kan een extra concertregistratie worden toegevoegd. Verschillende concertnamen blijven afzonderlijk bewerkbaar. Het BUMA-overzicht filtert op uitvoeringsjaar en kan als Excel/CSV worden geëxporteerd.

**TEST-status:** migraties 025 en 026 zijn door de beheerder als geïmporteerd bevestigd. De deploymentworkflow voert SQL-migraties niet uit; controleer de status van andere omgevingen afzonderlijk.


## 14. Verkooproutes en URL-opbouw
De applicatie draait in subdirectories (`/eendracht/test` en `/eendracht/productie`). Interne URL's moeten daarom via `app_url()` worden opgebouwd; gebruik geen filesystem-pad, `DOCUMENT_ROOT` of relatieve externe redirect als browserbestemming.

| Doel | Route | Gedrag |
|---|---|---|
| Concert/ticketverkoop | `/kaarten?event=<event_id>` | Opent de bestelpagina voor uitsluitend het gekozen evenement. |
| Algemeen overzicht kaarten | `/kaarten` | Opent de algemene verkoop-/bestelpagina. |
| Acties | `/acties` | Opent het actieoverzicht/de actiepagina. |
| Legacy bestellen | `/bestellen` | Interne rewrite naar `shop/index.php`; geen externe redirect. |

De homepage maakt concertlinks met `app_url('kaarten')` en geeft het evenement-ID als queryparameter mee. De shop valideert de parameter en beperkt de evenementenlijst tot dat ID. Actielinks blijven naar `app_url('acties')` verwijzen. De .htaccess-regel voor `bestellen` moet een interne rewrite zijn: `RewriteRule ^bestellen/?$ shop/index.php [L,QSA]`. Een regel met een externe redirect naar het relatieve pad `kaarten` is onjuist voor deze subdirectory-installatie.

**Diagnose bij foutieve URL:** controleer de adresbalk. Een URL met `/var/www/`, `/web/` of een ander absoluut serverpad is fout; dit zijn filesystem-locaties en nooit publieke URL's. Controleer vervolgens de href van de homepageknop, `app_url()`, de rewrite-regel in `site/.htaccess` en de uiteindelijke redirectketen.

**Functionele acceptatie:** klik vanaf homepage Actueel/Tickets op een concert; verwacht `https://vb74.nl/eendracht/test/kaarten?event=<id>`, zonder serverpad, en controleer dat alleen het gekozen evenement wordt getoond. Test daarnaast `/bestellen`, `/kaarten` en `/acties`.
