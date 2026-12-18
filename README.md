# Eendracht Digitaal

Eendracht Digitaal is een maatwerk PHP-applicatie voor Muziekvereniging Eendracht Afferden. De repository bevat ook de gedeelde basis voor een tweede organisatiedomein (Muziekschool OPMAAT).

## Omgevingen en releases
- **TEST:** `http://test.vb74.nl`; integratieomgeving, gekoppeld aan de Git-branch `develop`.
- **PRODUCTIE:** `http://productie.vb74.nl`; afzonderlijke omgeving en database. Productie wordt apart en handmatig vrijgegeven.
- Feature-branches worden via pull requests naar `develop` gebracht. Een merge naar `develop` is de route voor de TEST-release.
- Productie wordt nooit bijgewerkt zonder expliciete vrijgave.

## Techniek in het kort
- PHP 8.2, server-rendered PHP-pagina's.
- MySQL/MariaDB via PDO en prepared statements.
- Apache/.htaccess voor routes, toegangsbeperking en beveiliging van interne mappen.
- GitHub voor broncode, branches, pull requests en Actions.
- GitHub Actions voor PHP-lint en TEST-deployment; FTP(S)-deploy-instellingen staan als GitHub Secrets.
- Geen WordPress: dit is een eigen PHP-applicatie.

## Documentatie
- [Technisch overzicht en beheerafspraken](docs/technisch-overzicht.md)
- [Hosting-, configuratie- en databasebasis](docs/eendracht-digitaal-foundation.md)
- [Design system en verplichte UI-guardrails](docs/design-system.md)\n- [Website-wiki en functioneel beheer](docs/website-wiki.md)\n- [TEST-installatie en database-migraties](docs/eendracht-digitaal-test-installatie.md)
- [IT Continuïteit en Disaster Recovery](docs/it-continuity-disaster-recovery.md)

## Werkwijze
Werk altijd in een feature-branch. Volg voor alle UI-wijzigingen verplicht de repository-instructies in [AGENTS.md](AGENTS.md) en de [design system-guardrails](docs/design-system.md). De startpagina is de visuele referentie; gedeelde navigatie, typografie, kleuren, contentbreedte, buitenmarges, spacing en responsive gedrag moeten sitebreed consistent blijven. Een afwijking vereist een expliciete opdracht of aantoonbare functionele reden en moet worden gedocumenteerd.

Werk bij iedere wijziging ook de technische documentatie en de beheerpagina bij als architectuur, tools, database, branches, deployments of functionaliteit veranderen. Test wijzigingen eerst op TEST. Gebruik nooit productiegegevens in ontwikkel- of testomgevingen.

## Veiligheid
Zet geen wachtwoorden, SMTP-geheimen, API-sleutels of persoonsgegevens in Git. Databaseconfiguratie staat in afgeschermde configuratiebestanden op de server. Gebruik afzonderlijke TEST- en PRODUCTIE-databases en -gebruikers.
