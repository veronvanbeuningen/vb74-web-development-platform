# Technisch overzicht – Eendracht Digitaal

**Documentstatus:** bijgewerkt 18 december 2026  
**Broncode:** `veronvanbeuningen/vb74-web-development-platform`

## Architectuur
Eendracht Digitaal is een server-rendered maatwerkapplicatie. Het is geen WordPress-installatie. PHP-pagina's verwerken verzoeken, PDO verzorgt de verbinding met MySQL/MariaDB en Apache rewrite-regels sturen publieke URL's naar de juiste PHP-bestanden.

## Exacte technische inventaris (gekozen oplossingen en versies)
Onderstaande tabel maakt onderscheid tussen de gekozen component en de versie die daadwerkelijk uit broncode of workflowconfiguratie is bevestigd. Een versie die niet in de repository staat, wordt bewust als **nog te verifiëren op de hosting** vermeld.

| Laag | Exact gekozen oplossing/product | Versie / configuratie aantoonbaar in repository | Opmerking |
|---|---|---|---|
| Applicatie | Eigen maatwerkapplicatie in PHP; geen WordPress | PHP **8.6** ingesteld bij WebReus; CI wordt eveneens op PHP 8.6 gezet | Hosting-runtimeversie moet op TEST en PRODUCTIE worden gecontroleerd. |
| Database | MySQL-compatibele relationele database, InnoDB, utf8mb4 | MySQL/MariaDB-versie niet vastgelegd in code | Exacte serverdistributie en versie op hosting nog verifiëren. |
| Database-API | PHP PDO met MySQL-driver (pdo_mysql) | Native PHP-extensie; versie volgt PHP-runtime | PDO-emulated prepares uitgeschakeld; foutmodus exception. |
| Webserver/routing | Apache met .htaccess en rewrite-regels | Apache-versie niet vastgelegd | Exacte webserver en modules op hosting nog verifiëren. |
| CI | GitHub Actions | actions/checkout@v4; shivammathur/setup-php@v2; PHP 8.6 | Workflow voert php -l uit over PHP-bestanden. |
| TEST-publicatie | GitHub Actions + FTPS | Exacte workflowbestandsnaam en FTPS-clientversie moeten nog worden bevestigd in de repository-inventaris | FTPS-gegevens uitsluitend via GitHub Secrets. |
| Broncodebeheer | GitHub repository veronvanbeuningen/vb74-web-development-platform | Git; branches main, develop, feature/*, fix/* | PR's zijn de route naar develop. |
| Mailtransport | Eigen PHP SMTP-helper (site/app/mailer.php) | SMTP via PHP stream sockets; TLS via STARTTLS of implicit SSL; AES-256-GCM voor opslag SMTP-wachtwoord | SMTP-server/leverancier wordt door beheerder ingesteld. |
| Bestandsopslag | Lokale serveropslag in site/storage/music | PDF-bestanden; afgeschermd via serverconfiguratie/.htaccess | Geen externe object-storageoplossing vastgelegd. |
| Front-end | Server-rendered PHP en HTML/CSS | Geen vastgelegde React/Vue/Angular- of buildtoolversie | Browsercode wordt vanuit de PHP-site geleverd. |

### Versies die nog op de hosting moeten worden vastgesteld
WebReus is door de gebruiker bevestigd als hostingpartij met PHP 8.6 ingesteld. De PHP-versie op de afzonderlijke TEST- en PRODUCTIE-hosts moet nog in het hostingpaneel worden gecontroleerd. Registreer bij de hostingcontrole minimaal:
- Controleer dat TEST en PRODUCTIE bij WebReus daadwerkelijk PHP 8.6 gebruiken, inclusief extensies pdo_mysql, openssl en fileinfo.
- MySQL- of MariaDB-productnaam en volledige serverversie.
- Apache-versie en ingeschakelde modules/rewrite-ondersteuning.
- Hostingprovider/pakket en beschikbare FTPS-implementatie.
- SMTP-provider, hostnaam, poort en beveiligingsmodus (geen wachtwoorden documenteren).

Vul deze waarden pas in nadat ze rechtstreeks in het hostingpaneel, via een beveiligde servercontrole of bij de hostingprovider zijn bevestigd. Plaats geen publieke phpinfo()-pagina en sla geen geheimen op in Git.

## Branch- en releasemodel
- `main`: baseline/historische branch.
- `develop`: integratiebranch; merge naar deze branch is de TEST-release-trigger.
- `feature/*`: nieuwe functionaliteit.
- `fix/*`: herstelwerk.
- Pull requests zijn de standaardroute naar `develop`.
- PRODUCTIE is een afzonderlijke handmatige release en vereist expliciete toestemming. Nooit rechtstreeks vanuit een feature-branch of automatisch vanuit TEST publiceren.

**Branchstatus:** `develop` is de integratiebranch voor TEST en `main` is productie-/baselinebranch. Featurebranches worden via pull requests samengevoegd. Vermeld geen tijdelijke featurebranch als actief zonder de actuele GitHub-status te controleren.

## Omgevingen en configuratie
- TEST: `test.vb74.nl`, aparte database en serverconfiguratie.
- PRODUCTIE: `productie.vb74.nl`, aparte database en serverconfiguratie.
- `site/app/bootstrap.php` selecteert `site/config/test.php` of `site/config/productie.php` op basis van de hostnaam; environment variables gaan voor.
- De root-`.htaccess` blokkeert HTTP-toegang tot `config`, `app`, `database`, `storage` en andere interne mappen.
- FTP(S)-gegevens en databasegeheimen horen uitsluitend in serverconfiguratie en GitHub Secrets.

## Databaseversies
Migraties in volgorde:
1. 001 – kernschema en organisatie-/account-/ledenstructuur.
2. 002 – bladmuziekbestanden, verkoop, producten, evenementen en orders.
3. 003 – ledeninstrument, actie/event-type en productkoppelingen.
4. 004 – accountuitnodigingen.
5. 005 – mailinstellingen en wachtwoordreset.
6. 006 – type bij muziekstukken.\n7. 007 – Facebook-nieuwsintegratie en synchronisatiestatus.\n8. 008 – agenda-items, bijlagen en onderdelen/rollen.\n9. 009 – CMS-pagina's en menu-items.\n10. 010 – mediabibliotheek.\n11. 011 – verenigingsmenu en bestuursinformatie.\n12. 012 – samengevoegde fanfare-/slagwerkgroeppagina's, dirigentenprofielen op de ensemblepagina's en submenu Repetities. Migratie 012 hoort bij PR #47; nog niet als uitgevoerd op TEST beschouwen.

Voer migraties eerst uit op TEST. PRODUCTIE alleen na expliciete releasegoedkeuring.

## Functionele modules
- Publieke website met CMS-pagina's voor verenigingsinformatie en aparte OPMAAT-route.\n- Fanfare- en slagwerkgroeppagina's bevatten de groepsinformatie, repetitiegegevens en het profiel van de bijbehorende dirigent. Het submenu Repetities springt naar de repetitiesectie op dezelfde pagina. De dirigentenprofielen blijven als CMS-records bestaan.
- Ledenadministratie met geboortedatum, instrument, lidtype, status en CSV-import/export.
- Account- en rolbeheer, uitnodigingen en activering.
- Bladmuziekcatalogus met componist, arrangeur, uitgever, orkest/sectie, notities en PDF-bestanden. Type wordt toegevoegd via PR #26.
- Productbeheer en evenementen/acties; bij acties kunnen meerdere producten worden gekoppeld.
- Publiek bestelformulier per evenement/actie met meerdere producten en een totaalbedrag.
- Bestellingen, handmatige betalingsregistratie en status.
- SMTP-configuratie, uitnodigingsmails, orderbevestigingen/notificaties en wachtwoordherstel.

## Routes
| Route | Functie |
|---|---|
| `/` | Publieke Eendracht-website |
| `/opmaat` | OPMAAT-publieke route |
| `/beheer` | Beheeromgeving |
| `/beheer?module=leden` | Leden en rollen |
| `/beheer?module=bladmuziek` | Bladmuziekarchief |
| `/beheer?module=verkoop` | Producten, evenementen en verkoop |\n| `/beheer?module=pagina` | CMS-pagina's, media en menu-indeling |\n| `/beheer?module=agenda` | Agenda en activiteiten |\n| `/beheer?module=nieuws` | Facebook-nieuws beheren |
| `/beheer/mailinstellingen` | SMTP-instellingen |
| `/bestellen` | Publiek bestellen |
| `/account-activeren` | Account activeren |
| `/wachtwoord-vergeten`, `/wachtwoord-resetten` | Wachtwoordherstel |

## Beveiliging
- Sessies met HttpOnly/SameSite-cookie-instellingen en CSRF-controle.
- Rolchecks voor beheeracties.
- Password hashing met PHP password API.
- Eenmalige uitnodigings- en reset-tokenhashes met vervaltijden.
- SMTP-secret versleuteld in database; huidige sleutelafleiding gebruikt `DB_PASSWORD`. Bij rotatie van dit geheim moet SMTP-wachtwoord opnieuw worden ingevoerd.
- PDF-upload valideert MIME-type en bewaart bestanden onder serveropslag.

## Open aandachtspunten / operationele controles
- Controleer SMTP-instellingen en testmail op TEST; daadwerkelijke mailbezorging is afhankelijk van de SMTP-provider.
- Controleer welke migraties 001 t/m 012 op TEST zijn toegepast. Migraties 009 t/m 012 zijn nodig voor de CMS-pagina's, media, verenigingsmenu en repetitie-indeling; ze worden handmatig uitgevoerd.
- Controleer de exacte GitHub Actions workflowrun en FTPS-doelmap bij iedere TEST-release.
- Test functioneel: lid opslaan, CSV import/export, rollen, PDF upload/download, product/actie/concert bestellen, betaling registreren en wachtwoordreset.
- De actuele lijst met branches en de status van deployments moet bij iedere release worden gecontroleerd; deze pagina is een beheersamenvatting, geen live GitHub-statusfeed.

## Documentatiebeheer
Werk dit document, README en de pagina **Techniek & documentatie** bij wanneer tools, architectuur, database, routes, rollen, functionaliteit of releaseproces veranderen. Vermeld in iedere feature-PR welke documentatie is bijgewerkt en welke tests daadwerkelijk zijn uitgevoerd.


## Facebook-nieuws
- Publieke route: `/nieuws`; de homepage toont de drie meest recente berichten.
- Integratie via Meta Graph API met server-side `FACEBOOK_PAGE_ID` en `FACEBOOK_PAGE_ACCESS_TOKEN` in de beschermde omgevingsconfiguratie.
- Opslag en synchronisatiestatus via migratie 007 (`facebook_news_posts`, `facebook_news_sync_state`).
- Synchronisatie via `site/cron/facebook-news-sync.php` (CLI), bedoeld voor een uurlijkse hosting-cronjob.
- Beheer via `/beheer?module=nieuws`: handmatig synchroniseren en berichten verbergen/tonen.
- Zie `docs/facebook-news.md` voor installatie en operationele inrichting.
