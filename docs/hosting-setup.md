# Webreus hosting setup

Dit document beschrijft uitsluitend de hosting- en deploymentinstellingen die bij de huidige GitHub Actions-workflows horen. De actuele workflowbestanden zijn leidend wanneer een instelling wijzigt.

## Omgevingen en documentroots

| Omgeving | Host | Remote map (te verifiëren in hostingaccount) | Workflow |
|---|---|---|---|
| TEST | `https://vb74.nl/eendracht/test/` | `web/eendracht/test` (bevestigd; FTPS-startmap ligt één niveau boven `web`) | `Test and deploy TEST` |
| PRODUCTIE | `https://vb74.nl/eendracht/productie/` | `web/eendracht/productie` (FTPS-startmap ligt één niveau boven `web`) | `Deploy production` |

De nieuwe padgebaseerde installaties staan als afzonderlijke kopieën onder `web/eendracht/test` en `web/eendracht/productie`. De FTPS-login start één niveau boven `web`, dus de remote directory-waarden zijn exact `web/eendracht/test` en `web/eendracht/productie`. De oude mappen en subdomeinen blijven voorlopig als terugvaloptie bestaan. De applicatie kiest de databaseconfiguratie op basis van het URL-pad en gebruikt per omgeving een eigen sessiecookiepad. De twee omgevingen blijven volledig gescheiden, inclusief database.

De FTPS-host is volgens de huidige hostinginrichting `ftp.vb74.nl`. Gebruik expliciete FTPS op poort 21. Controleer bij wijzigingen aan hosting of de remote map nog overeenkomt met de bedoelde documentroot. Zet geen absolute serverpaden of accountgegevens in publieke documentatie.

## SSL/TLS en HTTPS

De applicatie forceert HTTPS via `site/.htaccess`. Alle HTTP-verzoeken worden met een permanente 301-redirect naar dezelfde host, hetzelfde pad en dezelfde querystring op HTTPS doorgestuurd. Deze regel geldt voor zowel TEST als PRODUCTIE zodra de betreffende hostingvirtualhost een geldig certificaat aanbiedt.

De gemelde Let's Encrypt wildcard-CN `*.vb74.nl` dekt subdomeinen zoals `test.vb74.nl` en `productie.vb74.nl`. Een wildcard dekt het hoofddomein `vb74.nl` niet. Als dat hoofddomein of `www.vb74.nl` wordt gebruikt, controleer dan of deze namen ook als SAN in het certificaat staan.

**Voorwaarden vóór activering op een omgeving:**
1. Het Let's Encrypt-certificaat is uitgegeven, geldig en gekoppeld aan de juiste hosting-domeinconfiguratie.
2. De certificaatdetails bevatten de exacte hostnaam (voor subdomeinen mag `*.vb74.nl` die hostnaam afdekken).
3. HTTPS werkt zonder certificaatwaarschuwing op de betreffende host.
4. Apache `mod_rewrite` en `.htaccess` worden door de hosting ondersteund.

**Controle na deployment:**
- Open `https://vb74.nl/eendracht/test/` en controleer homepage, navigatie, afbeeldingen, formulieren, beheerlogin en wachtwoordherstel.
- Open `http://vb74.nl/eendracht/test/` en controleer dat deze automatisch naar HTTPS doorstuurt.
- Controleer de browserconsole op mixed-contentmeldingen (HTTP-afbeeldingen, scripts, stylesheets of fonts).
- Controleer dat sessies en beheerlogin blijven werken; sessiecookies zijn `HttpOnly`, `SameSite=Lax` en bij HTTPS `Secure`.
- Herhaal dezelfde controle voor PRODUCTIE na een afzonderlijk vrijgegeven productiedeployment.
- Schakel HSTS pas in nadat alle gebruikte domeinen en subdomeinen aantoonbaar permanent via HTTPS werken. HSTS is bewust nog niet ingesteld.

De applicatiecode kan de certificaatuitgifte, DNS, domeinkoppeling of automatische verlenging bij Let's Encrypt niet beheren. Controleer in het hostingpaneel dat automatische verlenging actief is en dat het certificaat ook na verlenging aan de juiste host gekoppeld blijft.

## GitHub Environments en secrets

Maak de GitHub Environment `test` met de volgende secrets:
- `TEST_FTPS_HOST`
- `TEST_FTPS_USERNAME`
- `TEST_FTPS_PASSWORD`
- `TEST_FTPS_REMOTE_DIR` (moet verwijzen naar de map `web/eendracht/test`, relatief aan de FTPS-startmap; verifieer de precieze FTPS-root in het hostingaccount)

Maak de GitHub Environment `production` en schakel **Required reviewers** in. Configureer:
- `PROD_FTPS_HOST`
- `PROD_FTPS_USERNAME`
- `PROD_FTPS_PASSWORD`
- `PROD_FTPS_REMOTE_DIR` (moet verwijzen naar de map `web/eendracht/productie`, relatief aan de FTPS-startmap; verifieer de precieze FTPS-root in het hostingaccount)

De workflow gebruikt geen SFTP-transport. Maak geen SFTP-secrets aan voor deze workflow tenzij de workflowcode expliciet wordt aangepast.

## TEST-deployment

Workflowbestand: `.github/workflows/test-and-deploy-test.yml`.

Bij een push naar `develop`:
1. GitHub Actions haalt de repository op.
2. PHP 8.6 en Node.js 22 worden ingesteld.
3. `scripts/test.sh` voert de geconfigureerde checks uit.
4. `scripts/package.sh` maakt een release-map en die wordt als artifact bewaard.
5. Het artifact wordt via expliciete FTPS geüpload naar de TEST-remote map.
6. De workflow voert een HTTPS-smoketest uit op `https://vb74.nl/eendracht/test/`.

De workflow gebruikt `dangerous-clean-slate: false`; de volledige remote map wordt dus niet leeggemaakt. Een verouderd `index.html` wordt afzonderlijk verwijderd zodat de PHP-frontcontroller kan worden gebruikt. De workflow maakt beschermde configbestanden alleen aan wanneer ze ontbreken; bestaande configuratie wordt niet overschreven. Controleer eventuele placeholderconfiguratie vóór de eerste functionele test.

## Productiedeployment

Workflowbestand: `.github/workflows/deploy-production.yml`.

Productie wordt handmatig gestart met:
- het ID van een geslaagde TEST-workflowrun;
- de exacte commit-SHA van die TEST-release.

De workflow downloadt het artifact van die run en commit en publiceert dit via expliciete FTPS. De GitHub Environment `production` vereist een bevoegde reviewer. De optionele productiesmoketest gebruikt de repository/environment variable `PROD_BASE_URL` wanneer deze is ingesteld. Stel deze in op `https://vb74.nl/eendracht/productie/`.

Een productiedeployment mag nooit worden gestart op basis van een branchnaam alleen. Gebruik uitsluitend het exacte artifact dat op TEST is geaccepteerd.

## Configuratie en database

De applicatieconfiguratie staat in `site/config/test.php` en `site/config/productie.php` op de server. Deze bestanden bevatten databaseverbindingen en mogen niet in Git staan. De deploymentworkflow bewaart bestaande configuratiebestanden.

SQL-migraties, databaseback-ups en back-ups van uploads/storage worden niet door deze workflows uitgevoerd. Zie [TEST-installatie](eendracht-digitaal-test-installatie.md), [Technisch overzicht](technisch-overzicht.md) en [Disaster Recovery](it-continuity-disaster-recovery.md).

## Credential hygiene

- Bewaar FTPS-credentials uitsluitend in de juiste GitHub Environment Secrets.
- Gebruik unieke credentials en roteer deze direct wanneer ze mogelijk zijn gedeeld of gelekt.
- Zet geen wachtwoorden, tokens, remote accountnamen of andere geheimen in YAML, issues, documentatie of chat.
- Houd TEST- en PRODUCTIE-credentials strikt gescheiden.
