# Eendracht Digitaal

Eendracht Digitaal is een maatwerk PHP-applicatie voor Muziekvereniging Eendracht Afferden. De repository bevat ook gedeelde basisfunctionaliteit voor Muziekschool OPMAAT.

## Omgevingen en releases
- **TEST:** test.vb74.nl; integratieomgeving gekoppeld aan branch develop.
- **PRODUCTIE:** productie.vb74.nl; afzonderlijke omgeving en database, handmatig vrijgegeven.
- Feature- en fixbranches worden via pull requests naar develop gebracht. Een merge naar develop start de TEST-workflow. Productie wordt nooit automatisch bijgewerkt.

## Documentatie
- [Gebruikershandleiding en beheerwiki](docs/website-wiki.md) – begin bij het gebruik van de webbeheeromgeving; technisch deel staat apart achterin.
- [Technisch overzicht](docs/technisch-overzicht.md) – architectuur, hosting, database, migraties, integraties en releases.
- [Hosting- en configuratiebasis](docs/eendracht-digitaal-foundation.md)
- [TEST-installatie en migratie-instructies](docs/eendracht-digitaal-test-installatie.md)
- [Facebook-nieuwsintegratie](docs/facebook-news.md)
- [Design system en UI-guardrails](docs/design-system.md)
- [IT Continuïteit en Disaster Recovery](docs/it-continuity-disaster-recovery.md)
- [Operations](docs/operations.md)

## Techniek in het kort
- Server-rendered PHP-applicatie; geen WordPress.
- PDO voor MySQL/MariaDB.
- Apache/.htaccess voor routing en afscherming.
- GitHub Actions voor checks en TEST-deployment via FTPS.
- SQL-migraties worden afzonderlijk en handmatig uitgevoerd; deployment voert ze niet automatisch uit.

## Werkwijze
Werk in een feature- of fixbranch en open een pull request naar develop. Volg AGENTS.md en de design system-guardrails. Werk bij functionele wijzigingen zowel de gebruikerswiki, het technisch overzicht als de ingebouwde beheerwiki bij. Controleer na merge de GitHub Actions-run en de TEST-omgeving. Productie vereist een afzonderlijke, expliciete vrijgave.

## Veiligheid
Zet geen wachtwoorden, SMTP-geheimen, API-sleutels of persoonsgegevens in Git. Gebruik afzonderlijke TEST- en PRODUCTIE-databases en -gebruikers. Gebruik geen echte persoonsgegevens in ontwikkel- of testdata.