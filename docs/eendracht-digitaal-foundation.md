# Eendracht Digitaal – technische basis

De VB74 starter wordt omgebouwd tot een modulaire PHP-applicatie voor Muziekvereniging Eendracht en Stichting Muziekschool OPMAAT. Beide organisaties krijgen een eigen merkidentiteit en eigen gegevensdomein.

## Eerste oplevering
- Eendracht startpagina op `/`.
- OPMAAT startpagina met afwijkende vormgeving op `/opmaat`.
- PHP bootstrap met optionele PDO-verbinding.
- Eerste database-migratie voor organisaties, personen, accounts, rollen, lidmaatschappen, leerlingen, docenten, opleidingen, inschrijvingen, instrumenten, bladmuziek, vrienden, marketingtoestemming, bestellingen en auditlog.

## Webreus database
Maak aparte databases en databasegebruikers voor TEST en PRODUCTIE. Stel server-side omgevingsvariabelen in: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_TIMEZONE=Europe/Amsterdam`. Gebruik `utf8mb4`. Importeer `site/database/migrations/001_initial_schema.sql` eerst in een lege TEST-database via phpMyAdmin. Importeer pas in PRODUCTIE na acceptatie van TEST. De huidige FTPS-workflows deployen bestanden en zetten geen database of servervariabelen klaar.

## Beveiliging en privacy
Er is nog geen login, registratieformulier of beheerdersscherm ingeschakeld. Geen echte persoonsgegevens in TEST. Geheimen nooit in Git. Plaats back-ups en uploads buiten de publieke document root. OPMAAT-gegevens zijn niet automatisch toegankelijk voor Eendracht-gebruikers. Leg per organisatie de verwerkingsverantwoordelijkheid en toegangsrechten vast.

## Content
De Eendracht-homepage bevat momenteel ongewenste casino-SEO-tekst. Neem deze niet over; behandel de oude site als mogelijk gecompromitteerd en maak eerst een back-up en malwarecontrole. OPMAAT wordt als zelfstandige stichting met eigen identiteit gepresenteerd. Controleer actuele lesgelden, voorwaarden, docenten en locaties voordat deze gegevens definitief worden gepubliceerd.

Afbeeldingen van de oude websites zijn voorlopig als externe bron-URL opgenomen. Archiveer originele mediabestanden na controle van eigendom/gebruiksrechten; hotlinking is alleen een tijdelijke oplossing.

## Volgende stappen
1. Testdatabase bij Webreus aanmaken en migratie importeren.
2. Databaseverbinding testen.
3. Authenticatie, sessiebeveiliging en organisatiegebonden autorisatie.
4. Beheerdashboard en ledenadministratie.
5. Agenda, nieuws en activiteitregistratie.
6. OPMAAT leerlingen, docenten, opleidingen, inschrijvingen en lesgeld.
7. Bestellingen, instrumenten, bladmuziek, vrienden en marketing.