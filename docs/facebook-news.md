# Facebook-nieuwsintegratie

## Werking
De publieke pagina `/nieuws` toont opgeslagen berichten van de Facebook-pagina Muziekvereniging Eendracht Afferden. De officiële Meta Graph API wordt gebruikt; bezoekers krijgen geen Facebook-token te zien. Berichten worden op Facebook-ID ontdubbeld, chronologisch getoond en kunnen in beheer worden verborgen.

## Facebook-autorisatie en Page Access Token
De voorkeursinrichting is een **Meta-systeemgebruiker** in de Business Manager/Business Portfolio:
1. Maak een systeemgebruiker aan en ken de benodigde beheerrechten toe.
2. Wijs de systeemgebruiker toe aan de Meta-app.
3. Wijs ook de Facebook-pagina Muziekvereniging Eendracht Afferden als asset toe aan de systeemgebruiker en geef de benodigde rechten om pagina-informatie en berichten te lezen.
4. Genereer vanuit de systeemgebruiker een access token voor de juiste Meta-app met de benodigde permissies, waaronder `pages_show_list`, `pages_read_engagement` en `pages_read_user_content` (voor zover deze door de app en het gebruik worden vereist).
5. Gebruik dit systeemgebruiker-token in de Graph API Explorer voor `me/accounts?fields=id,name,access_token` en haal het `access_token` op bij de juiste Facebook-pagina. Gebruik dit **Page Access Token** voor de website, niet het tijdelijke/user access token.
6. Controleer het Page Access Token met Meta's Access Token Debugger. Controleer dat het geldig is, van het type `PAGE` is, bij de juiste app hoort en geen geplande verloopdatum heeft.

De systeemgebruiker en app moeten toegang houden tot de pagina en de vereiste rechten. Een token zonder geplande verloopdatum kan nog steeds ongeldig worden als het token wordt ingetrokken of de onderliggende gebruiker-, app- of paginarechten veranderen.

## Serverconfiguratie
Voeg uitsluitend op de TEST-server toe aan `site/config/test.php` (niet aan Git):
- `FACEBOOK_PAGE_ID`
- `FACEBOOK_PAGE_ACCESS_TOKEN` (het Page Access Token uit stap 5)
- `FACEBOOK_NEWS_CRON_SECRET`: een willekeurige sleutel van minimaal 32 tekens.
- `FACEBOOK_NEWS_CRON_ALLOWED_IPS`: het door Webreus opgegeven bron-IP-adres `46.235.42.143` (controleer bij de eerste test of dit ook als `REMOTE_ADDR` bij de website aankomt).
- Optioneel `FACEBOOK_GRAPH_API_VERSION` als de gebruikte Meta-app een andere ondersteunde versie vereist.

Genereer de cron-sleutel bijvoorbeeld met PHP: `bin2hex(random_bytes(32))`. Bewaar het Page Access Token en alle sleutels uitsluitend in de beschermde serverconfiguratie. Deel de cron-URL niet en plaats geheimen nooit in broncode, GitHub, documentatie of chat. Het token zelf hoort niet in deze documentatie.

## Database
Voer op TEST eenmalig `site/database/migrations/007_facebook_news.sql` uit nadat migraties 001 t/m 005 aanwezig zijn. Deze migratie maakt de opslag- en synchronisatiestatus-tabellen.

## Uurlijkse synchronisatie
Het script `site/cron/facebook-news-sync.php` ondersteunt PHP CLI en een beveiligde HTTP-trigger. TEST heeft momenteel geen SSL. Daarom accepteert het script HTTP alleen wanneer:
1. De geheime sleutel correct is.
2. Het bron-IP-adres exact voorkomt in `FACEBOOK_NEWS_CRON_ALLOWED_IPS`.

Webreus heeft aangegeven dat de cronjob op dezelfde server draait als de gehoste website en het IP-adres `46.235.42.143` gebruikt. Neem dit adres op in de TEST-configuratie. Controleer bij de eerste test of dit adres ook daadwerkelijk als `REMOTE_ADDR` wordt gezien; bij interne serververzoeken kan de webserver namelijk een lokaal adres registreren. Zonder een overeenkomende bron-IP blijft de HTTP-trigger geblokkeerd. Vertrouw niet op een zelf geraden IP-adres en gebruik geen forwarded-IP-header als vervanging voor `REMOTE_ADDR`.

Na configuratie wordt de URL:
`http://test.vb74.nl/cron/facebook-news-sync.php?key=JOUW_GEHEIME_SLEUTEL`

Stel de planning in op minuut `0`, uur `*`, dag van de maand `*`, maand `*`, dag van de week `*`. Gebruik uitsluitend TEST. Een geheime sleutel via HTTP blijft zichtbaar voor netwerkverkeer en mogelijk serverlogs; de IP-allowlist beperkt wie de trigger kan uitvoeren maar versleutelt het verkeer niet. Gebruik daarom geen hergebruikte wachtwoorden en schakel over op HTTPS zodra SSL beschikbaar is. PHP CLI blijft ondersteund en verdient de voorkeur wanneer de hosting dit aanbiedt.

## Beheer
In `/beheer?module=nieuws` kunnen bevoegde beheerders handmatig synchroniseren, de laatste synchronisatie en eventuele fout bekijken en berichten verbergen of opnieuw zichtbaar maken. De synchronisatie gebruikt alleen de server-side Page Access Token.

## Validatie
Controleer na migratie en TEST-deployment:
1. Facebook-koppeling geeft een geslaagde handmatige synchronisatie.
2. Nieuwe berichten verschijnen op `/nieuws` en op de nieuwssectie van de homepage.
3. Herhaalde synchronisatie maakt geen duplicaten.
4. Verbergen in beheer haalt een bericht uit de publieke pagina.
5. HTTP-aanroep zonder sleutel wordt geweigerd.
6. HTTP-aanroep met juiste sleutel maar niet-toegestaan bron-IP wordt geweigerd.
7. HTTP-aanroep met juiste sleutel vanaf toegestaan Webreus-IP geeft een geslaagde synchronisatie.
8. De uurlijkse cronjob draait met succes.
