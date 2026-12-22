# Eendracht Digitaal – hosting en configuratie

Dit document beschrijft de actuele hosting- en applicatieconfiguratie. De applicatie is maatwerk-PHP en gebruikt geen WordPress-configuratie.

## Omgevingen

| Omgeving | Host | Codebron | Database |
|---|---|---|---|
| TEST | `test.vb74.nl` | `develop`; automatische workflow na push | Afzonderlijke TEST-database |
| PRODUCTIE | `productie.vb74.nl` | Afzonderlijke handmatige release | Afzonderlijke PRODUCTIE-database |

Een merge naar `develop` werkt uitsluitend TEST bij. Productie vereist de workflow **Deploy production**, het run-ID en de exacte commit-SHA van een geaccepteerde TEST-run en goedkeuring via de beschermde GitHub Environment `production`.

## Configuratie

`site/app/bootstrap.php` selecteert de configuratie op basis van de hostnaam:
- `productie.vb74.nl` → `site/config/productie.php`
- overige hostnamen, waaronder TEST → `site/config/test.php`

De configuratiebestanden retourneren een PHP-array met onder meer `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` en optioneel `APP_TIMEZONE`. Omgevingsvariabelen met een niet-lege waarde hebben voorrang op waarden uit het configuratiebestand.

De map `site/config/` hoort uitsluitend op de server. Deze map wordt via de webserverafscherming geblokkeerd voor HTTP-verzoeken. Commit geen configuratiebestanden en documenteer of deel geen geheimen. Controleer bij hostingwijzigingen zowel bestandsrechten als de HTTP-blokkade.

## Database

Gebruik aparte MySQL/MariaDB-databases en gebruikers voor TEST en PRODUCTIE, met minimale rechten en `utf8mb4`. De applicatie gebruikt PDO en de databaseverbinding schakelt exception mode, associative fetches en native prepared statements in.

SQL-bestanden staan in `site/database/migrations/`. Ze worden handmatig en afzonderlijk uitgevoerd; de deploymentworkflow voert geen migraties uit. Raadpleeg [Technisch overzicht – database en migraties](technisch-overzicht.md#7-database-migraties-001020) en [TEST-installatie](eendracht-digitaal-test-installatie.md). Migraties 016 en 017 zijn eerder als geïmporteerd op TEST bevestigd. De overige uitvoerstatus moet rechtstreeks op de database worden gecontroleerd. Nummer 021 is gereserveerd als eerstvolgende vrije migratie wanneer een echte databaseschem wijziging nodig is.

## Hosting en servervoorwaarden

- Webserver: Apache met rewrite- en `.htaccess`-ondersteuning.
- PHP: CI controleert met PHP 8.6; controleer de daadwerkelijk geselecteerde hostingruntime in het Webreus-paneel.
- Database: MySQL/MariaDB met PDO MySQL.
- Media: PHP GD met WebP-ondersteuning en een schrijfbare uploadmap.
- Facebook-sync: PHP cURL.
- Mail: SMTP via de applicatiehelper, met TLS-ondersteuning.
- Partituren: beschermde opslag onder `site/storage/music`.
- TEST-deployment: expliciete FTPS op poort 21.

De CI-PHP-versie bewijst niet automatisch welke PHP-versie op de hosting actief is. Controleer de runtime en extensies per omgeving. Publiceer geen phpinfo-pagina.

## Applicatieonderdelen

De publieke site, OPMAAT-route en beheeromgeving worden vanuit de PHP-applicatie gerenderd. De CMS-module beheert een deel van de pagina's en navigatie; vaste templates, routes en bijzondere interacties zijn in code opgenomen. Zie het technisch overzicht voor routes en functionele modules.

## Beveiliging en privacy

- Houd database-, SMTP-, FTPS-, Facebook- en cron-geheimen buiten Git.
- Gebruik afzonderlijke configuratie, database en gebruikers voor TEST en PRODUCTIE.
- Beperk database- en bestandsrechten tot wat de applicatie nodig heeft.
- Houd uploads en partituren in de daarvoor bedoelde opslag en gebruik de beveiligde applicatieroutes.
- Gebruik geen echte persoonsgegevens in testdata zonder expliciete grondslag en passende beveiliging.
- Na wijziging van de databasewachtwoordconfiguratie kunnen opgeslagen SMTP-gegevens opnieuw moeten worden ingesteld omdat de encryptiesleutel daarvan aan de databaseconfiguratie is gekoppeld.

## Gerelateerde documenten

- [Technisch overzicht](technisch-overzicht.md)
- [Hosting setup en GitHub Secrets](hosting-setup.md)
- [TEST-installatie en migraties](eendracht-digitaal-test-installatie.md)
- [Facebook-nieuwsintegratie](facebook-news.md)
- [Disaster Recovery](it-continuity-disaster-recovery.md)
- [Operationele releaseprocedure](operations.md)
