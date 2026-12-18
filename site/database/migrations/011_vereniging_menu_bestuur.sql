-- Refine the Vereniging navigation and publish the board contact page.
INSERT INTO content_pages (organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,is_published)
SELECT id,'vereniging/bestuur','Bestuur','BESTUUR EENDRACHT','Maak kennis met het bestuur van Muziekvereniging Eendracht Afferden.',
'Voorzitter
Barbara van Beuningen - van den Berk | barbaravanbeuningen@gmail.com | 06 - 55368424

Secretaris
Elise Lamers | info@eendrachtafferden.nl | Van Amstelstraat 3, 6654 BE Afferden Gld.

Penningmeester
Gerard Lamers | Gerardenlilianlamers@gmail.com | 06-25576609

Overige bestuursleden
Reina Pennings-Kalisvaart | algemeen | reinakalisvaart@gmail.com | 06-13841903
Thye van Dinteren | algemeen
Amy Hubers | coördinator (jeugd-)DCAP | amy.hubers@outlook.com',NULL,NULL,TRUE
FROM organizations WHERE code='eendracht' AND is_active=1
ON DUPLICATE KEY UPDATE title=VALUES(title),eyebrow=VALUES(eyebrow),intro=VALUES(intro),body_text=VALUES(body_text),is_published=VALUES(is_published);

-- Short, consistent menu labels. parent_label identifies the submenu group.
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,
 CASE p.slug
  WHEN 'vereniging/dirigent-fanfare' THEN 'Fanfare'
  WHEN 'vereniging/dirigent-slagwerkgroep' THEN 'Slagwerk'
  ELSE 'Vereniging'
 END,
 CASE p.slug
  WHEN 'vereniging/informatie' THEN 'Informatie'
  WHEN 'vereniging/fanfare' THEN 'Fanfare'
  WHEN 'vereniging/dirigent-fanfare' THEN 'Dirigent Youri'
  WHEN 'vereniging/slagwerkgroep' THEN 'Slagwerk'
  WHEN 'vereniging/dirigent-slagwerkgroep' THEN 'Dirigent Melvin'
  WHEN 'vereniging/bestuur' THEN 'Bestuur'
  WHEN 'vereniging/club-van-100' THEN 'Club van 100'
  WHEN 'vereniging/historie' THEN 'Historie'
  ELSE p.title
 END,
 CASE p.slug
  WHEN 'vereniging/informatie' THEN 1
  WHEN 'vereniging/fanfare' THEN 2
  WHEN 'vereniging/dirigent-fanfare' THEN 1
  WHEN 'vereniging/slagwerkgroep' THEN 3
  WHEN 'vereniging/dirigent-slagwerkgroep' THEN 1
  WHEN 'vereniging/bestuur' THEN 4
  WHEN 'vereniging/club-van-100' THEN 5
  WHEN 'vereniging/historie' THEN 6
  ELSE 20
 END,TRUE
FROM content_pages p
WHERE p.slug IN ('vereniging/informatie','vereniging/fanfare','vereniging/dirigent-fanfare','vereniging/slagwerkgroep','vereniging/dirigent-slagwerkgroep','vereniging/bestuur','vereniging/club-van-100','vereniging/historie')
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=VALUES(is_active);
