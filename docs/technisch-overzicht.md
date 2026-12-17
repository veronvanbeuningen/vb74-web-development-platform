# Technisch overzicht – Eendracht Digitaal

**Documentstatus:** bijgewerkt 17 december 2026  
**Broncode:** `veronvanbeuningen/vb74-web-development-platform`

## Architectuur
Eendracht Digitaal is een server-rendered maatwerkapplicatie. Het is geen WordPress-installatie. PHP-pagina's verwerken verzoeken, PDO verzorgt de verbinding met MySQL/MariaDB en Apache rewrite-regels sturen publieke URL's naar de juiste PHP-bestanden.

## Tools en platform
| Onderdeel | Technologie / tool | Rol |
|---|---|---|
| Backend | PHP 8.2 | Applicatielogica en server-rendered pagina's |
| Database | MySQL/MariaDB | Relationele gegevensopslag |
| Databasekoppeling | PDO | Prepared statements en databaseverbinding |
| Webserver | Apache + .htaccess | URL-rewrites, blokkeren van interne mappen en bescherming van uploads |
| Broncode | GitHub | Repository, commits, branches en pull requests |
| CI | GitHub Actions | PHP-lint op PHP-wijzigingen in PR's naar develop |
| TEST-deployment | GitHub Actions + FTPS | Publiceren van `site/` naar de TEST-webmap |
| Mail | Eigen SMTP-helper in PHP | SMTP-verzending vanuit beheermodules |
| Documentopslag | Serveropslag | PDF-bestanden in beschermde muziekarchiefopslag |

## Branch- en releasemodel
- `main`: baseline/historische branch.
- `develop`: integratiebranch; merge naar deze branch is de TEST-release-trigger.
- `feature/*`: nieuwe functionaliteit.
- `fix/*`: herstelwerk.
- Pull requests zijn de standaardroute naar `develop`.
- PRODUCTIE is een afzonderlijke handmatige release en vereist expliciete toestemming. Nooit rechtstreeks vanuit een feature-branch of automatisch vanuit TEST publiceren.

**Bekende branches op peildatum:** `develop`, `main`, `feature/music-archive-type` (openstaande PR #26). Andere feature-, fix- en diagnosebranches zijn aanwezig in GitHub; behandel deze niet automatisch als actief of als onderdeel van de release.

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
6. 006 – type bij muziekstukken; hoort bij PR #26 en is nog niet als uitgerolde wijziging beschouwd.

Voer migraties eerst uit op TEST. PRODUCTIE alleen na expliciete releasegoedkeuring.

## Functionele modules
- Publieke website met verenigingsinformatie en aparte OPMAAT-route.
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
| `/beheer?module=verkoop` | Producten, evenementen en verkoop |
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
- Controleer dat migraties 001 t/m 005 op TEST zijn toegepast; 006 pas na merge van PR #26.
- Controleer de exacte GitHub Actions workflowrun en FTPS-doelmap bij iedere TEST-release.
- Test functioneel: lid opslaan, CSV import/export, rollen, PDF upload/download, product/actie/concert bestellen, betaling registreren en wachtwoordreset.
- De actuele lijst met branches en de status van deployments moet bij iedere release worden gecontroleerd; deze pagina is een beheersamenvatting, geen live GitHub-statusfeed.

## Documentatiebeheer
Werk dit document, README en de pagina **Techniek & documentatie** bij wanneer tools, architectuur, database, routes, rollen, functionaliteit of releaseproces veranderen. Vermeld in iedere feature-PR welke documentatie is bijgewerkt en welke tests daadwerkelijk zijn uitgevoerd.
