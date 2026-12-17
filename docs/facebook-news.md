# Facebook-nieuwsintegratie

## Werking
De publieke pagina `/nieuws` toont opgeslagen berichten van de Facebook-pagina Muziekvereniging Eendracht Afferden. De officiële Meta Graph API wordt gebruikt; bezoekers krijgen geen Facebook-token te zien. Berichten worden op Facebook-ID ontdubbeld, chronologisch getoond en kunnen in beheer worden verborgen.

## Serverconfiguratie
Voeg uitsluitend op de TEST-server toe aan `site/config/test.php` (niet aan Git):
- `FACEBOOK_PAGE_ID`
- `FACEBOOK_PAGE_ACCESS_TOKEN`
- `FACEBOOK_NEWS_CRON_SECRET`: een zelf gegenereerde willekeurige sleutel van minimaal 32 tekens.
- Optioneel `FACEBOOK_GRAPH_API_VERSION` als de gebruikte Meta-app een andere ondersteunde versie vereist.

Genereer de cron-sleutel bijvoorbeeld met PHP: `bin2hex(random_bytes(32))`. Bewaar de sleutel uitsluitend in de beschermde serverconfiguratie en gebruik dezelfde waarde in de URL van de cronjob. Plaats tokens en sleutels nooit in broncode, GitHub, documentatie of chat.

## Database
Voer op TEST eenmalig `site/database/migrations/007_facebook_news.sql` uit nadat migraties 001 t/m 005 aanwezig zijn. Deze migratie maakt de opslag- en synchronisatiestatus-tabellen.

## Uurlijkse synchronisatie
Het script `site/cron/facebook-news-sync.php` ondersteunt PHP CLI én een beveiligde HTTPS-aanroep voor hostingplanners die opdrachten via URL/`wget` uitvoeren. Voor de URL-methode:
1. Voeg `FACEBOOK_NEWS_CRON_SECRET` toe aan `site/config/test.php`.
2. Stel in het hostingpaneel de URL in op `https://test.vb74.nl/cron/facebook-news-sync.php?key=JOUW_GEHEIME_SLEUTEL`, waarbij je de voorbeeldtekst vervangt door de eigen sleutel.
3. Stel de planning in op minuut `0`, uur `*`, dag van de maand `*`, maand `*`, dag van de week `*`.
4. Gebruik uitsluitend het TEST-domein. Configureer geen productie-URL.

De HTTP-aanroep accepteert alleen GET via HTTPS en controleert de geheime sleutel met een timing-veilige vergelijking. Zonder geldige sleutel wordt de aanvraag geweigerd. De sleutel is een wachtwoordachtige URL-parameter: deel de URL niet en bewaar hem alleen in het hostingpaneel. Het script logt technische fouten server-side en toont die niet aan de buitenwereld.

Het script haalt maximaal vijf pagina's van 100 berichten op; herhaalde berichten worden bijgewerkt op basis van het Facebook-ID, niet dubbel toegevoegd. PHP CLI blijft ondersteund voor handmatige serveruitvoering.

## Beheer
In `/beheer?module=nieuws` kunnen bevoegde beheerders handmatig synchroniseren, de laatste synchronisatie en eventuele fout bekijken en berichten verbergen of opnieuw zichtbaar maken. De synchronisatie gebruikt alleen de server-side Page Access Token.

## Validatie
Controleer na migratie en TEST-deployment:
1. Facebook-koppeling geeft een geslaagde handmatige synchronisatie.
2. Nieuwe berichten verschijnen op `/nieuws` en op de nieuwssectie van de homepage.
3. Herhaalde synchronisatie maakt geen duplicaten.
4. Verbergen in beheer haalt een bericht uit de publieke pagina.
5. Een HTTPS-aanroep zonder sleutel wordt geweigerd.
6. Een HTTPS-aanroep met de juiste TEST-sleutel geeft een geslaagde synchronisatie.
7. De uurlijkse cronjob draait met succes.
