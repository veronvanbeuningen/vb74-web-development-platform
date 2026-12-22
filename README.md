# Eendracht Digitaal

Eendracht Digitaal is een maatwerk PHP-applicatie voor Muziekvereniging Eendracht Afferden. De repository bevat ook gedeelde basisfunctionaliteit voor Muziekschool OPMAAT. Het is geen WordPress-installatie.

## Omgevingen en releases
- **TEST:** [test.vb74.nl](http://test.vb74.nl), gekoppeld aan branch `develop`.
- **PRODUCTIE:** `productie.vb74.nl`, met een eigen configuratie en database.
- Feature- en fixbranches worden via pull requests naar `develop` gemerged. Een push naar `develop` start de workflow **Test and deploy TEST**.
- Productie wordt uitsluitend via de aparte handmatige workflow **Deploy production** bijgewerkt, met het exacte artifact/commit dat op TEST is geaccepteerd en na goedkeuring van de beschermde GitHub Environment.

## Documentatie – start hier
| Onderwerp | Document |
|---|---|
| Dagelijks beheer en gebruikershandleiding | [Beheerwiki](docs/website-wiki.md) |
| Architectuur, modules, routes, database en releases | [Technisch overzicht](docs/technisch-overzicht.md) |
| Hosting, omgevingsconfiguratie en servervoorwaarden | [Hosting en configuratie](docs/eendracht-digitaal-foundation.md) |
| Eerste installatie en volledige migratievolgorde | [TEST-installatie en schemaopbouw](docs/eendracht-digitaal-test-installatie.md) |
| Hostingaccount en GitHub Environment Secrets | [Hosting setup](docs/hosting-setup.md) |
| Facebook Page-koppeling en synchronisatie | [Facebook-nieuwsintegratie](docs/facebook-news.md) |
| Visuele standaard en UI-guardrails | [Design system](docs/design-system.md) |
| Back-up, herstel en continuïteit | [IT Continuïteit en Disaster Recovery](docs/it-continuity-disaster-recovery.md) |
| Release- en operationele procedure | [Operations](docs/operations.md) |
| Bijdragen en verplichte werkwijze | [AGENTS.md](AGENTS.md) |

De ingebouwde **Website-wiki** is bereikbaar via `/beheer?module=techniek` voor bevoegde beheerders. Deze wiki bevat een verkorte gebruikers- en technische handleiding; de documenten in `docs/` zijn de uitgebreide naslag.

## Techniek in het kort
- Server-rendered PHP; PDO naar MySQL/MariaDB.
- Apache en `.htaccess` voor routing en afscherming.
- Configuratie staat op de server in `site/config/` en wordt niet in Git opgeslagen.
- GitHub Actions voert projectchecks uit, bouwt een immutable release-artifact en publiceert naar TEST via expliciete FTPS.
- SQL-migraties, databaseback-ups en bestandsback-ups zijn afzonderlijke beheeractiviteiten; ze worden niet door de TEST-deployment uitgevoerd.

## Werkwijze
Werk in een feature- of fixbranch, lees `AGENTS.md` en – bij UI-werk – eerst `docs/design-system.md`. Open een pull request naar `develop`, beschrijf de uitgevoerde tests en werk alle relevante documentatie bij: gebruikerswiki, technisch overzicht, ingebouwde beheerwiki en de specialistische documenten die door de wijziging geraakt worden. Controleer na merge de Actions-run én de gewijzigde functionaliteit op TEST.

## Veiligheid
Commit nooit wachtwoorden, databasegegevens, SMTP-geheimen, API-tokens, cron-secrets of persoonsgegevens. Houd TEST en PRODUCTIE gescheiden. Gebruik geen echte persoonsgegevens in ontwikkel- of testdata. Voer geen databasewijzigingen op PRODUCTIE uit zonder expliciete vrijgave en back-up.
