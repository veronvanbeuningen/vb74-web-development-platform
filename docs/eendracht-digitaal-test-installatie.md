# Eendracht Digitaal – TEST installatie

Deze release voegt de eerste beheerfuncties toe voor leden, bladmuziek en verkoop.

## Database
Voer in de TEST-database de migraties in deze volgorde uit via phpMyAdmin:
1. `site/database/migrations/001_initial_schema.sql` (alleen als de basisstructuur nog niet bestaat).
2. `site/database/migrations/002_eendracht_digitaal_modules.sql`.

Controleer dat de tabellen `organizations`, `users`, `roles`, `memberships`, `music_works`, `sheet_files`, `shop_products`, `events`, `sales_orders`, `sales_order_items` en `payments` bestaan.

## Eerste beheeraccount
Maak via SSH/CLI éénmalig een beheeraccount:
`php site/database/create-admin.php beheer@eendrachtafferden.nl`
Het script vraagt om een wachtwoord van minimaal 14 tekens. Het script weigert een tweede eerste beheerder te maken. Verwijder daarna `site/database/create-admin.php` van de server.

Als SSH/CLI niet beschikbaar is, maak dan via phpMyAdmin een gebruiker aan met een PHP `password_hash()`-hash en koppel deze in `organization_user_roles` aan de rol `organization_admin`. Gebruik nooit een wachtwoord in platte tekst in de database.

## Modules
- `/beheer`: beveiligde administratie.
- `/bestellen`: openbare product- en concertkaartbestelling.
- Bladmuziek-PDF's worden in `site/storage/music` opgeslagen. De map is via `.htaccess` afgeschermd; bestanden worden via de ingelogde beheeromgeving aangeboden.
- Verkoop- en ticketorders starten als openstaand. Betalingen kunnen per order worden geregistreerd als bank, contant, pin, online of anders. De order wordt pas als betaald gemarkeerd wanneer geregistreerde betaalde bedragen het ordertotaal dekken.

## Betalingen
Deze versie registreert bestellingen en betalingen, maar voert nog geen automatische iDEAL/online betaling uit en verstuurt nog geen automatische order- of ticketmails. Daarvoor is een betaalprovider (bijvoorbeeld Mollie) met account en API-sleutel nodig, plus een e-maildienst. Het is dus nog geen geautomatiseerde ticketuitgifte.

## Veilig uitrollen
Eerst TEST-database migreren en TEST beheeraccount aanmaken. Voer geen migratie uit op productie zonder expliciete goedkeuring en een back-up.


## Agenda-module (migratie 008)

Voer na migraties 001 t/m 007 ook `site/database/migrations/008_agenda_module.sql` uit op TEST. Deze migratie maakt de agenda-items en bijlagen aan en voegt de rollen Fanfare en Slagwerk toe. Ken deze rollen via Ledenadministratie toe aan de betreffende leden; `teacher` en `student` worden gebruikt voor Leerlingen en `board` voor Bestuur. De agenda is bereikbaar via `/beheer?module=agenda`. Besloten agenda-items en bijbehorende bestanden zijn alleen zichtbaar voor geselecteerde onderdelen/rollen. Publieke, gepubliceerde agenda-items verschijnen op de homepage.


## CMS, mediabibliotheek en verenigingspagina's (migraties 009 t/m 012)
Voer deze migraties pas uit nadat de vereiste eerdere migraties 001 t/m 008 op TEST zijn toegepast. Voer ze in deze volgorde uit:
1. `site/database/migrations/009_content_management.sql` – CMS-pagina's en menu-items.
2. `site/database/migrations/010_content_media.sql` – mediabibliotheek.
3. `site/database/migrations/011_vereniging_menu_bestuur.sql` – Vereniging-menu en bestuursinformatie.
4. `site/database/migrations/012_fanfare_slagwerk_repetities.sql` – fanfare- en slagwerkgroeppagina's, dirigentenprofielen op de bijbehorende pagina's en repetitiesubmenu's.

De migraties worden niet automatisch door GitHub Actions uitgevoerd. Maak vooraf een databaseback-up en controleer na elke migratie of deze zonder SQL-fouten is afgerond. Voer migratie 012 niet uit voordat 009, 010 en 011 zijn toegepast.

Controleer voor de mediabibliotheek bovendien of PHP GD met WebP-ondersteuning actief is en `site/assets/uploads/` schrijfbaar is voor PHP. Een geslaagde code-deployment bewijst niet dat deze servervoorwaarden aanwezig zijn.

### Fototags en homepage-selectie (migratie 015)
Voer `site/database/migrations/015_content_media_tags_homepage.sql` uit op de TEST-database. In `/beheer?module=media` kunnen beheerders per foto meerdere thema-tags instellen (komma-gescheiden) en afzonderlijk aanvinken of de foto op de homepage mag verschijnen. De publieke mediapagina groepeert foto's op basis van deze tags; foto's zonder tags vallen onder 'Overige momenten'. De homepage toont uitsluitend foto's die expliciet zijn aangevinkt.

### Fanfare en slagwerkgroep
De submenu's Repetities onder Fanfare en Slagwerk verwijzen naar de repetitiesectie op de betreffende ensemblepagina. De dirigentenprofielen blijven in het CMS bewaard en worden op de ensemblepagina getoond. De repetitiegegevens op beide pagina's zijn Kulturhus De Meent, Koningsplein 2, 6654 BX Afferden, 0487 - 512684, maandag 19.45–22.00 uur.
