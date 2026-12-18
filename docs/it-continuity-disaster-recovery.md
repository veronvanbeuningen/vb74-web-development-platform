# IT Continuïteit en Disaster Recovery (DR)

**Doel:** Eendracht Digitaal herstellen na uitval of verlies van de hostingomgeving, database of bestanden. Dit document beschrijft de huidige inrichting, de herstelvolgorde en de nog te realiseren continuïteitsmaatregelen.

## 1. Reikwijdte en uitgangspunten

Eendracht Digitaal bestaat uit meer dan alleen PHP-broncode. Voor een volledig herstel zijn minimaal nodig:

1. Applicatiebestanden uit GitHub.
2. Een lege of terug te zetten MySQL/MariaDB-database.
3. Omgevingsconfiguratie en geheimen (niet in Git).
4. Gebruikersbestanden en media die buiten Git worden opgeslagen.
5. Hostinginstellingen, domeinen, DNS, SSL en eventuele cronjobs.
6. Externe diensten zoals SMTP en eventuele API-toegang.

GitHub bevat de versiebeheerbare broncode en SQL-migraties, maar is **geen volledige back-up** van database-inhoud, uploads, serverconfiguratie of geheimen.

TEST en PRODUCTIE zijn gescheiden omgevingen met een eigen database en configuratie. Een herstel van TEST mag nooit per ongeluk PRODUCTIE overschrijven, en andersom.

## 2. Huidige situatie en belangrijke beperkingen

| Onderdeel | Huidige inrichting | DR-aandachtspunt |
|---|---|---|
| Applicatiecode | GitHub; `develop` is de bron voor TEST. | Opnieuw uitrollen via de bestaande GitHub Actions-workflow. |
| Productiecode | GitHub; productie-release is afzonderlijk en handmatig. | Alleen herstellen na expliciete vrijgave. |
| Database | MySQL/MariaDB; TEST en PRODUCTIE gescheiden. | SQL-migraties bestaan, maar worden niet door de deployment uitgevoerd. |
| Databaseherstel | Geen geautomatiseerde database-back-up of restore-runner aangetoond in de repository. | Back-upfrequentie, retentie en herstelprocedure met Webreus vastleggen. |
| Configuratie | `site/config/test.php` en `site/config/productie.php` staan uitsluitend op de server; worden bij deployment beschermd. | Veilige, actuele kopie van configuratie en geheimen buiten de hosting bewaren. |
| Bestanden | Onder meer `site/storage/music` en `site/assets/uploads/`. | Deze bestanden staan niet gegarandeerd in Git; apart back-uppen. |
| Hosting | Webreus; deployment via GitHub Actions en FTPS. | Nieuwe hostingaccount, document roots, PHP-extensies en FTPS-secrets moeten beschikbaar zijn. |
| Domein en SSL | TEST en PRODUCTIE hebben eigen hostnamen. | DNS, certificaten en redirects opnieuw controleren of configureren. |

**Er is op dit moment geen enkelvoudig database-rebuildscript dat alle migraties automatisch uitvoert.** De databaseopbouw is vastgelegd in afzonderlijke SQL-bestanden. De huidige installatie-instructie gaat uit van handmatige uitvoering via phpMyAdmin, in de juiste volgorde. Een geslaagde code-deployment voert geen databaseherstel of migraties uit.

De repository bevat migraties **001 t/m 014**. De actuele uitvoerstatus per omgeving moet apart worden bijgehouden; de aanwezigheid van een migratiebestand in Git bewijst niet dat die migratie op de server is uitgevoerd.

## 3. Back-upstrategie (te formaliseren)

Een bruikbare DR-procedure vereist back-ups die onafhankelijk van Webreus worden bewaard. Een back-up die uitsluitend op dezelfde hostingaccount staat, is onvoldoende bij volledig verlies van die hostingaccount.

Leg minimaal het volgende vast:

- **Database:** periodieke volledige export (bij voorkeur dagelijks), inclusief schema, gegevens, triggers en eventuele routines. Gebruik een consistente dumpmethode voor MySQL/MariaDB.
- **Uploads en documenten:** back-up van `site/assets/uploads/` en `site/storage/` (waaronder muziekbestanden), met behoud van mappenstructuur en bestandsnamen.
- **Configuratie:** versleutelde back-up van de omgevingsconfiguratie en benodigde secrets. Sla deze nooit op in de Git-repository.
- **Herstelpunten:** bewaar meerdere dagelijkse en periodieke herstelpunten, met een kopie buiten de hostingprovider.
- **GitHub:** Git is de bron voor code en migraties. Zorg dat bevoegde beheerders toegang tot de GitHub-organisatie/repository kunnen herstellen.
- **Controle:** controleer periodiek of back-ups leesbaar zijn en voer een proefherstel uit. Een succesvolle back-uptaak alleen bewijst niet dat herstel werkt.

De exacte frequentie, retentie, opslaglocatie en verantwoordelijke moeten nog met de vereniging en hostingpartij worden vastgesteld. Stel ook expliciet vast hoeveel gegevensverlies maximaal acceptabel is (RPO) en hoe snel de website weer beschikbaar moet zijn (RTO).

## 4. Disaster recovery: volledige hostinguitval

Deze procedure geldt wanneer de hostingomgeving volledig verloren is gegaan en er een nieuwe of opnieuw ingerichte hostingomgeving beschikbaar is.

### Fase A – Besluit en voorbereiding

1. Stel vast of sprake is van een tijdelijke storing of definitief verlies van de hostingomgeving.
2. Wijs een herstelcoördinator aan en leg vast wie toestemming geeft voor herstel van PRODUCTIE.
3. Kies het herstelpunt voor database en bestanden. Noteer datum/tijd en herkomst van de back-ups.
4. Maak een nieuwe Webreus-omgeving of kies een alternatieve hostingprovider die de vereiste PHP- en MySQL/MariaDB-functionaliteit ondersteunt.
5. Herstel eerst TEST of een aparte herstelomgeving. Herstel PRODUCTIE pas na expliciete goedkeuring.

### Fase B – Hostingomgeving opnieuw inrichten

1. Richt de domeinen/document roots voor TEST en PRODUCTIE in.
2. Configureer een ondersteunde PHP-versie die aansluit op de applicatie. Controleer minimaal de benodigde extensies, waaronder `pdo_mysql`, `openssl` en `fileinfo`; controleer ook GD met WebP-ondersteuning voor de mediabibliotheek.
3. Richt Apache/.htaccess en URL-rewrite-ondersteuning in.
4. Configureer SSL-certificaten, HTTPS en eventuele redirects.
5. Maak afzonderlijke databases en databasegebruikers voor TEST en PRODUCTIE aan, met minimale benodigde rechten en `utf8mb4`.
6. Richt FTPS-deployment en GitHub Environment Secrets opnieuw in. Gebruik nieuwe, unieke hostingcredentials.

### Fase C – Applicatiecode terugplaatsen

1. Controleer of de juiste release/commit in GitHub beschikbaar is.
2. Gebruik voor TEST de branch `develop`; voor PRODUCTIE de expliciet vrijgegeven productie-release.
3. Voer de bestaande GitHub Actions-deployment uit naar de juiste document root.
4. Controleer dat de deployment de serverconfiguratie niet overschrijft en dat `site/config/test.php` of `site/config/productie.php` opnieuw aanwezig is.
5. Controleer de bestandsrechten en HTTP-blokkade op `site/config/`, `site/app/` en `site/database/`.

### Fase D – Database herstellen of opnieuw opbouwen

Er zijn twee verschillende scenario's:

**Scenario 1 – Er is een bruikbare databaseback-up**

1. Maak de lege database aan met de juiste tekenset/collation.
2. Importeer de volledige databaseback-up.
3. Controleer tabellen, aantallen kernrecords en referentiële relaties.
4. Controleer of de applicatiecode en de herstelde database bij elkaar passen. Voer niet blind alle historische migraties opnieuw uit: dat kan bestaande tabellen of kolommen dubbel aanmaken of gegevens beschadigen.
5. Voer alleen migraties uit die aantoonbaar nog ontbreken, in oplopende volgorde en na een nieuwe back-up.

**Scenario 2 – De database is volledig verloren en er is geen databaseback-up**

Dan moet de database opnieuw vanaf nul worden opgebouwd. Voer de SQL-migraties uit de map `site/database/migrations/` uit in deze volgorde:

1. `001_initial_schema.sql`
2. `002_eendracht_digitaal_modules.sql`
3. `003_members_import_actions.sql`
4. `004_user_invitations.sql`
5. `005_mail_and_password_resets.sql`
6. `006_music_work_type.sql`
7. `007_facebook_news.sql`
8. `008_agenda_module.sql`
9. `009_content_management.sql`
10. `010_content_media.sql`
11. `011_vereniging_menu_bestuur.sql`
12. `012_fanfare_slagwerk_repetities.sql`
13. `013_public_menu_structure.sql`
14. `014_public_pages_sponsors.sql`

Voer de migraties uit op een **lege** database, in bovenstaande volgorde. De eerste migratie legt de basisschema's aan; latere migraties bouwen daarop voort. Gebruik op dit moment de handmatige phpMyAdmin-procedure en controleer elke uitvoering op SQL-fouten. Stop bij de eerste fout en los die op voordat de volgende migratie wordt uitgevoerd.

Na het uitvoeren van de schema-migraties is de database technisch opgebouwd, maar niet automatisch gevuld met alle oorspronkelijke gegevens. Zonder databaseback-up zijn leden, accounts, wachtwoordhashes, agenda-items, CMS-inhoud, sponsorregistraties, bestellingen, betalingen en overige dynamische gegevens verloren en moeten deze uit een andere bron worden teruggezet of opnieuw worden ingevoerd. De SQL-migraties zijn geen vervanging voor een databack-up.

Maak daarna een eerste beheeraccount aan met het beveiligde installatieproces uit `docs/eendracht-digitaal-test-installatie.md`. Controleer ook of een eventueel installatiescript na gebruik van de server wordt verwijderd.

### Fase E – Bestanden en configuratie terugzetten

1. Plaats de back-up van `site/assets/uploads/` terug, inclusief mediabibliotheekbestanden en sponsor-/dirigentenfoto's.
2. Plaats de back-up van `site/storage/` terug, inclusief `site/storage/music`.
3. Herstel de juiste omgevingsconfiguratie op de server, met de juiste databasehost, databasenaam, gebruiker en wachtwoord.
4. Herstel overige benodigde geheimen en integratie-instellingen veilig (SMTP, Facebook/API, cron). Gebruik geen TEST-geheimen in PRODUCTIE.
5. Controleer bestandsrechten en of beschermde bestanden niet publiek via HTTP benaderbaar zijn.

### Fase F – Validatie en ingebruikname

Voer vóór vrijgave minimaal de volgende controles uit:

- Homepage, navigatie, publieke pagina's en afbeeldingen laden.
- Beheerlogin werkt; rollen en rechten zijn correct.
- Leden, agenda, muziekbestanden, CMS-pagina's, media en sponsoren zijn aanwezig.
- Bestanden kunnen worden geüpload en veilig gedownload.
- Bestel-/ticketfunctionaliteit en registratie van betalingen werken.
- SMTP en eventuele externe koppelingen werken.
- Cronjobs (bijvoorbeeld Facebook-nieuwssynchronisatie indien gebruikt) zijn opnieuw ingesteld.
- PHP- en webserverlogs bevatten geen kritieke fouten.
- SSL/HTTPS en redirects werken.
- Er is een nieuwe database- en bestandenback-up gemaakt na succesvolle herstelvalidatie.

Laat een bevoegde beheerder de acceptatie uitvoeren en leg herstelpunt, gebruikte commit, uitgevoerde migraties, testresultaten en vrijgave vast.

## 5. Herstel van alleen database of bestanden

- **Database beschadigd, bestanden intact:** maak eerst een kopie van de huidige toestand voor analyse. Herstel de database vanaf een consistent back-upmoment. Controleer of bestanden die na dat moment zijn geüpload nog bij databaseverwijzingen passen.
- **Bestanden verloren, database intact:** herstel uploads en storage vanuit de bestandenback-up. Controleer bestandsnamen/paden en toegangsrechten.
- **Alleen code-release fout:** rol terug naar de laatst geaccepteerde code-release. Een code-rollback draait databasewijzigingen niet automatisch terug. Controleer daarom altijd of de vorige codeversie compatibel is met de actuele databasestructuur.

## 6. Nog te realiseren verbeteringen

De volgende punten zijn nodig om herstel voorspelbaar en herhaalbaar te maken:

1. **Geautomatiseerde databaseback-ups:** dagelijks, versleuteld, met retentie en opslag buiten Webreus.
2. **Bestandenback-ups:** uploads, muziekbestanden en overige serverbestanden meenemen.
3. **Database-migratierunner:** een gecontroleerd CLI-script dat migraties in volgorde uitvoert, de uitgevoerde migraties registreert in een migratietabel en alleen ontbrekende migraties uitvoert. Het script moet een dry-run/statusfunctie hebben en nooit automatisch op PRODUCTIE starten.
4. **Schone database-installatie:** een reproduceerbaar installatiecommando of samengestelde schema-baseline waarmee een lege database in één gecontroleerde actie kan worden opgebouwd. Dit is nog niet aanwezig; tot die tijd blijven de 14 SQL-bestanden de bron en worden ze afzonderlijk uitgevoerd.
5. **Restore-runbook en periodieke oefening:** minimaal jaarlijks een volledige hersteltest in een geïsoleerde omgeving.
6. **RTO/RPO en verantwoordelijkheden:** samen met bestuur/hostingpartij vaststellen en documenteren.
7. **Externe kopie van configuratie en toegang:** beheer van secrets, domeinregistrar, GitHub en hostingaccount zo inrichten dat herstel niet afhankelijk is van één persoon.

## 7. Registratie van hersteltest

Leg bij iedere hersteltest of calamiteit vast:

| Gegeven | In te vullen |
|---|---|
| Datum en verantwoordelijke | |
| Getroffen omgeving | TEST / PRODUCTIE |
| Oorzaak en impact | |
| Gebruikt databaseherstelpunt | |
| Gebruikte bestandenback-up | |
| Git-commit/release | |
| Uitgevoerde migraties | |
| Starttijd herstel / beschikbaar | |
| Werkelijk RTO / RPO | |
| Testresultaat en restpunten | |
| Vrijgegeven door | |

## 8. Gerelateerde documentatie

- [Hosting en configuratie](eendracht-digitaal-foundation.md)
- [TEST-installatie en migraties](eendracht-digitaal-test-installatie.md)
- [Hosting setup en GitHub Secrets](hosting-setup.md)
- [Operationele releaseprocedure](operations.md)
