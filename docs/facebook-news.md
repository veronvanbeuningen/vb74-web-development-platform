# Facebook-nieuwsintegratie

## Werking

De publieke route `/nieuws` toont opgeslagen berichten van de Facebook-pagina Muziekvereniging Eendracht Afferden. De applicatie haalt berichten server-side op via de Meta Graph API. Bezoekers krijgen geen toegangstoken te zien. Berichten worden op Facebook-post-ID ontdubbeld, chronologisch opgeslagen en kunnen vanuit beheer worden verborgen of opnieuw zichtbaar gemaakt. Bijlagen worden uit de attachment-structuur gelezen; dubbele afbeeldings-URL's worden ontdubbeld.

## Facebook-autorisatie en Page Access Token

De voorkeursinrichting gebruikt een Meta-systeemgebruiker in de Business Manager/Business Portfolio:
1. Maak een systeemgebruiker aan en ken de benodigde beheerrechten toe.
2. Wijs de systeemgebruiker toe aan de Meta-app.
3. Wijs de Facebook-pagina Muziekvereniging Eendracht Afferden als asset toe en geef de benodigde leesrechten.
4. Genereer vanuit de systeemgebruiker een token voor de juiste Meta-app met de door Meta vereiste permissies, waaronder – afhankelijk van de app en Graph API-toegang – `pages_show_list`, `pages_read_engagement` en `pages_read_user_content`.
5. Gebruik het systeemgebruiker-token om via Graph API `me/accounts?fields=id,name,access_token` het Page Access Token van de juiste pagina op te halen.
6. Controleer het token met Meta's Access Token Debugger. Controleer app, paginarechten, token-type en geldigheid.

Gebruik voor de website het Page Access Token, niet een tijdelijk user-token. Een token zonder geplande vervaldatum kan nog steeds ongeldig worden als het wordt ingetrokken of de onderliggende gebruiker-, app- of paginarechten veranderen. Controleer de actuele Meta-documentatie bij wijzigingen aan permissies of API-versie.

## Serverconfiguratie

Plaats instellingen uitsluitend in de beschermde serverconfiguratie (`site/config/test.php` voor TEST en de afzonderlijke productieconfiguratie voor PRODUCTIE):
- `FACEBOOK_PAGE_ID`
- `FACEBOOK_PAGE_ACCESS_TOKEN`
- `FACEBOOK_NEWS_CRON_SECRET`: willekeurige sleutel van minimaal 32 tekens.
- `FACEBOOK_NEWS_CRON_ALLOWED_IPS`: komma-gescheiden allowlist die nodig is voor HTTP-aanroepen wanneer HTTPS niet actief is.
- `FACEBOOK_GRAPH_API_VERSION`: optioneel; standaard gebruikt de code `v24.0`.

De PHP-sync gebruikt cURL. Tokens en cron-secrets horen nooit in Git, issues, screenshots, documentatie of chat. Zet nooit een echte cron-URL met geheime sleutel in documentatie.

## Database

De Facebook-tabellen worden aangemaakt door `site/database/migrations/007_facebook_news.sql`. Deze migratie hoort na de initiële migraties 001 t/m 006. Controleer vóór uitvoering of de migratie al is toegepast; voer deze niet blind opnieuw uit. Deployment voert SQL-migraties niet uit.

## Synchronisatie

Script: `site/cron/facebook-news-sync.php`.

Het script ondersteunt:
- **PHP CLI:** aanbevolen waar de hosting een CLI-cronjob ondersteunt.
- **HTTP GET:** uitsluitend met een juiste geheime sleutel. De sleutel moet minimaal 32 tekens lang zijn. Wanneer de aanvraag niet via HTTPS binnenkomt, moet het bron-IP bovendien exact in `FACEBOOK_NEWS_CRON_ALLOWED_IPS` staan. De code gebruikt `REMOTE_ADDR`; forwarded-IP-headers vervangen deze controle niet.

Omdat een HTTP-queryparameter in netwerk- en serverlogs kan belanden, heeft CLI de voorkeur. Gebruik HTTP alleen met de vereiste sleutel en IP-beperking; schakel over op HTTPS zodra dit beschikbaar is. Neem geen concrete geheime URL of niet-geverifieerd bron-IP over uit oude notities.

De geplande frequentie is afhankelijk van de ingestelde server-cronjob. De applicatiecode zelf garandeert geen automatische planning. Leg de daadwerkelijke cronfrequentie en de laatste succesvolle uitvoering vast bij operationeel beheer.

## Beheer

In `/beheer?module=nieuws` kunnen bevoegde beheerders:
- de laatste synchronisatie en eventuele foutmelding bekijken;
- handmatig synchroniseren;
- berichten verbergen of opnieuw zichtbaar maken.

De synchronisatie gebruikt alleen de server-side Page Access Token. Fouten worden in de synchronisatiestatus en serverlog vastgelegd.

## Validatie

Controleer na configuratie:
1. Een handmatige synchronisatie slaagt.
2. Berichten verschijnen op `/nieuws` en in de nieuwssectie van de homepage.
3. Herhaalde synchronisatie veroorzaakt geen dubbele Facebook-posts.
4. Meerdere foto's bij een post worden correct getoond zonder dubbele afbeeldings-URL's.
5. Verbergen in beheer haalt een bericht uit de publieke weergave.
6. Een HTTP-aanroep zonder juiste sleutel wordt geweigerd.
7. Een HTTP-aanroep zonder HTTPS en vanaf een niet-toegestaan bron-IP wordt geweigerd.
8. De geplande cronjob draait aantoonbaar volgens de ingestelde frequentie.

