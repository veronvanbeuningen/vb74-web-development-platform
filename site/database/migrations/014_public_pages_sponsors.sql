-- Public navigation, recruitment, music lessons, contact and sponsor management.
CREATE TABLE IF NOT EXISTS content_sponsors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(190) NOT NULL,
 logo_path VARCHAR(500) NOT NULL,
 website_url VARCHAR(1000) NULL,
 image_alt VARCHAR(255) NOT NULL DEFAULT '',
 sort_order INT NOT NULL DEFAULT 0,
 is_active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_content_sponsors_org_order (organization_id,is_active,sort_order),
 CONSTRAINT fk_content_sponsors_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'speel-mee','Speel mee bij Eendracht','LIDMAATSCHAP','Samen muziek maken? Je bent van harte welkom bij Muziekvereniging Eendracht.','LIDMAATSCHAP

CONTRIBUTIEREGLEMENT
1. Jeugdleden tot en met 17 jaar: 75%
2. Leden van 18 tot AOW-leeftijd: 100%
3. Leden tegen betaling van lesgeld (muziekschool): 0%
4. A.O.W. - W.A.O. – Bijstandinkomen: 75%
5. Studerende leden (dagopleiding): 75%
6. Ereleden: 0%

De contributie 2026 voor 100% leden bedraagt € 165,-- per jaar.

INFORMATIE EN INSCHRIJVEN
Je kunt je inschrijven door een telefoontje naar onze secretaris. Langskomen tijdens een repetitieavond kan natuurlijk ook. We zijn altijd op zoek naar (beginnende) muzikanten.','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muziekvereniging Eendracht Afferden',TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'muziekles','Muziekopleidingen via Opmaat','MUZIEK LEREN','Ontdek hoe je bij Opmaat een instrument leert spelen en kunt doorgroeien naar samenspel bij Eendracht.','MUZIEKOPLEIDINGEN

Muziekvereniging Eendracht is aangesloten bij de Stichting Muziekopleidingen “Opmaat”. De lessen bij Opmaat worden door professionele docenten verzorgd.

“Opmaat” is de naam van het samenwerkingsverband van 2 muziekverenigingen uit de kerkdorpen van de gemeente Druten. De stichting heeft als doel het professioneel, en tegen zo laag mogelijke tarieven opleiden van (aankomende) muzikanten.

DE 2 MUZIEKVERENIGINGEN
- Fanfare en slagwerkers Eendracht Afferden
- Fanfare en slagwerkers Kunst Na Arbeid Puiflijk

VOOR WIE IS “OPMAAT”
Opmaat is er op de eerste plaats voor de jeugd van ca. 9 tot 18 jaar uit de kerkdorpen waar de muziekverenigingen actief zijn. Ook voor volwassenen bestaat de mogelijkheid om middels “Opmaat” aan een muzikale carrière te beginnen of deze te vervolmaken.

AAN WELKE OPLEIDINGSEISEN VOLDOET “OPMAAT”?
Het zijn de officiële eisen van het NIB, het Nederlands Instituut voor Blaasmuziek, en de KNMO, Koninklijke Nederlandse Muziek Organisatie, die gedurende de lessen vanzelf als praktijk en theorie aan bod komen. De docent(e) kent deze eisen.

WANNEER KUN JE MEESPELEN BIJ DE VERENIGING?
Meestal kan de leerling(e) al op het A-examenniveau met het fanfareorkest of de drumcombinatie Afferden-Puiflijk mee repeteren. Daarover beslissen de docent(e) en de vereniging. In overleg met de docent(e) en het bestuur van “Opmaat” kan worden deelgenomen aan projecten van het “Opmaat Jeugdorkest” of de “Opmaat Slagwerkgroep”.

WAT KOST EEN OPLEIDING BIJ “OPMAAT”?
Voor een belangrijk deel heeft de leerling(e) de kosten zelf in de hand, want bij goede vorderingen zal de opleidingsduur korter zijn. Dankzij de subsidie van de gemeente Druten en de bijdrage van “Eendracht” kan het lesgeld van de leerling(e) beperkt blijven. Kijk voor de actuele tarieven op de website van Muziekopleiding Opmaat. Het overige lesmateriaal, zoals een lesboek, wordt door de leerling(e) zelf in overleg met de docent(e) aangeschaft.

Voor volwassenen, vanaf 18 jaar dus, bestaat eveneens de mogelijkheid om bij “Opmaat” te lessen, doch hierover geldt de gemeentelijke subsidieregeling niet. Kijk voor de actuele tarieven op de website van Muziekopleiding Opmaat (www.muziekschoolopmaat.nl).

VRAGEN?
Neem contact op met Barbara van Beuningen van den Berk via 06-13712847.','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muzikanten van Muziekvereniging Eendracht',TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'contact','Neem contact op','WE KOMEN GRAAG IN CONTACT','Een vraag over meespelen, muziekles, optredens of de vereniging? Stuur ons een bericht.','','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muziekvereniging Eendracht Afferden',TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'sponsoren','Onze sponsoren','DANK AAN ONZE SPONSOREN','Dankzij de steun van lokale bedrijven en betrokken supporters kan Eendracht blijven investeren in muziek en verenigingsleven.','','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muziekvereniging Eendracht Afferden',TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Vereniging','Muziekvereniging Eendracht',1,TRUE FROM content_pages p WHERE p.slug='vereniging/informatie'
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=TRUE;
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Fanfare','Algemeen',1,TRUE FROM content_pages p WHERE p.slug='vereniging/fanfare'
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=TRUE;
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Slagwerkgroep DCAP','Algemeen',1,TRUE FROM content_pages p WHERE p.slug='vereniging/slagwerkgroep'
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=TRUE;
UPDATE content_menu_items m JOIN content_pages p ON p.id=m.page_id SET m.parent_label='Fanfare',m.label='Dirigent fanfare-orkest',m.sort_order=2,m.is_active=TRUE WHERE p.slug='vereniging/dirigent-fanfare';
UPDATE content_menu_items m JOIN content_pages p ON p.id=m.page_id SET m.parent_label='Slagwerkgroep DCAP',m.label='Dirigent slagwerkgroep',m.sort_order=2,m.is_active=TRUE WHERE p.slug='vereniging/dirigent-slagwerkgroep';
UPDATE content_menu_items m JOIN content_pages p ON p.id=m.page_id
SET m.parent_label='Vereniging',m.label=CASE p.slug WHEN 'vereniging/bestuur' THEN 'Bestuur' WHEN 'vereniging/historie' THEN 'Historie' ELSE m.label END,
m.sort_order=CASE p.slug WHEN 'vereniging/bestuur' THEN 5 WHEN 'vereniging/historie' THEN 6 ELSE m.sort_order END,m.is_active=TRUE
WHERE p.slug IN ('vereniging/bestuur','vereniging/historie');
UPDATE content_menu_items m JOIN content_pages p ON p.id=m.page_id
SET m.parent_label='Steun ons',m.label='Club van 100',m.sort_order=1,m.is_active=TRUE
WHERE p.slug='vereniging/club-van-100';
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Steun ons','Sponsoren',2,TRUE FROM content_pages p WHERE p.slug='sponsoren'
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=TRUE;

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'sponsorkliks','Sponsor Eendracht met SponsorKliks','STEUN EENDRACHT ZONDER EXTRA KOSTEN','Met SponsorKliks kun je Eendracht financieel steunen zonder dat het je iets extra kost.','','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muziekvereniging Eendracht Afferden',TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Steun ons','Sponsorkliks',3,TRUE FROM content_pages p WHERE p.slug='sponsorkliks'
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=TRUE;
