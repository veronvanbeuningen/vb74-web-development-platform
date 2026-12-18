-- Simple page and navigation CMS for the public Eendracht website.
CREATE TABLE IF NOT EXISTS content_pages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 slug VARCHAR(190) NOT NULL,
 title VARCHAR(190) NOT NULL,
 eyebrow VARCHAR(190) NOT NULL DEFAULT '',
 intro TEXT NULL,
 body_text LONGTEXT NULL,
 image_url VARCHAR(1000) NULL,
 image_alt VARCHAR(255) NULL,
 is_published BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_content_page_slug (organization_id,slug),
 CONSTRAINT fk_content_pages_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_menu_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 page_id BIGINT UNSIGNED NOT NULL,
 parent_label VARCHAR(100) NOT NULL DEFAULT 'Vereniging',
 label VARCHAR(100) NOT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 is_active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_content_menu_page (organization_id,page_id),
 INDEX idx_content_menu_order (organization_id,parent_label,sort_order),
 CONSTRAINT fk_content_menu_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CONSTRAINT fk_content_menu_page FOREIGN KEY (page_id) REFERENCES content_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT o.id,'vereniging/dirigent-fanfare','Dirigent fanfare-orkest','DIRIGENT FANFARE-ORKEST',
'Maak kennis met Youri Gaertner, onze dirigent en geboren Oaferse.',
'Met trots verwelkomt Fanfare Eendracht Afferden Youri Gaertner als nieuwe dirigent. Voor hem is deze benoeming extra bijzonder: als geboren en getogen Oaferse keert hij op een mooie manier terug naar zijn muzikale roots in het dorp.

De band met de vereniging gaat al jaren terug. Zijn broer Joëll en zus Robin waren actief binnen de fanfare en zelf maakte hij deel uit van de drumcombinatie. Nu staat hij voor het eerst als dirigent voor het orkest.

Muziek speelde van jongs af aan een belangrijke rol. Thuis werd veel gezongen en muziek gemaakt, waarna de eerste muzieklessen volgden bij John Derks. Tijdens zijn schooltijd op het Pax Christi College ontwikkelde hij zijn passie voor keyboardspel onder begeleiding van Guus Niessen en Jeroen Kregting. Samen met Nard van Dinteren richtte hij vervolgens de band Zer0 op, waarmee jarenlang met veel plezier werd opgetreden.

Na deze periode volgde een studie aan het conservatorium in Utrecht. Tegelijkertijd sloot hij zich aan bij coverband BROADWAY, waar hij inmiddels al meer dan veertien jaar actief is.

Na het afronden van zijn studie legde hij zich steeds meer toe op dirigeren. Hij staat onder andere voor Popkoor Continue in Horssen, het musicalorkest van het Cals College, het Domstad Jeugdorkest en het Viotta Jeugdorkest in Den Haag.

Als dirigent hecht hij veel waarde aan muzikaal plezier, ontwikkeling en een positieve sfeer binnen de vereniging. Zijn doel is om samen met de muzikanten mooie muziek te maken, waarbij iedereen met energie en voldoening naar huis gaat na een repetitie.

Voorgangers

Pit Croonen Afferden
Wim Dekkers Afferden
H. Frederiks Horsen
Dhr. Thewissen Nijmegen
Hent Tromp Ewijk
Dhr. v/d Berg Nijmegen
Dhr. Heymans Nijmegen
Dhr. Fijen Afferden
Dhr. Clarijs Nijmegen
Dhr. Coppes Nijmegen
Henk Tromp Druten
Wim Jansen Nijmegen
Hans Verhey, Rhenen 1983 - augustus 1985
Jeroen Weierink, Ewijk 20 januari 1986 - maart 1990
Arno van Houtert, Helmond 26 maart 1990 - oktober 1997
Chris Kok, Ede november 1997 - december 1997 (ad-interim)
Ivan Meylemans, Loenen a/d Vecht januari 1998 - januari 2004
Michael Engelbrecht, Tilburg februari 2004 - augustus 2006
Ria Kornet, Tiel september 2006 - januari 2007 (ad-interim)
André Rave, Amersfoort februari 2007 - augustus 2007
Bastiaan Peek, Utrecht september 2007 - december 2014
Paul van Gils, Purmerend januari 2015 tot augustus 2018
Sef Pijpers, augustus 2018 tot en met 1 mei 2019 (ad-interim)
Rens van Leeuwen, mei 2019 tot en met juni 2026
Youri Gaertner, juni 2026 tot en met heden',
'https://www.eendrachtafferden.nl/media/YouriGaertner-footer-rechts%20(1).jpg','Youri Gaertner, dirigent van Fanfare Eendracht Afferden',TRUE
FROM organizations o WHERE o.code='eendracht' AND o.is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title);

INSERT IGNORE INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,'Vereniging','Dirigent fanfare-orkest',3,TRUE
FROM content_pages p WHERE p.slug='vereniging/dirigent-fanfare';

-- Import the existing static association pages into editable CMS records.
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/informatie','Muziek verbindt. Al generaties lang.','WELKOM BIJ EENDRACHT','In Afferden maken we samen muziek, beleven we mooie momenten en geven we muzikaal talent de ruimte.','Muziekvereniging Eendracht is meer dan een orkest. Het is een plek waar mensen elkaar ontmoeten, samen leren en met plezier muziek maken. Van repetities tot concerten en dorpsactiviteiten: we brengen muziek tot leven in Afferden. Of je nu al jaren speelt, wilt beginnen of de vereniging wilt steunen: je bent welkom.','/assets/images/Eendracht_Groepsfoto_2008.jpg','Groepsfoto van Muziekvereniging Eendracht uit 2008',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/fanfare','Een sound die je samen maakt.','HET FANFAREORKEST','Van krachtige klanken tot kleine muzikale momenten: in onze fanfare komt alles samen.','In de fanfare spelen muzikanten met verschillende achtergronden en ervaringsniveaus samen. We werken aan een gevarieerd repertoire en bereiden ons met enthousiasme voor op concerten, optredens en bijzondere gelegenheden. Plezier, ontwikkeling en samenspel staan centraal. Bespeel je een blaasinstrument of wil je ontdekken welk instrument bij je past? Dan maken we graag kennis.','https://www.moraviabrassband.cz/perch/resources/43369599511791792234164783963785571146027506n-w1920.jpg','Koperblazers tijdens een liveconcert',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/slagwerkgroep','Voel het ritme. Maak het verschil.','RITME & ENERGIE','De slagwerkgroep brengt energie, ritme en dynamiek in Eendracht.','Van strakke ritmes tot verrassende klankkleuren: slagwerk geeft muziek karakter. In de slagwerkgroep draait het om timing, samenspel en plezier. We repeteren samen en laten ons graag horen tijdens optredens en activiteiten. Ervaring is mooi meegenomen, nieuwsgierigheid is een prima begin.','/assets/images/Logo%20DCAP.jpg','Logo van slagwerkgroep DCAP',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/bestuur','Samen houden we Eendracht in beweging.','ACHTER DE SCHERMEN','Een vereniging draait op mensen die zich met enthousiasme inzetten.','Het bestuur zorgt samen met dirigenten, commissies, vrijwilligers en leden dat Eendracht kan blijven groeien en muziek kan blijven maken. Hier presenteren we binnenkort de bestuursleden, hun rollen en de contactmogelijkheden. Heb je een vraag, idee of wil je meehelpen? We komen graag met je in contact.','https://www.eendrachtafferden.nl/media/randomfotos/DSC_4408.JPG','Muziekvereniging tijdens een gezamenlijk optreden',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/club-van-100','Geef muziek de ruimte.','VRIENDEN VAN EENDRACHT','Met de Club van 100 help je Eendracht om muziek en verenigingsleven in Afferden levendig te houden.','Een betrokken vereniging kan niet zonder supporters. De Club van 100 is er voor iedereen die Eendracht een warm hart toedraagt en wil bijdragen aan de toekomst van onze muziekvereniging. Dankzij steun van betrokken inwoners, oud-leden, families en ondernemers kunnen we blijven investeren in muzikale activiteiten en bijzondere momenten. Binnenkort lees je hier hoe je kunt aansluiten.','https://www.moraviabrassband.cz/perch/resources/43369599511791792234164783963785571146027506n-w1920.jpg','Koperblazers samen op het podium',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/historie','Meer dan een eeuw muziek in Afferden.','ONS VERHAAL SINDS 1908','Van de oprichting van de fanfare tot de huidige fanfare en slagwerkgroep: ontdek de geschiedenis van Eendracht.','Lees hoe Muziekvereniging Eendracht zich sinds 1908 heeft ontwikkeld en welke mensen en momenten onze vereniging hebben gevormd.','/assets/images/Eendracht_Groepsfoto_2008.jpg','Muziekvereniging Eendracht',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published) SELECT id,'vereniging/dirigent-slagwerkgroep','Dirigent slagwerkgroep','DIRIGENT SLAGWERKGROEP','Maak kennis met Melvin Puijn, dirigent van de slagwerkgroep.','Melvin Puijn is in 1982 geboren te Nijmegen, opgegroeid in Groesbeek en op zijn achttiende verhuisd naar het Duitse Kranenburg. In 2009 is hij verhuisd naar Huissen waar hij samen met zijn vrouw Margo, zoon Dave en dochters Jennifer en Nienke woont.

Zijn muziekcarrière begon al op jonge leeftijd. Op zijn vierde kreeg hij zijn eerste drumstel van zijn vader die toen semi-beroepsdrummer was. Niet zo heel vreemd dat dit ook Melvins richting ging worden. Daarna startte hij als slagwerker bij fanfare Wilhelmina in Groesbeek, behaalde zijn D-diploma, en begon op 15-jarige leeftijd met de instructie van slagwerkgroepen, waaronder Ons Genoegen Amerongen, waar hij na 4 jaar hard werken landskampioen mee is geworden op de marswedstrijden. Daarnaast heeft hij in 2000 het diploma behaald voor instructeur melodische slagwerkensembles.

Momenteel is Melvin instructeur bij Volharding Huissen en Slagwerkgroep Neerbosch-oost Nijmegen en sinds 2013 ook de DCAP. Sinds 2008 staat hij ook voor de slagwerkgroep van het Vierdaagse Orkest, waarmee zeer uiteenlopende popmuziek gebracht wordt in samenwerking met het combo en de zanggroep. Meestal krijgt alles een speciale uitvoering. Dat is dan ook het uitgangspunt van Melvin: “iets doen wat een ander nog nooit gedaan heeft”.

De muziekstukken die op de lessenaar verschijnen bij het Vierdaagse Orkest komen dan ook allemaal van eigen hand. Ook de verkoop van zijn muziekstukken gaat goed, steeds meer slagwerkgroepen komen terecht bij Melvin voor zijn arrangementen.

Verder speelt hij in bands en studio’s. Al op 11-jarige leeftijd heeft hij zijn eerste coverband begeleid: een 11-mans formatie met blazers. Daarna heeft hij wat rondgezworven in eigenwerk bands, waarmee hij ook veel in het buitenland heeft getourd. Erg leuk en leerzaam allemaal en heel erg rock and roll!!! Sinds 2008 is hij de vaste drummer en motor bij coverband Noah.

Kortom een heel veelzijdige muzikant met veel perspectieven die ongetwijfeld weer voor een veelbelovend muzikaal spektakel zullen zorgen bij DCAP.','/assets/images/Melvin_dirigent.webp','Melvin Puijn achter zijn drumstel tijdens een optreden',TRUE FROM organizations WHERE code='eendracht' AND is_active=1 ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),image_url=VALUES(image_url),image_alt=VALUES(image_alt),is_published=VALUES(is_published);

-- Place all association pages in the Vereniging menu in a predictable order.
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active) SELECT p.organization_id,p.id,'Vereniging',p.title,CASE p.slug WHEN 'vereniging/informatie' THEN 1 WHEN 'vereniging/fanfare' THEN 2 WHEN 'vereniging/dirigent-fanfare' THEN 3 WHEN 'vereniging/slagwerkgroep' THEN 4 WHEN 'vereniging/dirigent-slagwerkgroep' THEN 5 WHEN 'vereniging/bestuur' THEN 6 WHEN 'vereniging/club-van-100' THEN 7 WHEN 'vereniging/historie' THEN 8 ELSE 20 END,TRUE FROM content_pages p WHERE p.slug LIKE 'vereniging/%' ON DUPLICATE KEY UPDATE label=VALUES(label),sort_order=VALUES(sort_order),is_active=VALUES(is_active);
