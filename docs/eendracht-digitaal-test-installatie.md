# Eendracht Digitaal – TEST-installatie en schemaopbouw

**Doel:** eerste installatie of gecontroleerde herbouw van een lege TEST-omgeving. Dit is geen dagelijkse deploymenthandleiding. Een normale code-release naar TEST loopt via GitHub Actions; deze workflow voert geen SQL-migraties uit.

## Vooraf

1. Controleer dat je de TEST-host en TEST-database gebruikt; voer deze procedure nooit onbedoeld op PRODUCTIE uit.
2. Maak vóór databasewijzigingen een back-up of export.
3. Controleer de PHP-runtime en extensies: minimaal PDO MySQL; daarnaast GD/WebP voor media en cURL voor Facebook-synchronisatie.
4. Controleer dat `site/config/test.php` bestaat, de juiste databasegegevens bevat en niet via HTTP bereikbaar is.
5. Voer de migraties uit via de afgesproken databasebeheerprocedure (momenteel handmatig via phpMyAdmin), in oplopende volgorde. Stop bij de eerste SQL-fout.

## Migraties 001–020

Voor een volledig nieuwe, lege database zijn de migraties in deze volgorde beschikbaar:

| Nr. | Bestand | Doel |
|---|---|---|
| 001 | `001_initial_schema.sql` | Organisaties, personen, accounts, rollen, lidmaatschappen en basisstructuur muziek. |
| 002 | `002_eendracht_digitaal_modules.sql` | Bladmuziekbestanden, verkoop, producten, evenementen en bestellingen. |
| 003 | `003_members_import_actions.sql` | Aanvullende ledenimport- en actie-/productrelaties. |
| 004 | `004_user_invitations.sql` | Accountuitnodigingen. |
| 005 | `005_mail_and_password_resets.sql` | Mailinstellingen en wachtwoordherstel. |
| 006 | `006_music_work_type.sql` | Type-veld bij muziekstukken. |
| 007 | `007_facebook_news.sql` | Facebook-nieuws en synchronisatiestatus. |
| 008 | `008_agenda_module.sql` | Agenda-items, bijlagen en doelgroep-/onderdeelrollen. |
| 009 | `009_content_management.sql` | CMS-pagina's en menu-items. |
| 010 | `010_content_media.sql` | Mediabibliotheek. |
| 011 | `011_vereniging_menu_bestuur.sql` | Verenigingsmenu en bestuursinformatie. |
| 012 | `012_fanfare_slagwerk_repetities.sql` | Ensemble-inhoud, dirigentenprofielen en repetitiesubmenu's. |
| 013 | `013_public_menu_structure.sql` | Publieke menu-indeling. |
| 014 | `014_public_pages_sponsors.sql` | Publieke pagina's en sponsorstructuur. |
| 015 | `015_content_media_tags_homepage.sql` | Fototags en homepage-selectie. |
| 016 | `016_eendracht_history_and_ensemble_updates.sql` | Historie en ensemble-updates. |
| 017 | `017_public_forms_settings_and_submissions.sql` | Instellingen en inzendingen openbare formulieren. |
| 018 | `018_content_media_title.sql` | Optionele titel bij mediabestanden. |
| 019 | `019_content_page_image_tag.sql` | Fototag voor hoofdafbeelding CMS-pagina. |
| 020 | `020_homepage_youtube_videos.sql` | Twee YouTube-items voor de homepagegalerij. |

De aanwezigheid van een SQL-bestand betekent niet dat het op TEST of PRODUCTIE is uitgevoerd. Migraties 016 en 017 zijn eerder als geïmporteerd in TEST bevestigd; migratie 025 is op TEST bevestigd. Controleer alle overige migraties rechtstreeks op de betreffende database. De volgende muziekcatalogusmigraties zijn toegevoegd: 025 voor de genrekeuzelijst en BUMA-uitvoeringen, en 026 voor meerdere genre-tags per muziekstuk. Voer 026 na 025 uit op TEST voordat de nieuwe multi-genre-functionaliteit wordt gebruikt. Maak geen migratie voor uitsluitend documentatie- of codewijzigingen.

Voer deze reeks alleen op een lege database integraal uit. Bij een bestaande database bepaal je eerst welke migraties al zijn toegepast; voer historische of niet-idempotente migraties nooit blind opnieuw uit.

## Eerste beheeraccount

Het oorspronkelijke installatieproces gebruikte het eenmalige CLI-script:

```bash
php site/database/create-admin.php beheer@eendrachtafferden.nl
```

Het script vraagt om een wachtwoord en weigert een tweede eerste beheerder te maken. Controleer vóór gebruik of het script nog aanwezig is in de actuele branch en verwijder een tijdelijk installatiescript na gebruik van de server. Gebruik geen wachtwoord in platte tekst in de database. Als er al een beheeraccount bestaat, gebruik dan de normale uitnodigings-/accountbeheerprocedure in plaats van een tweede eerste beheerder te creëren.

## Serverbestanden en modules

- `/beheer`: beveiligde administratie.
- `/bestellen`: openbare bestelroute.
- `site/storage/music`: partituren; controleer de afscherming en download via de beheerapplicatie.
- `site/assets/uploads/`: geüploade media; moet schrijfbaar zijn voor PHP.
- Mediaverwerking gebruikt PHP GD met WebP-ondersteuning.
- Facebook-sync gebruikt PHP cURL en de configuratie die staat beschreven in [Facebook-nieuwsintegratie](facebook-news.md).

## Na installatie

1. Controleer de tabellen en de verwachte kerngegevens.
2. Maak of activeer een bevoegde beheerder en controleer roltoegang.
3. Controleer de publieke homepage, navigatie, pagina's en media.
4. Test login, wachtwoordherstel, formulieren, agenda, muziekbestanden en verkoop.
5. Configureer SMTP en stuur een testmail.
6. Configureer Facebook pas nadat de benodigde Meta-rechten en veilige serverconfiguratie aanwezig zijn.
7. Maak een nieuwe database- en bestandenback-up.
8. Leg de werkelijk uitgevoerde migraties, gebruikte commit en testresultaten vast.

## Betalingen

De verkoopmodule registreert bestellingen en betalingen die in beheer worden ingevoerd. Ga niet uit van automatische betaalproviderverwerking of automatische ticketuitgifte tenzij die functionaliteit afzonderlijk is gebouwd en getest. De operationele status van betalingen moet in de beheeromgeving worden gecontroleerd.

## Veilig uitrollen

TEST is de validatieomgeving. Productie vereist een afzonderlijke, expliciete vrijgave, een passende back-up en controle van de exacte codeversie. Zie [operations](operations.md) en [Disaster Recovery](it-continuity-disaster-recovery.md).
