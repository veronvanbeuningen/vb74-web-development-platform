# Facebook-nieuwsintegratie

## Werking
De publieke pagina `/nieuws` toont opgeslagen berichten van de Facebook-pagina Muziekvereniging Eendracht Afferden. De officiële Meta Graph API wordt gebruikt; bezoekers krijgen geen Facebook-token te zien. Berichten worden op Facebook-ID ontdubbeld, chronologisch getoond en kunnen in beheer worden verborgen.

## Serverconfiguratie
Voeg uitsluitend op de TEST-server toe aan `site/config/test.php` (niet aan Git):
- `FACEBOOK_PAGE_ID`
- `FACEBOOK_PAGE_ACCESS_TOKEN`
- Optioneel `FACEBOOK_GRAPH_API_VERSION` als de gebruikte Meta-app een andere ondersteunde versie vereist.

De waarden worden via `app_setting()` gelezen. Plaats tokens nooit in broncode, GitHub, documentatie of chat.

## Database
Voer op TEST eenmalig `site/database/migrations/007_facebook_news.sql` uit nadat migraties 001 t/m 005 aanwezig zijn. Deze migratie maakt de opslag- en synchronisatiestatus-tabellen.

## Uurlijkse synchronisatie
Configureer in het hostingpaneel een cronjob die ieder uur het PHP CLI-script uitvoert:
`php /volledig/pad/naar/site/cron/facebook-news-sync.php`
Gebruik het daadwerkelijke absolute pad en de PHP CLI-versie van TEST. Het script weigert HTTP-aanroepen en leest de serverconfiguratie. De synchronisatie haalt maximaal vijf pagina's van 100 berichten op; herhaalde berichten worden bijgewerkt op basis van het Facebook-ID, niet dubbel toegevoegd.

## Beheer
In `/beheer?module=nieuws` kunnen bevoegde beheerders handmatig synchroniseren, de laatste synchronisatie en eventuele fout bekijken en berichten verbergen of opnieuw zichtbaar maken. De synchronisatie gebruikt alleen de server-side Page Access Token.

## Validatie
Controleer na migratie en TEST-deployment:
1. Facebook-koppeling geeft een geslaagde handmatige synchronisatie.
2. Nieuwe berichten verschijnen op `/nieuws` en op de nieuwssectie van de homepage.
3. Herhaalde synchronisatie maakt geen duplicaten.
4. Verbergen in beheer haalt een bericht uit de publieke pagina.
5. Uurlijkse cronjob draait met succes.
