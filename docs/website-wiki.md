# Beheerwiki – Eendracht Digitaal

**Doelgroep:** bestuursleden en vrijwilligers die de website en administratie beheren.
**Technisch naslagwerk:** zie [Technisch overzicht](technisch-overzicht.md). Voor de installatie- en herstelprocedures: [TEST-installatie](eendracht-digitaal-test-installatie.md) en [Disaster Recovery](it-continuity-disaster-recovery.md).

Deze handleiding begint met het dagelijkse gebruik van de beheeromgeving. Het technische deel staat apart achterin.

## Deel 1 – Gebruikershandleiding

## 1. Inloggen en navigeren
Open /beheer en log in met je persoonlijke account. Je ziet alleen onderdelen waarvoor jouw account rechten heeft. Gebruik 'Wachtwoord vergeten?' als je niet meer kunt inloggen. Deel nooit wachtwoorden of persoonlijke uitnodigingslinks.

| Navigatiegroep | Onderdeel | Waarvoor gebruik je dit? |
|---|---|---|
| Start | Dashboard | Startpunt van de beheeromgeving. |
| Vereniging beheer | Ledenadministratie | Leden, lidmaatschappen, accounts en rollen. |
| Vereniging beheer | Bladmuziekarchief | Muziekstukken, catalogusgegevens en PDF-partituren. |
| Vereniging beheer | Verkoop & concertkaarten | Producten, evenementen, acties, bestellingen en betalingen. |
| Website & communicatie | Pagina's & menu | CMS-pagina's, publicatie en navigatie. |
| Website & communicatie | Formulieren & aanmeldingen | Bestemmingsadressen en ontvangen inzendingen. |
| Website & communicatie | Mediabibliotheek | Foto's, video's, titels en tags. |
| Website & communicatie | Facebook-nieuws | Synchroniseren en berichten verbergen/tonen. |
| Website & communicatie | Sponsoren | Sponsorlogo's, links en volgorde. |
| Systeembeheer | Website-wiki | Deze documentatie. |
| Systeembeheer | E-mailinstellingen | SMTP-configuratie en testmail. |

De onderdelen Techniek zijn zichtbaar voor `website_communication`, `organization_admin` en `platform_admin`. Een account met uitsluitend de rol Ledenadministratie ziet alleen Ledenadministratie; bij de eerste opening wordt dit onderdeel automatisch getoond. Een account met overige leden-/doelgroeprollen heeft alleen agenda-toegang. Rollen worden bij ieder verzoek opnieuw uit de database geladen, zodat wijzigingen direct doorwerken.

## 2. Algemene werkwijze
- Op mobiel open je de navigatie via het menu. De socialmedia-iconen staan direct onder de laatste menuoptie; ze worden dus niet onderaan het scherm vastgezet.
- Sla wijzigingen op met de knop in het betreffende formulier en controleer de bevestigingsmelding.
- Controleer na wijzigingen de publieke website op desktop en mobiel.
- Houd er rekening mee dat wijzigingen in de beheeromgeving direct zichtbaar kunnen worden op de publieke website.
- Gebruik bij grote tabellen en CSV-imports bij voorkeur een computer.

## 3. Pagina's en menu beheren
Ga naar Website & communicatie → Pagina's & menu. Je kunt CMS-pagina's toevoegen en bestaande pagina's bewerken. Per pagina beheer je titel, URL-pad, subtitel, introductie, hoofdtekst, afbeelding, alternatieve tekst, publicatiestatus en menu-instelling.
- Gebruik een uniek URL-pad zonder domeinnaam, bijvoorbeeld vereniging/nieuwe-pagina.
- Kies een afbeelding uit de mediabibliotheek, upload een nieuwe foto of gebruik een externe afbeeldings-URL.
- Stel bovenliggende menugroep, menutekst en volgorde in.
- Publiceer de pagina en schakel desgewenst de menuvermelding in.

Een gepubliceerde pagina hoeft niet in het menu te staan. Sommige onderdelen zijn vaste pagina's in de programmatuur en kunnen niet volledig via het CMS worden aangepast; zie het technische deel.

## 4. Mediabibliotheek: foto's en video's
Ga naar Website & communicatie → Mediabibliotheek. Foto's kunnen worden geüpload als JPG, PNG of WebP. Je kunt een titel, meerdere thema-tags en de homepage-selectie vastleggen. De gebruikte thema's omvatten onder meer Maestro, Dinnershow, Eendracht L!VE, Opleiding, Carnaval, Koningsdag, Sinterklaas, Kerst, Concert en Concours, Fanfare, DCAP, Oafersweekend en Overige.

De tag Hoofdpagina wordt gebruikt voor de homepagegalerij en als terugval voor pagina-afbeeldingen. Niet elk beeld is geschikt voor automatische selectie: logo's, posters en te kleine afbeeldingen worden overgeslagen. YouTube-video's kunnen als media-items voor de homepagegalerij worden opgenomen.

### Mediabestand verwijderen
Verwijderen gebeurt bewust in twee stappen:
1. Kies bij het mediabestand **Controleren / verwijderen** (de controle opent in een apart venster).
2. Controleer de preview en de getoonde verwijzingen/gebruikslocaties. Bevestig alleen als je zeker weet dat het juiste item weg mag.
3. Na de actie verschijnt een apart resultaatvenster. Lees de melding: een databaseverwijzing kan verwijderd zijn terwijl een fysiek bestand niet kon worden opgeruimd. Meld zo'n gedeeltelijk resultaat aan technisch beheer.
4. Bij twijfel sluit je het venster zonder te bevestigen.

Verwijderen is definitief. Controleer daarom altijd eerst of de foto/video nog op een pagina, in de homepagegalerij of elders wordt gebruikt.

## 5. Formulieren en aanmeldingen
Ga naar Website & communicatie → Formulieren. Bovenaan staat de knop **Ingezonden formulieren**; hiermee open je het overzicht van alle ontvangen inzendingen. Daaronder staat voor elk formulier een eigen kaart: Contactformulier, Nieuw lid, Vrijwilliger, Club van 100 en Sponsor. Op iedere kaart kun je het bestemmingsmailadres aanpassen en met **Bekijk inzendingen** direct de inzendingen van dat formulier openen.

Een leeg bestemmingsadres valt terug op info@eendrachtafferden.nl. In het overzicht kun je alle inzendingen bekijken of filteren op formulier. De teruglink brengt je naar het formulierenoverzicht; vanuit een gefilterde lijst kun je ook weer alle inzendingen tonen. Per inzending zie je datum, type, naam, contactgegevens en aanvullende informatie. Je kunt de status wijzigen naar Nieuw, In behandeling, Afgehandeld of Gearchiveerd. Behandel persoonsgegevens vertrouwelijk. De openbare formulieren gebruiken Cloudflare Turnstile; de geheime sleutel wordt beveiligd opgeslagen.

## 6. Facebook-nieuws
Ga naar Website & communicatie → Facebook-nieuws. Je kunt de laatste synchronisatie en eventuele foutmelding bekijken, handmatig synchroniseren en berichten verbergen of opnieuw zichtbaar maken. De automatische synchronisatie wordt via een geplande servertaak uitgevoerd. Bij een storing controleert technisch beheer de Facebook-configuratie en geplande taak. De koppeling gebruikt een Page Access Token dat is afgeleid van een Meta-systeemgebruiker. Tokens blijven geheim en worden uitsluitend op de server opgeslagen.

## 7. Sponsoren
Ga naar Website & communicatie → Sponsoren. Voeg een sponsor toe met naam, optionele website en een logo uit de mediabibliotheek of een nieuw uploadbestand. Je kunt gegevens aanpassen, de volgorde wijzigen of een sponsor verwijderen. Controleer na opslaan de publieke sponsorpagina en de link.

## 8. Ledenadministratie en accounts
Ga naar Vereniging beheer → Ledenadministratie. De administratie bevat naam, contactgegevens, geboortedatum, instrument, lidnummer, lidtype, status en startdatum. Je kunt leden handmatig toevoegen of via CSV importeren en exporteren.

Gebruik bij CSV-import puntkomma's als scheidingsteken. De import herkent bestaande leden op basis van lidnummer en, als dat ontbreekt, e-mailadres. Controleer het bestand vooraf. Een bevoegde beheerder kan rollen toekennen; de uitnodiging per e-mail is 48 uur geldig. Ken alleen minimaal noodzakelijke rechten toe.

## 9. Bladmuziekarchief
Ga naar Vereniging beheer → Bladmuziekarchief. Bovenaan staat het overzicht van de bladmuziek. Gebruik de compacte filters om te zoeken op de beschikbare velden, zoals titel, componist, arrangeur, uitgever en bezetting; je kunt daarnaast op één of meer genres filteren. Kies bij een muziekstuk één of meer genres. Leg verder titel, componist, arrangeur, uitgever, bezetting en notities vast. Catalogusgegevens kunnen via CSV worden geïmporteerd en geëxporteerd; de kolomnaam **Genre** wordt gebruikt, oudere CSV-bestanden met **Type** blijven ondersteund. Partituren worden als PDF geüpload (maximaal 25 MB) en veilig opgeslagen.

### BUMA-uitvoeringen registreren
Bij **Muziekstuk toevoegen** kun je direct aanvinken dat je een BUMA-uitvoering wilt registreren. Vul vervolgens de uitvoeringsjaren en de concertnaam in. Je kunt meerdere jaren in één keer opgeven, gescheiden door spaties of puntkomma's, bijvoorbeeld `2024 2025; 2026`. Sla het muziekstuk op; de BUMA-registraties worden aan dat muziekstuk gekoppeld.

Bij een bestaand muziekstuk kies je **Bewerken**. Daar kun je bestaande BUMA-registraties aanpassen of een nieuwe uitvoering toevoegen. Registraties worden per concertnaam als groep getoond; de bijbehorende uitvoeringsjaren kun je gezamenlijk bewerken. Verschillende concerten blijven afzonderlijke registraties. In het BUMA-overzicht kun je per uitvoeringsjaar de geregistreerde uitvoeringen bekijken en de lijst exporteren naar Excel/CSV.

## Homepage: Actueel
Op de homepage toont het blok **Actueel** links maximaal vier concerten en acties uit Verkoop & concertkaarten. Alleen items met `sales_open=1` en een `starts_at` in de toekomst worden getoond. Concerten linken rechtstreeks naar `/kaarten?event=<event_id>` zodat direct het gekozen concert wordt geopend; acties linken naar `/acties`. Rechts staan de meest recente Facebook-nieuwsberichten. Als er geen actieve concerten of acties zijn, verschijnt links een melding. Op mobiele schermen staan de twee kolommen onder elkaar.

## 10. Agenda
Ga naar Vereniging beheer → Agenda. Agenda-items kunnen openbaar of besloten zijn en aan doelgroepen zoals Fanfare, Slagwerk, Leerlingen of Bestuur worden gekoppeld. Leg datum, tijd, locatie, omschrijving en eventuele bijlagen vast. Controleer vóór publicatie de doelgroep en zichtbaarheid. Openbaar gepubliceerde items kunnen op de publieke website verschijnen.

## 11. Verkoop, concertkaarten en acties
Ga naar Vereniging beheer → Verkoop & concertkaarten.
1. Maak producten aan met naam, omschrijving, prijs en eventuele voorraad.
2. Maak een concert/evenement met datum, tijd, locatie, ticketprijs en eventueel capaciteit, of maak een actie met één of meer gekoppelde producten.
3. Controleer de openbare bestelroute /bestellen.
4. Registreer bestellingen en ontvangen betalingen in de beheeromgeving.

**Let op:** betalingen worden in deze module handmatig geregistreerd. Ga niet uit van automatische betaalproviderverwerking of automatische ticketuitgifte.

## 12. E-mailinstellingen
Ga naar Systeembeheer → E-mailinstellingen. Bevoegde beheerders kunnen SMTP configureren en een testmail versturen. Na elke wijziging: opslaan, testmail versturen en de daadwerkelijke ontvangst controleren. Wachtwoorden en tokens horen niet in documentatie of chat.

## 13. Rollen en rechten
| Rol | Hoofdfunctie |
|---|---|
| platform_admin | Platformbreed beheer en toekennen van beheerdersrollen. |
| organization_admin | Organisatiebeheer, gebruikersrollen, systeembeheer en documentatie. |
| board | Verenigingsbeheer: dashboard, agenda, ledenadministratie, bladmuziek, verkoop en website-/communicatiebeheer; geen systeembeheer. |
| membership_admin | Alleen ledenadministratie: leden aanmaken, wijzigen, importeren en exporteren. Geen roltoekenning of website-/systeembeheer. |
| finance | Financieel beheer en relevante exports. |
| music_manager | Muziekbeheer en toegang tot partituren. |
| teacher / conductor | Relevante muziek- en agendaonderdelen. |
| member / student / fanfare / slagwerk | Lid-, leerling- of doelgroeprechten. |

De applicatie controleert rechten bij zowel het tonen van menu-items als het uitvoeren van acties. Alleen platform- en organisatiebeheerders kunnen rollen toekennen. Een bestaand account dat al aan een ander ledenrecord is gekoppeld, wordt niet automatisch aan een tweede lid gekoppeld; gebruik dan het juiste e-mailadres of laat de bestaande koppeling corrigeren. Na accountactivering wordt een eventuele bestaande beheersessie in dezelfde browser beëindigd, zodat de gebruiker expliciet met het geactiveerde e-mailadres moet inloggen.

## 14. Veelvoorkomende vragen
- **Pagina staat niet in het menu:** controleer publicatie, bovenliggende groep, menutekst en Tonen in menu.
- **Foto verschijnt niet op de homepage:** controleer tag Hoofdpagina en homepage-selectie.
- **Formuliermail komt niet aan:** controleer bestemmingsadres en SMTP-test; kijk ook bij Aanmeldingen.
- **Uitnodiging ontbreekt:** controleer e-mailadres en SMTP en laat zo nodig een nieuwe uitnodiging versturen.
- **Bestelling lijkt niet betaald:** controleer handmatig geregistreerde betalingen en ordertotaal.
- **Facebook-bericht ontbreekt:** controleer synchronisatiestatus en laat technisch beheer de koppeling nakijken.

## Deel 2 – Technisch beheer

## 15. Platform en opbouw
Eendracht Digitaal is een maatwerkapplicatie in PHP, geen WordPress-installatie. De repository bevat ook gedeelde basisfunctionaliteit voor Muziekschool OPMAAT.

| Onderdeel | Locatie |
|---|---|
| Publieke website en routes | site/index.php |
| Beheeromgeving | site/admin/index.php |
| Beheer-CSS / publieke CSS | site/assets/css/admin.css en site/assets/css/site.css |
| Bootstrap en databaseverbinding | site/app/bootstrap.php |
| Beschermde configuratie | site/config/ (niet in Git) |
| SQL-migraties | site/database/migrations/ |
| Facebook-synchronisatie | site/cron/facebook-news-sync.php |
| Mailhelper | site/app/mailer.php |
| Bestandsopslag | site/storage/ |

De applicatie is server-rendered. PDO verzorgt de verbinding met MySQL/MariaDB. Apache rewrite-regels en .htaccess verzorgen routes en blokkeren interne mappen.

## 16. CMS-pagina's versus vaste pagina's
CMS-inhoud staat in content_pages; menuvermeldingen staan in content_menu_items. Deze records worden beheerd via module=pagina. De publieke routering, templates en een aantal bijzondere pagina's/secties zijn rechtstreeks in site/index.php opgebouwd. De website gebruikt dus een gemengd model: CMS-records zijn via beheer aanpasbaar, vaste templates en bijzondere interacties vereisen een codewijziging en deployment. Een vaste pagina kan daarnaast CMS- of mediabibliotheekgegevens ophalen.

## 17. Routes
| Route | Functie |
|---|---|
| / | Publieke Eendracht-website |
| /opmaat | Publieke OPMAAT-route |
| /beheer?module=agenda | Agenda |
| /beheer?module=leden | Ledenadministratie |
| /beheer?module=bladmuziek | Bladmuziekarchief |
| /beheer?module=verkoop | Verkoop, evenementen, acties en betalingen |
| /beheer?module=pagina | CMS-pagina's en menu |
| /beheer?module=formulieren | Formulierinstellingen en inzendingen |
| /beheer?module=media | Mediabibliotheek |
| /beheer?module=nieuws | Facebook-nieuws |
| /beheer?module=sponsoren | Sponsoren |
| /beheer?module=techniek | Website-wiki |
| /beheer/mailinstellingen | SMTP-instellingen |
| /bestellen | Publiek bestellen |
| /account-activeren | Account activeren |
| /wachtwoord-vergeten en /wachtwoord-resetten | Wachtwoordherstel |

## 18. Technische componenten en versies
| Laag | Vastgestelde informatie |
|---|---|
| PHP | CI-workflow configureert PHP 8.6; werkelijke runtime op TEST en PRODUCTIE afzonderlijk controleren. |
| Node.js | TEST-workflow configureert Node.js 22 voor eventuele projectchecks. |
| Database | MySQL-compatibel, PDO, InnoDB en utf8mb4; exacte serverdistributie en versie verifiëren. |
| Webserver | Apache/.htaccess-inrichting; exacte versie en modules verifiëren. |
| TEST-deployment | GitHub Actions publiceert via FTPS op poort 21. |
| Mail | Eigen SMTP-helper met TLS-ondersteuning en versleutelde SMTP-credentials. |

De repository bevestigt niet de exacte PHP-runtime op de hosting, noch de MySQL/MariaDB- en Apache-versies. Controleer deze per omgeving in het WebReus-paneel. Publiceer geen phpinfo-pagina.

## 19. Omgevingen en configuratie
| Omgeving | Host | Branch / deployment | Database |
|---|---|---|---|
| TEST | https://vb74.nl/eendracht/test/ | `develop`; automatische deployment via GitHub Actions/FTPS | `c27433_eendracht_test` (eerder bevestigd) |
| PRODUCTIE | https://vb74.nl/eendracht/productie/ | Afzonderlijke handmatige, beschermde vrijgave | Eigen productieconfiguratie en database |

De padgebaseerde installaties staan onder `web/eendracht/test` en `web/eendracht/productie`, relatief aan de FTPS-startmap (deze startmap ligt één niveau boven `web`). De oude subdomeininstallaties blijven voorlopig als terugvaloptie bestaan. `site/app/bootstrap.php` herkent TEST en PRODUCTIE op basis van het URL-pad (`/eendracht/test` en `/eendracht/productie`) en behoudt legacy-detectie voor `test.vb74.nl` en `productie.vb74.nl`. `app_url()` voegt het juiste installatiepad toe aan interne links en redirects; `app_absolute_url()` doet dit ook voor volledige links in e-mails. Daarmee blijven accountuitnodigingen, wachtwoordherstel en openbare formulierredirects binnen de juiste omgeving. Desgewenst kan `APP_ORIGIN` in de omgevingsconfiguratie de domein-origin overschrijven (zonder subdirectory). De configuratiebestanden `test.php` en `productie.php` staan buiten Git in de map `config/`. De omgevingen gebruiken afzonderlijke databases en sessiecookiepaden. Omgevingsvariabelen hebben voorrang. Configuratiebestanden en geheimen staan uitsluitend op de server of in GitHub Environment Secrets.

## 20. Database en migraties
SQL-migraties staan in site/database/migrations en worden niet door de deploymentworkflow uitgevoerd. Controleer de actuele databaseschema's voordat je een migratie uitvoert. Maak vooraf een passende back-up en voer migraties in de juiste volgorde uit.

| Migratie | Onderwerp |
|---|---|
| 001 | Initiële organisatie-, personen-, accounts-, rollen-, lidmaatschaps- en muziekstructuur. |
| 002 | Bladmuziekbestanden, verkoop, producten, evenementen en bestellingen. |
| 003 | Aanvullende ledenimport- en actie-/productrelaties. |
| 004 | Accountuitnodigingen. |
| 005 | Mailinstellingen en wachtwoordherstel. |
| 006 | Type bij muziekstukken. |
| 007 | Facebook-nieuws en synchronisatiestatus. |
| 008 | Agenda-items, bijlagen en doelgroep-/onderdeelrollen. |
| 009 | CMS-pagina's en menu-items. |
| 010 | Mediabibliotheek. |
| 011 | Verenigingsmenu en bestuursinformatie. |
| 012 | Fanfare- en slagwerkgroepinhoud, dirigentenprofielen en repetitiesubmenu's. |
| 013 | Publieke menu-indeling. |
| 014 | Publieke pagina's en sponsorstructuur. |
| 015 | Fototags en homepage-selectie. |
| 016 | Historie en ensemble-updates. |
| 017 | Instellingen en inzendingen openbare formulieren. |
| 018 | Optionele titel bij mediabestanden. |
| 019 | Fototag voor hoofdafbeelding CMS-pagina. |
| 020 | Twee YouTube-items voor homepagegalerij. |
| 021 | Instellingen voor de seizoenssfeer op de publieke website. |
| 022 | Rol Website beheer en communicatie. |
| 023 | Verkoopdeadlines, QR-betaalinstructies en afhaal-/bezorggegevens. |
| 024 | Afbeeldingen bij verkoopacties en evenementen. |
| 025 | Muziekgenres en BUMA-uitvoeringen per muziekstuk. |
| 026 | Meerdere genres per muziekstuk. |

Migratiebestanden tonen wat in code beschikbaar is, niet wat op een specifieke database is toegepast. Migraties 016 en 017 zijn eerder als geïmporteerd in TEST bevestigd. Migratie 021 maakt de tabel `seasonal_atmosphere_settings` aan voor de instelbare seizoenssfeer. Migratie 022 voegt de rol `website_communication` toe; migratie 023 voegt verkoopdeadlines, QR-betaalinstructies per product/actie en afhaal-/bezorggegevens toe; migratie 024 voegt `events.image_path` toe voor actie- en evenementfoto's; migratie 025 maakt de genrecatalogus en BUMA-uitvoeringstabel `music_work_performances` beschikbaar; migratie 026 voegt de koppeltabel `music_work_genres` toe voor meerdere genres per muziekstuk. Migraties 022 t/m 026 zijn als geïmporteerd in TEST bevestigd. BUMA-registraties kunnen per muziekstuk en concertnaam meerdere uitvoeringsjaren bevatten. Verifieer de status van migraties op andere databases rechtstreeks op de betreffende database. Voer een niet-idempotente migratie niet blind opnieuw uit.

## 21. Integraties en servervoorwaarden
- **Facebook:** Page ID, Page Access Token, cron-secret en eventuele IP-allowlist in beschermde serverconfiguratie; zie docs/facebook-news.md.
- **Formulieren:** openbare formulieren gebruiken Cloudflare Turnstile.
- **Media:** PHP GD met WebP-ondersteuning en een schrijfbare uploadmap zijn nodig voor afbeeldingsverwerking.
- **Mail:** eigen SMTP-helper met TLS; na wijzigen van databasegeheim de mailconfiguratie controleren.
- **PDF's:** partituren staan in site/storage/music en worden via de gecontroleerde beheerroute aangeboden.

## 22. CI/CD, branches en releases
- develop is de integratiebranch voor TEST; feature/* en fix/* zijn werkbranches.
- Pull requests naar develop zijn de standaardroute.
- De workflow Test and deploy TEST voert projectchecks uit, maakt een release-artifact en publiceert dit via FTPS naar `web/eendracht/test`; `TEST_BASE_URL` is `https://vb74.nl/eendracht/test`.
- Controleer na merge de workflow op completed/success en test de gewijzigde functionaliteit op TEST.
- SQL-migraties en databaseback-ups maken geen deel uit van de deploymentworkflow.
- Productie wordt alleen via de afzonderlijke handmatige en beschermde workflow vrijgegeven; `PROD_FTPS_REMOTE_DIR` wijst naar `web/eendracht/productie` en `PROD_BASE_URL` naar `https://vb74.nl/eendracht/productie`.

## 23. Beveiliging en continuïteit
- Autorisatie op basis van rollen, sessiebeveiliging en CSRF-controle.
- Wachtwoorden gehasht; uitnodigings- en reset-tokens gehasht en tijdelijk geldig.
- SMTP-geheimen versleuteld opgeslagen.
- Uploads worden gevalideerd en in afgeschermde opslag bewaard.
- Database-, FTPS-, SMTP- en API-geheimen nooit committen of in documentatie opnemen.
- Beperk exports en toegang tot leden- en bestelgegevens.
- Database- en bestandsback-ups moeten afzonderlijk van de deployment worden ingericht en getest.

Zie docs/it-continuity-disaster-recovery.md voor continuïteits- en herstelafspraken.

## 24. Documentatie bijwerken
Bij wijzigingen aan functionaliteit, rollen, routes, database, hosting of releaseproces moeten drie onderdelen worden bijgewerkt: deze gebruikerswiki (docs/website-wiki.md), het technisch overzicht (docs/technisch-overzicht.md) en de ingebouwde wiki in site/admin/index.php. Noteer migraties, uitvoeringsstatus, servervoorwaarden en alleen tests die daadwerkelijk zijn uitgevoerd.

---
*Waar hosting- of databasegegevens niet rechtstreeks zijn bevestigd, staat dat expliciet vermeld.*

## Ledenadministratie en rollen
- De ledenadministratie bevat één ledenoverzicht met een zoekfilter op naam, e-mailadres en lidnummer.
- Nieuw lid toevoegen en leden importeren/exporteren staan achter uitklapbare acties om het overzicht compact te houden.
- Het aparte blok voor beheerrollen is vervallen. Rollen en autorisaties worden bij het bewerken van een lid beheerd.
- Bij het wijzigen van een bestaand lid worden gegevens en eventuele bestaande accountrollen opgeslagen zonder een uitnodiging te versturen.
- Bij het aanmaken van een nieuw lid kunnen één of meer rollen worden geselecteerd. Als rollen zijn geselecteerd, is een geldig e-mailadres verplicht en wordt voor het nieuwe account een activatie-uitnodiging verstuurd.
- De vaste lidsoort wordt intern als `Lid` opgeslagen; de selecteerbare rollen bepalen accounttoegang en verenigingsfuncties.
- Alleen platform- en organisatiebeheerders kunnen rollen beheren. Alleen platformbeheerders kunnen de rollen `platform_admin` en `organization_admin` toekennen.


### Toegang Bestuur
De rol `board` heeft uitsluitend toegang tot de onderdelen onder Vereniging beheer: Agenda, Bladmuziekarchief, Ledenadministratie en Verkoop & concertkaarten. De rol `board` heeft geen toegang tot website- en technisch beheer. De aparte rol `website_communication` krijgt toegang tot Website & communicatie en Techniek (e-mailinstellingen, PHP-errorlog, status en website-wiki), maar niet tot Vereniging beheer of roltoekenning. Organisatie- en platformbeheerders behouden volledige toegang. Alleen deze twee beheerdersrollen kunnen rollen toekennen en wijzigen.


## Verkoopbeheer – Tickets & Acties
De beheerpagina groepeert het aanmaken van acties/ticketverkopen en het bewerken/verwijderen van bestaande acties achter uitklapknoppen. Bestellingen kunnen per actie of ticket worden gefilterd en afzonderlijk als CSV worden geëxporteerd. QR-codes upload je als JPG-, PNG- of WebP-afbeelding bij een product of actie. Na het plaatsen van een bestelling wordt de bijbehorende QR-code getoond als betaalinstructie. Een actie-QR geldt voor het totaalbedrag; anders worden ingestelde product-QR-codes getoond. Er is geen betaalprovider of automatische betaalcontrole.

### Oliebollenactie 2026
- Bestellen tot 24 december 2026 23.59 uur.
- Ophalen: 31 december 2026, 10.00–12.30 uur, St. Victorstraat 24, Afferden.
- Bezorgen: 31 december 2026, 11.00–12.30 uur; bij afwezigheid wordt de bestelling bij de voordeur geplaatst.
- Naturel 5 stuks €5,50; naturel 10 stuks €10,00; krenten 5 stuks €6,50; krenten 10 stuks €12,00; appelbeignets 2 stuks €4,00; appelbeignets 4 stuks €7,50.


### Actie- en evenementfoto's
Bij het aanmaken of bewerken van een actie/evenement kun je een JPG-, PNG- of WebP-foto uploaden (automatische WebP-conversie) of een bestaande foto uit de mediabibliotheek kiezen. De bibliotheekkeuze heeft een zoekveld op titel/bestandsnaam. De gekozen afbeelding wordt boven het bijbehorende openbare bestelformulier als brede banner getoond.


## Verkooproutes en foutdiagnose ticketbestellen
- Een concert op de homepage gebruikt de directe route `/kaarten?event=<event_id>`. Zo opent de bezoeker meteen het juiste concert.
- Het algemene kaart-/bestelformulier staat op `/kaarten`; acties blijven via `/acties` bereikbaar.
- `/bestellen` blijft als oude route beschikbaar, maar wordt intern door Apache naar `shop/index.php` herschreven. Er vindt geen externe redirect naar een relatief pad plaats.
- De URL hoort op TEST te beginnen met `https://vb74.nl/eendracht/test/`. Een URL waarin `/var/www/`, `/web/` of een ander serverbestandspad voorkomt, is onjuist.
- Bij problemen: controleer de homepage-link, de route in `site/.htaccess`, de subdirectory-opbouw in `app_url()` en de eventfilter in `site/shop/index.php`. Controleer de redirectketen en test met een bestaand evenement-ID.
- Acceptatietest: vanaf homepage een concert aanklikken; juiste URL en alleen het gekozen evenement moeten zichtbaar zijn. Test ook `/kaarten`, `/acties` en de oude route `/bestellen`.
