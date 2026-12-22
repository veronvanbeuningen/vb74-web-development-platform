# Webreus hosting setup

Dit document beschrijft uitsluitend de hosting- en deploymentinstellingen die bij de huidige GitHub Actions-workflows horen. De actuele workflowbestanden zijn leidend wanneer een instelling wijzigt.

## Omgevingen en documentroots

| Omgeving | Host | Remote map (te verifiëren in hostingaccount) | Workflow |
|---|---|---|---|
| TEST | `test.vb74.nl` | `test` relatief aan FTPS-startmap | `Test and deploy TEST` |
| PRODUCTIE | `productie.vb74.nl` | `productie` relatief aan FTPS-startmap | `Deploy production` |

De FTPS-host is volgens de huidige hostinginrichting `ftp.vb74.nl`. Gebruik expliciete FTPS op poort 21. Controleer bij wijzigingen aan hosting of de remote map nog overeenkomt met de bedoelde documentroot. Zet geen absolute serverpaden of accountgegevens in publieke documentatie.

## GitHub Environments en secrets

Maak de GitHub Environment `test` met de volgende secrets:
- `TEST_FTPS_HOST`
- `TEST_FTPS_USERNAME`
- `TEST_FTPS_PASSWORD`
- `TEST_FTPS_REMOTE_DIR` (momenteel `test`)

Maak de GitHub Environment `production` en schakel **Required reviewers** in. Configureer:
- `PROD_FTPS_HOST`
- `PROD_FTPS_USERNAME`
- `PROD_FTPS_PASSWORD`
- `PROD_FTPS_REMOTE_DIR` (momenteel `productie`)

De workflow gebruikt geen SFTP-transport. Maak geen SFTP-secrets aan voor deze workflow tenzij de workflowcode expliciet wordt aangepast.

## TEST-deployment

Workflowbestand: `.github/workflows/test-and-deploy-test.yml`.

Bij een push naar `develop`:
1. GitHub Actions haalt de repository op.
2. PHP 8.6 en Node.js 22 worden ingesteld.
3. `scripts/test.sh` voert de geconfigureerde checks uit.
4. `scripts/package.sh` maakt een release-map en die wordt als artifact bewaard.
5. Het artifact wordt via expliciete FTPS geüpload naar de TEST-remote map.
6. De workflow voert een HTTP-smoketest uit op de TEST-homepage.

De workflow gebruikt `dangerous-clean-slate: false`; de volledige remote map wordt dus niet leeggemaakt. Een verouderd `index.html` wordt afzonderlijk verwijderd zodat de PHP-frontcontroller kan worden gebruikt. De workflow maakt beschermde configbestanden alleen aan wanneer ze ontbreken; bestaande configuratie wordt niet overschreven. Controleer eventuele placeholderconfiguratie vóór de eerste functionele test.

## Productiedeployment

Workflowbestand: `.github/workflows/deploy-production.yml`.

Productie wordt handmatig gestart met:
- het ID van een geslaagde TEST-workflowrun;
- de exacte commit-SHA van die TEST-release.

De workflow downloadt het artifact van die run en commit en publiceert dit via expliciete FTPS. De GitHub Environment `production` vereist een bevoegde reviewer. De optionele productiesmoketest gebruikt de repository/environment variable `PROD_BASE_URL` wanneer deze is ingesteld.

Een productiedeployment mag nooit worden gestart op basis van een branchnaam alleen. Gebruik uitsluitend het exacte artifact dat op TEST is geaccepteerd.

## Configuratie en database

De applicatieconfiguratie staat in `site/config/test.php` en `site/config/productie.php` op de server. Deze bestanden bevatten databaseverbindingen en mogen niet in Git staan. De deploymentworkflow bewaart bestaande configuratiebestanden.

SQL-migraties, databaseback-ups en back-ups van uploads/storage worden niet door deze workflows uitgevoerd. Zie [TEST-installatie](eendracht-digitaal-test-installatie.md), [Technisch overzicht](technisch-overzicht.md) en [Disaster Recovery](it-continuity-disaster-recovery.md).

## Credential hygiene

- Bewaar FTPS-credentials uitsluitend in de juiste GitHub Environment Secrets.
- Gebruik unieke credentials en roteer deze direct wanneer ze mogelijk zijn gedeeld of gelekt.
- Zet geen wachtwoorden, tokens, remote accountnamen of andere geheimen in YAML, issues, documentatie of chat.
- Houd TEST- en PRODUCTIE-credentials strikt gescheiden.

