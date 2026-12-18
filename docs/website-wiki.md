# Website-wiki – Eendracht Digitaal

**Doel:** functioneel en operationeel naslagwerk voor ontwerp, inrichting en beheer van de websites van Muziekvereniging Eendracht Afferden.  
**Broncode:** `veronvanbeuningen/vb74-web-development-platform`  
**Status:** gebaseerd op de huidige repository; controleer configuratie en hostingwaarden op TEST voordat je ze als definitief vastlegt.

## 1. Platformoverzicht
Eendracht Digitaal bestaat uit een publieke website en een afgeschermde beheeromgeving. Het is een server-rendered maatwerkapplicatie in PHP, geen WordPress-installatie. De hoofdsite wordt afgehandeld door `site/index.php`; beheer staat onder `site/admin/`.

## 2. Ontwerp en huisstijl
- Moderne, rustige en toegankelijke vormgeving.
- Blauwe primaire kleuridentiteit, lichte achtergronden, witte panelen en duidelijke typografie.
- Pagina's gebruiken consistente koppen, knoppen, kaarten en formulierstijlen.
- Responsive op mobiel en desktop; controleer nieuwe pagina's op beide formaten.
- Hergebruik bestaande CSS-patronen. Beheerpagina's horen dezelfde visuele taal te gebruiken als de publieke website.

## 3. Publieke website

### Publieke hoofdmenu's
De hoofdnavigatie begint met Vereniging, gevolgd door Nieuws, Agenda, Media, Speel mee, Steun ons, Muziekles en Contact. Steun ons heeft de submenu's Club van 100, Sponsoren en Sponsorkliks. De Sponsorkliks-pagina legt uit hoe online aankopen zonder extra kosten een commissie voor Eendracht opleveren en linkt naar de clubpagina op SponsorKliks. Het beeldblok toont het SponsorKliks-logo uit de fotobibliotheek (met een tekstueel logo als terugvaloptie). Vereniging is een dropdownmenu met Muziekvereniging Eendracht, Fanfare, Slagwerkgroep DCAP, Bestuur en Historie. Fanfare en Slagwerkgroep DCAP hebben elk een derde menuniveau met Algemeen, Dirigent en Repetities.

De pagina Speel mee bevat het lidmaatschap en contributiereglement. De pagina Muziekles bevat informatie over Stichting Muziekopleidingen Opmaat. De contactpagina heeft een formulier met naam, telefoon, e-mail, onderwerp en bericht; verzending loopt via de ingestelde SMTP-configuratie naar info@eendrachtafferden.nl.

De homepage gebruikt willekeurig gekozen foto's uit `content_media` (fotobibliotheek), waarbij logo-bestanden worden uitgesloten. De pagina Sponsoren toont actieve sponsorlogo's uit `content_sponsors`. Beheer via Beheer → Sponsoren: toevoegen, bewerken, verwijderen, volgorde en optionele website instellen. Logo's kunnen uit de fotobibliotheek worden geselecteerd of direct worden geüpload. Bij selectie uit de bibliotheek is een afzonderlijke bestandsupload niet verplicht.

### Verenigingsmenu en ensemblepagina's
De pagina's Fanfare en Slagwerkgroep bevatten de informatie over het orkest/de groep, de repetities en de bijbehorende dirigent. De dirigenten zijn geen aparte pagina's in de navigatie: de CMS-profielen van Youri Gaertner en Melvin Puijn blijven bewaard en worden als eigen sectie op de bijbehorende ensemblepagina getoond.

| Hoofdmenu | Submenu / pagina | Gedrag |
|---|---|---|
| Muziekvereniging Eendracht | — | Opent de homepage. |
| Vereniging | Muziekvereniging Eendracht | Opent de informatiepagina over de vereniging. |
| Vereniging → Fanfare | Algemeen | Opent de fanfarepagina. |
| Vereniging → Fanfare | Dirigent fanfare-orkest | Springt naar de dirigentensectie op de fanfarepagina. |
| Vereniging → Fanfare | Repetities | Springt naar de repetitiesectie op de fanfarepagina. |
| Vereniging → Slagwerkgroep DCAP | Algemeen | Opent de slagwerkgroeppagina. |
| Vereniging → Slagwerkgroep DCAP | Dirigent slagwerkgroep | Springt naar de dirigentensectie op de slagwerkgroeppagina. |
| Vereniging → Slagwerkgroep DCAP | Repetities | Springt naar de repetitiesectie op de slagwerkgroeppagina. |
| Hoofdmenu | Bestuur, Club van 100, Historie | Opent de betreffende verenigingspagina. |

De inhoud fanfare beschrijft de koperblazers (onder meer bugels, trompetten, hoorns, baritons, trombones en bassen), saxofoons en slagwerk. Ook worden de optredens met Koningsdag en Carnaval, het meerjarenprogramma met Dinner Show, Maestro, uitwisselingsconcert en Kerstconcert, concoursdeelname eens per vier jaar, het jaarlijkse Lindeboomconcert op 't Hoog en het afsluitende buitenconcert in een wijk in de gemeente toegelicht.

### Repetitiegegevens
| Onderdeel | Repetitieruimte | Adres | Telefoon | Repetitie |
|---|---|---|---|---|
| Fanfare | Kulturhus De Meent | Koningsplein 2, 6654 BX Afferden | 0487 - 512684 | Maandag 19.45–22.00 uur |
| Slagwerkgroep DCAP | Dorpshuis De Lier | Koningsweg 12, 6655 AC Puiflijk | 0487 - 515551 | Woensdag 20.00–22.00 uur |

| Route | Doel |
|---|---|
| `/` | Publieke Eendracht-website |
| `/opmaat` | OPMAAT-route |
| `/speel-mee` | Lidmaatschap en contributie |
| `/muziekles` | Muziekopleidingen via Opmaat |
| `/sponsoren` | Sponsoroverzicht |
| `/sponsorkliks` | Sponsor Eendracht via SponsorKliks |
| `/contact` | Contactformulier |
| `/bestellen` | Publiek bestellen voor gekoppelde acties/evenementen |
| `/account-activeren` | Account activeren via uitnodiging |
| `/wachtwoord-vergeten` | Wachtwoordherstel aanvragen |
| `/wachtwoord-resetten` | Nieuw wachtwoord instellen |

De publieke pagina-opbouw en routes staan in site/index.php; inhoud van verenigingspagina's staat in content_pages en de menu-indeling in content_menu_items. Leg nieuw menugedrag hier vast wanneer het wordt toegevoegd.

## 4. Beheeromgeving
| Route | Functie |
|---|---|
| `/beheer` | Dashboard |
| `/beheer?module=leden` | Ledenadministratie, accountrollen en CSV |
| `/beheer?module=bladmuziek` | Muziekcatalogus, import/export en PDF's |
| `/beheer?module=verkoop` | Producten, evenementen, acties, bestellingen en betalingen |
| `/beheer?module=techniek` | Website-wiki |
| `/beheer/mailinstellingen` | SMTP-configuratie en testmail |

## 5. Functionaliteiten
### Ledenadministratie
Personen en lidmaatschappen beheren. Velden omvatten naam, e-mail, telefoon, geboortedatum, instrument, lidnummer, lidtype, status en startdatum. CSV-import/export ondersteunt uitwisseling met Excel.

### Bladmuziekarchief
Muziekstukken registreren met titel, type, componist, arrangeur, uitgever, orkest/sectie en notities. CSV-import/export en PDF-upload zijn beschikbaar. PDF-bestanden worden in beschermde serveropslag geplaatst.

### Producten, evenementen en acties
Producten hebben een naam, omschrijving, prijs, voorraad en actieve status. Evenementen kunnen datum/tijd, locatie, ticketprijs en capaciteit bevatten. Acties kunnen meerdere producten bevatten. Het publieke bestelformulier berekent het totaal. Beheer ondersteunt orders en handmatige betalingsregistratie.

### E-mail en accounts
SMTP-instellingen ondersteunen uitnodigingen, ordermails/notificaties en wachtwoordherstel. Uitnodigingen verlopen na 48 uur; resetlinks na 60 minuten.

## 6. Rollen en rechten
Bekende rollen: `platform_admin`, `organization_admin`, `board`, `membership_admin`, `finance`, `music_manager`, `teacher`, `conductor`, `member` en `student`. De daadwerkelijke toegang wordt afgedwongen door rolchecks in de applicatie. Ken alleen minimaal benodigde rechten toe. Platform- en organisatiebeheerders hebben toegang tot technische documentatie; SMTP-instellingen zijn afgeschermd voor bevoegde beheerders.

## 7. Inrichting
1. Controleer dat organisatiecode `eendracht` actief is.
2. Importeer leden via CSV met puntkomma's of voeg ze handmatig toe.
3. Controleer e-mailadressen en ken daarna pas rollen toe.
4. Importeer of voeg muziekstukken toe; gebruik het Type-veld consequent.
5. Upload partituren uitsluitend als PDF.
6. Maak producten aan voordat je een actie met productkoppelingen aanmaakt.
7. Controleer evenement/actie, datum, locatie, prijs, capaciteit en gekoppelde producten.
8. Configureer SMTP via de beheeromgeving en verstuur een testmail.

## 8. Technische architectuur
| Laag | Oplossing | Versie/status |
|---|---|---|
| Applicatie | Maatwerk PHP | PHP 8.6 ingesteld bij WebReus; controleer beide omgevingen |
| Database | MySQL-compatibel, InnoDB, utf8mb4 | Exacte MySQL/MariaDB-versie nog verifiëren |
| Database-API | PDO / pdo_mysql | Emulated prepares uitgeschakeld |
| Webserver | Apache/.htaccess | Exacte versie/modules nog verifiëren |
| CI | GitHub Actions | checkout@v4, setup-php@v2, PHP 8.6 |
| TEST-deployment | GitHub Actions + FTPS | Geheimen in GitHub Secrets |
| Mail | Eigen PHP SMTP-helper | STARTTLS/SSL; AES-256-GCM voor SMTP-wachtwoord |
| Bestanden | Lokale beschermde opslag | `site/storage/music` |

Exacte database- en Apache-versies zijn niet bevestigd. Verzin of documenteer deze niet zonder controle in het WebReus-paneel of bij de hostingprovider.

## 9. Omgevingen en releases
- TEST: `test.vb74.nl`, gekoppeld aan `develop`; merge triggert automatische deployment.
- PRODUCTIE: `productie.vb74.nl`, eigen database en afzonderlijke handmatige release.
- Werk via feature-/fix-branches en pull requests naar `develop`.
- Controleer na deployment de GitHub Actions-run.
- SQL-migraties worden niet automatisch als uitgevoerd beschouwd; controleer en voer ze op TEST uit.
- Productie nooit wijzigen zonder expliciete toestemming.

## 10. Dagelijks beheer
- Houd ledengegevens en rollen actueel; deel exports alleen met bevoegden.
- Hanteer vaste schrijfwijzen in het muziekarchief.
- Controleer prijzen, voorraad, orders en openstaande betalingen.
- Test mail na wijziging van SMTP-instellingen.
- Trek toegang in als iemand geen beheertaak meer heeft.
- Test wijzigingen op TEST voordat ze voor productie worden vrijgegeven.

## 11. Beveiliging en privacy
- Beheerfuncties vereisen login en passende rol.
- Formulieren gebruiken CSRF-controle; sessiecookies zijn HttpOnly/SameSite.
- Wachtwoorden worden gehasht; uitnodigings- en reset-tokens worden als hashes opgeslagen.
- SMTP-geheimen worden versleuteld opgeslagen.
- PDF-upload valideert MIME-type en gebruikt beschermde opslag.
- Gebruik geen echte persoonsgegevens in testdata. Geheimen, wachtwoorden en tokens horen nooit in Git of documentatie.

## 12. Documentatiebeheer
Werk deze wiki en `docs/technisch-overzicht.md` bij bij wijzigingen aan functionaliteit, routes, rollen, databaseschema, hosting of releaseproces. Vermeld in iedere feature-PR welke documentatie is aangepast en welke tests daadwerkelijk zijn uitgevoerd.


## 13. CMS-pagina's en menu beheren
De inhoud en publicatiestatus van verenigingspagina's worden beheerd via Beheer → Websitepagina's & menu (/beheer?module=pagina). De menu-indeling gebruikt parent_label als naam van de bovenliggende groep. Het submenu-item Repetities gebruikt een bestaand menurecord en verwijst in de publieke navigatie naar #repetities op de bijbehorende ensemblepagina. De dirigentenprofielen worden op die pagina opgehaald uit content_pages.

### Database-migraties voor CMS en ensemblepagina's
- 009_content_management.sql: CMS-pagina's en menustructuur.
- 010_content_media.sql: mediabibliotheek.
- 011_vereniging_menu_bestuur.sql: definitieve labels/indeling Vereniging, Fanfare en Slagwerk en bestuursinformatie.
- 012_fanfare_slagwerk_repetities.sql: fanfare- en slagwerkinhoud, dirigenten geïntegreerd op de ensemblepagina's en submenu Repetities.
- 013_public_menu_structure.sql: publiekslabels en menu-indeling Vereniging.
- 014_public_pages_sponsors.sql: pagina's Speel mee, Muziekles, Contact en Sponsoren; tabel voor sponsorlogo's en indeling van de menu's.

Voer migraties op TEST uit in oplopende volgorde, na de eerdere vereiste migraties 001 t/m 008. Migraties worden niet door de deploymentworkflow uitgevoerd. Controleer vóór uitvoering of de voorafgaande migraties zijn toegepast; voer migratie 012 niet uit voordat 009, 010 en 011 zijn afgerond.
