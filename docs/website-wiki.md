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
| Route | Doel |
|---|---|
| `/` | Publieke Eendracht-website |
| `/opmaat` | OPMAAT-route |
| `/bestellen` | Publiek bestellen voor gekoppelde acties/evenementen |
| `/account-activeren` | Account activeren via uitnodiging |
| `/wachtwoord-vergeten` | Wachtwoordherstel aanvragen |
| `/wachtwoord-resetten` | Nieuw wachtwoord instellen |

De publieke pagina-opbouw en routes staan in `site/index.php` en de overige routebestanden. Leg nieuwe routes hier vast wanneer ze worden toegevoegd.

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
