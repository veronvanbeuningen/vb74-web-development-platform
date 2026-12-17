# Eendracht Digitaal – technische basis

De VB74 starter wordt omgebouwd tot een modulaire PHP-applicatie voor Muziekvereniging Eendracht en Stichting Muziekschool OPMAAT. Beide organisaties krijgen een eigen merkidentiteit en eigen gegevensdomein.

## Eerste oplevering
- Eendracht startpagina op `/`.
- OPMAAT startpagina met afwijkende vormgeving op `/opmaat`.
- PHP bootstrap met PDO-verbinding.
- Eerste database-migratie voor organisaties, personen, accounts, rollen, lidmaatschappen, leerlingen, docenten, opleidingen, inschrijvingen, instrumenten, bladmuziek, vrienden, marketingtoestemming, bestellingen en auditlog.

## Webreus mappenstructuur

Gebruik deze structuur op de FTP-server:

```text
FTP-root/
├── web/                         # bestaande publieke hoofdwebsite
└── eendracht/
    ├── private-config/          # buiten de publieke document roots
    │   ├── test.php
    │   └── productie.php
    ├── test/                    # document root test.vb74.nl
    └── prod/                    # document root productie.vb74.nl
```

De GitHub-deployments publiceren de inhoud van `site/` naar de remote directory die in `TEST_FTPS_REMOTE_DIR` respectievelijk `PROD_FTPS_REMOTE_DIR` staat. Stel die secrets in op de exacte paden `/eendracht/test` en `/eendracht/prod` (of de overeenkomstige paden die Webreus in jouw FTP-account toont).

## Private databaseconfiguratie

De bootstrap bepaalt op basis van de hostnaam welke configuratie geladen wordt:
- `test.vb74.nl` leest `/eendracht/private-config/test.php`.
- `productie.vb74.nl` leest `/eendracht/private-config/productie.php`.

Elk bestand moet een PHP-array retourneren, bijvoorbeeld:

```php
<?php
return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'VUL_HIER_DATABASE_NAAM_IN',
    'DB_USER' => 'VUL_HIER_DATABASE_GEBRUIKER_IN',
    'DB_PASSWORD' => 'VUL_HIER_WACHTWOORD_IN',
    'APP_TIMEZONE' => 'Europe/Amsterdam',
];
```

Maak de bestanden handmatig aan via FTPS of een bestandsbeheerder, in `private-config` naast de mappen `test` en `prod`. Zet echte wachtwoorden nooit in GitHub, in deze repository of in de publieke webmap. Gebruik voor TEST uitsluitend de TEST-database en TEST-gebruiker; gebruik voor PRODUCTIE uitsluitend de PRODUCTIE-database en PRODUCTIE-gebruiker. Beperk leesrechten van de bestanden tot het hostingaccount/PHP-proces waar mogelijk (bijvoorbeeld `0600` of `0640` passend bij Webreus).

De PHP-bootstrap gebruikt eerst echte PHP-FPM omgevingsvariabelen als die aanwezig zijn, en valt anders terug op het bijbehorende private configuratiebestand. De private map moet buiten alle publieke document roots blijven.

## Database
Maak aparte databases en databasegebruikers voor TEST en PRODUCTIE. De TEST-migratie `site/database/migrations/001_initial_schema.sql` is handmatig geïmporteerd. Importeer pas in PRODUCTIE na acceptatie van TEST. Gebruik `utf8mb4`.

## Beveiliging en privacy
Er is nog geen login, registratieformulier of beheerdersscherm ingeschakeld. Geen echte persoonsgegevens in TEST. Geheimen nooit in Git. Plaats back-ups en uploads buiten de publieke document root. OPMAAT-gegevens zijn niet automatisch toegankelijk voor Eendracht-gebruikers. Leg per organisatie de verwerkingsverantwoordelijkheid en toegangsrechten vast.

## Content
Neem de oude casino-SEO-tekst van de oude Eendracht-homepage niet over; behandel de oude site als mogelijk gecompromitteerd en maak eerst een back-up en malwarecontrole. OPMAAT wordt als zelfstandige stichting met eigen identiteit gepresenteerd. Controleer actuele lesgelden, voorwaarden, docenten en locaties voordat deze gegevens definitief worden gepubliceerd.

Afbeeldingen van de oude websites zijn voorlopig als externe bron-URL opgenomen. Archiveer originele mediabestanden na controle van eigendom/gebruiksrechten; hotlinking is alleen een tijdelijke oplossing.

## Volgende stappen
1. Private TEST-configuratiebestand op Webreus plaatsen.
2. TEST-deployment uitvoeren en databaseverbinding controleren.
3. Authenticatie, sessiebeveiliging en organisatiegebonden autorisatie.
4. Beheerdashboard en ledenadministratie.
5. Agenda, nieuws en activiteitregistratie.
6. OPMAAT leerlingen, docenten, opleidingen, inschrijvingen en lesgeld.
7. Bestellingen, instrumenten, bladmuziek, vrienden en marketing.
