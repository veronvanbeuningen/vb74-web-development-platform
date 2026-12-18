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
