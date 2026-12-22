# IT-continuïteit en Disaster Recovery

**Doel:** Eendracht Digitaal herstellen na uitval of verlies van hosting, database of bestanden. Dit document maakt onderscheid tussen wat in de repository is ingericht en wat nog door hosting/beheer moet worden georganiseerd.

## 1. Scope en herstelonderdelen

Voor volledig herstel zijn minimaal nodig:
1. Applicatiecode en SQL-migraties uit GitHub.
2. Een consistente MySQL/MariaDB-databaseback-up of een lege database voor schemaopbouw.
3. Omgevingsconfiguratie en geheimen buiten Git.
4. Gebruikersbestanden, mediabestanden en partituren buiten Git.
5. Hostinginstellingen, domeinen, DNS, SSL en cronjobs.
6. Externe diensten zoals SMTP, Meta/Facebook en Cloudflare Turnstile.

GitHub is geen volledige back-up van databasegegevens, uploads, serverconfiguratie of geheimen. TEST en PRODUCTIE hebben eigen configuraties en databases; herstel mag deze omgevingen nooit door elkaar halen.

## 2. Huidige situatie

| Onderdeel | Bekend | Nog te borgen |
|---|---|---|
| Applicatiecode | GitHub; `develop` is bron voor TEST. | Toegang door meerdere bevoegde beheerders. |
| Productiecode | Aparte handmatige workflow met protected environment. | Vastleggen van geaccepteerde release/commit. |
| Database | MySQL/MariaDB; migraties 001–020 in Git. | Back-upfrequentie, retentie, externe opslag en restoretest. |
| Configuratie | `site/config/` staat buiten Git op de server. | Versleutelde kopie buiten de hostingomgeving. |
| Bestanden | Onder meer `site/assets/uploads/` en `site/storage/`. | Periodieke externe bestandsback-up. |
| Deployment | GitHub Actions via expliciete FTPS. | Secrets en remote documentroots actueel houden. |
| Integraties | SMTP, Facebook Graph API, Turnstile en cron. | Herstel van toegang en periodieke validatie. |

De TEST-workflow voert geen SQL-migraties uit en maakt geen database- of bestandenback-up. Er is geen migratierunner of restore-runner aangetoond in de repository. De aanwezigheid van een migratiebestand bewijst niet dat deze op een server is uitgevoerd.

## 3. Back-upstrategie

De exacte frequentie, retentie, opslaglocatie, verantwoordelijke, RTO en RPO moeten met bestuur en hostingpartij worden vastgesteld. Minimale uitgangspunten:

- **Database:** periodieke volledige export, inclusief schema en gegevens; bewaar meerdere herstelpunten buiten de hostingaccount.
- **Uploads en documenten:** back-up van `site/assets/uploads/` en `site/storage/`, inclusief muziekbestanden, met behoud van paden en bestandsnamen.
- **Configuratie:** versleutelde back-up van omgevingsinstellingen en integratiegeheimen buiten Git.
- **Hosting:** documenteer domein/DNS, documentroots, PHP-versie/extensies, FTPS-toegang en cronconfiguratie.
- **Controle:** test periodiek of back-ups leesbaar zijn en voer een proefherstel uit in een geïsoleerde omgeving.

Een succesvolle back-uptaak alleen bewijst niet dat een herstel bruikbaar is.

### 3.1 Handmatige noodback-up (eerste veiligstelling)

Voer deze stappen uit zodra een extra handmatige kopie nodig is. Maak de back-up van TEST en PRODUCTIE afzonderlijk en geef bestanden en mappen duidelijk de omgevingsnaam en datum. Sla de kopieën buiten de Webreus-hosting op, bij voorkeur op twee locaties. Een kopie op dezelfde hostingaccount beschermt niet tegen verlies van die account.

**A. Database-export (hoogste prioriteit)**
1. Open phpMyAdmin of het databasebeheer van de hosting.
2. Selecteer de TEST-database en exporteer de volledige database als SQL (inclusief structuur en gegevens). Gebruik bij voorkeur de snelle export met SQL-formaat; comprimeren naar `.sql.gz` mag.
3. Herhaal dit afzonderlijk voor de PRODUCTIE-database. Controleer de databasenaam voordat je exporteert; verwissel TEST en PRODUCTIE nooit.
4. Bewaar beide exports lokaal en op een tweede, beveiligde locatie. Controleer of de bestanden een plausibele bestandsgrootte hebben en zonder foutmelding kunnen worden geopend/uitgepakt. Een exportbestand is pas bewezen bruikbaar na een proefherstel in een geïsoleerde database.

**B. Uploads en beschermde bestanden**
1. Maak via FTPS een volledige kopie van `site/assets/uploads/` en `site/storage/` wanneer deze mappen aanwezig zijn.
2. Behoud de volledige mappenstructuur, bestandsnamen en submappen. Sla TEST en PRODUCTIE apart op.
3. Controleer na downloaden of de lokale kopie bestanden bevat en vergelijk waar mogelijk aantallen en totale omvang met de server.

**C. Configuratie en toegang**
1. Stel `site/config/test.php` en `site/config/productie.php` veilig. Deze bestanden bevatten gevoelige instellingen; bewaar ze uitsluitend versleuteld en met beperkte toegang.
2. Leg daarnaast vast waar de hosting, domein/DNS, GitHub-repository en Meta-app worden beheerd, wie toegang heeft en hoe hersteltoegang wordt verkregen.
3. Leg cronjob-opdrachten en -schema's vast. Bewaar SMTP-, Facebook-, Turnstile-, database- en FTPS-geheimen niet in een onbeveiligd document of gewone e-mail. Als herstelkopieën van geheimen nodig zijn, bewaar die in een goedgekeurde wachtwoordkluis of versleutelde back-up.

**D. Controle en bewaarbeleid**
- Gebruik herkenbare namen, bijvoorbeeld `TEST_database_YYYY-MM-DD.sql.gz`, `PRODUCTIE_database_YYYY-MM-DD.sql.gz` en overeenkomstige mappen voor uploads, storage en configuratie.
- Bewaar minimaal één kopie buiten de hostingaccount en bij voorkeur een tweede kopie op een andere locatie of een externe schijf.
- Beperk toegang tot database-exporten en uploads: deze kunnen persoonsgegevens en vertrouwelijke verenigingsinformatie bevatten.
- Noteer datum, omgeving, inhoud, locatie en verantwoordelijke. Controleer periodiek leesbaarheid en voer een hersteltest uit.

Deze handmatige stappen zijn een noodmaatregel en geen vervanging voor geautomatiseerde back-ups, retentie en periodieke restoretests. De huidige deploymentworkflow maakt zelf geen database- of bestandenback-up.

## 4. Volledig herstel

### Fase A – Besluit en herstelpunt
1. Bepaal of sprake is van een tijdelijke storing of definitief verlies.
2. Wijs een herstelcoördinator aan.
3. Selecteer database- en bestandenherstelpunten en noteer datum/tijd.
4. Herstel eerst TEST of een geïsoleerde herstelomgeving.
5. Herstel PRODUCTIE alleen na expliciete vrijgave.

### Fase B – Hosting
1. Richt afzonderlijke TEST- en PRODUCTIE-documentroots in.
2. Configureer een ondersteunde PHP-runtime en controleer minimaal PDO MySQL, cURL, fileinfo, OpenSSL en GD/WebP waar de modules dit vereisen.
3. Richt Apache rewrite en `.htaccess` in.
4. Configureer SSL/HTTPS en domeinen.
5. Maak aparte databases en databasegebruikers met minimale rechten en `utf8mb4`.
6. Herstel FTPS en GitHub Environment Secrets met nieuwe unieke credentials.

### Fase C – Applicatiecode
1. Kies de exacte geaccepteerde commit/release.
2. Gebruik voor TEST `develop`; gebruik voor PRODUCTIE uitsluitend de expliciet vrijgegeven artifactversie.
3. Deploy via de bestaande GitHub Actions-workflow.
4. Controleer dat `site/config/test.php` of `site/config/productie.php` aanwezig blijft en niet wordt overschreven.
5. Controleer bestandsrechten en HTTP-afscherming van interne/configuratiemappen.

### Fase D – Database

**Met een bruikbare back-up:** herstel de volledige database en controleer tabellen, kernrecords en relaties. Voer alleen migraties uit die aantoonbaar ontbreken en die bij de gekozen codeversie horen. Voer nooit blind alle historische migraties opnieuw uit.

**Zonder databaseback-up:** bouw alleen in een lege database het schema op met de SQL-migraties in oplopende volgorde:
`001` t/m `020`, zoals opgesomd in [TEST-installatie en schemaopbouw](eendracht-digitaal-test-installatie.md). Controleer elk bestand en stop bij de eerste fout. Migratie 021 bestaat momenteel niet; dit is het eerstvolgende vrije nummer als later een databaseschem wijziging nodig is.

Een lege schemaopbouw herstelt geen oorspronkelijke leden, accounts, agenda-items, CMS-inhoud, sponsoren, bestellingen, betalingen of overige dynamische gegevens. Zonder databaseback-up moeten deze gegevens opnieuw uit een betrouwbare bron worden teruggezet of ingevoerd. SQL-migraties zijn geen back-up.

Maak na schemaopbouw een eerste beheeraccount aan volgens de installatie-instructies. Verwijder tijdelijke installatiescripts van de server.

### Fase E – Bestanden en configuratie
1. Herstel `site/assets/uploads/` en `site/storage/` vanuit de bestandenback-up.
2. Herstel de juiste omgevingsconfiguratie met de juiste databasegegevens.
3. Herstel SMTP-, Facebook-, cron- en Turnstile-instellingen veilig.
4. Gebruik nooit TEST-geheimen in PRODUCTIE.
5. Controleer bestandsrechten, opslagpaden en HTTP-afscherming.

### Fase F – Validatie
- Homepage, navigatie, publieke pagina's en afbeeldingen laden.
- Beheerlogin, rollen en rechten werken.
- Leden, agenda, muziekbestanden, CMS, media en sponsoren zijn aanwezig.
- Uploaden, mediaverwijzingen en veilige downloads werken.
- Bestelmodule en handmatige betalingsregistratie werken.
- SMTP, Facebook-sync en Turnstile zijn gevalideerd.
- Cronjobs zijn opnieuw ingesteld en aantoonbaar uitgevoerd.
- PHP-/webserverlogs bevatten geen kritieke fouten.
- HTTPS, DNS en redirects werken.
- Nieuwe database- en bestandenback-ups zijn gemaakt.

Leg gebruikte herstelpunten, commit, migraties, tests, RTO/RPO en vrijgave vast.

## 5. Gedeeltelijk herstel en rollback

- **Database beschadigd:** bewaar eerst een kopie voor analyse en herstel vanaf een consistent herstelpunt. Controleer daarna verwijzingen naar bestanden die na dat herstelpunt zijn toegevoegd.
- **Bestanden verloren:** herstel uploads en storage; controleer of databasepaden naar bestaande bestanden verwijzen.
- **Alleen code-release fout:** rol terug naar de laatst geaccepteerde code-release. Een code-rollback draait databaseschemawijzigingen niet automatisch terug; controleer compatibiliteit met de actuele database.
- **TEST-herstel:** gebruik uitsluitend TEST-configuratie, TEST-database en TEST-bestanden.

## 6. Nog te realiseren continuïteitsmaatregelen

1. Geautomatiseerde, versleutelde databaseback-ups buiten Webreus.
2. Bestandenback-ups voor uploads, partituren en overige storage.
3. Periodieke restoretest in een geïsoleerde omgeving.
4. RTO/RPO en herstelverantwoordelijkheden vaststellen.
5. Versleutelde externe kopie van configuratie en toegang tot domein, hosting en GitHub.
6. Eventueel een gecontroleerde migratierunner met status/dry-run, pas na expliciet ontwerp en testen; nooit automatisch op PRODUCTIE starten.

## 7. Registratie hersteltest

| Gegeven | Vastleggen |
|---|---|
| Datum en verantwoordelijke | |
| Getroffen omgeving | TEST / PRODUCTIE |
| Oorzaak en impact | |
| Databaseherstelpunt | |
| Bestandenback-up | |
| Git-commit/release | |
| Uitgevoerde migraties | |
| Starttijd / weer beschikbaar | |
| Werkelijk RTO / RPO | |
| Testresultaat en restpunten | |
| Vrijgegeven door | |

## 8. Gerelateerde documentatie

- [Hosting en configuratie](eendracht-digitaal-foundation.md)
- [TEST-installatie en schemaopbouw](eendracht-digitaal-test-installatie.md)
- [Hosting setup](hosting-setup.md)
- [Operationele releaseprocedure](operations.md)
- [Technisch overzicht](technisch-overzicht.md)
