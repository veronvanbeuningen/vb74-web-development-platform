-- Align public navigation labels and page titles with the agreed site structure.
UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht' AND o.is_active=1
SET p.title=CASE p.slug
 WHEN 'vereniging/fanfare' THEN 'Fanfare'
 WHEN 'vereniging/slagwerkgroep' THEN 'Slagwerkgroep DCAP'
 WHEN 'vereniging/dirigent-fanfare' THEN 'Dirigent fanfare-orkest'
 WHEN 'vereniging/dirigent-slagwerkgroep' THEN 'Dirigent slagwerkgroep'
 ELSE p.title END
WHERE p.slug IN ('vereniging/fanfare','vereniging/slagwerkgroep','vereniging/dirigent-fanfare','vereniging/dirigent-slagwerkgroep');

UPDATE content_menu_items m
JOIN content_pages p ON p.id=m.page_id
JOIN organizations o ON o.id=m.organization_id AND o.code='eendracht' AND o.is_active=1
SET m.parent_label=CASE p.slug
 WHEN 'vereniging/fanfare' THEN 'Fanfare'
 WHEN 'vereniging/dirigent-fanfare' THEN 'Fanfare'
 WHEN 'vereniging/slagwerkgroep' THEN 'Slagwerkgroep DCAP'
 WHEN 'vereniging/dirigent-slagwerkgroep' THEN 'Slagwerkgroep DCAP'
 WHEN 'vereniging/bestuur' THEN 'Hoofdmenu'
 WHEN 'vereniging/club-van-100' THEN 'Hoofdmenu'
 WHEN 'vereniging/historie' THEN 'Hoofdmenu'
 ELSE m.parent_label END,
 m.label=CASE p.slug
 WHEN 'vereniging/fanfare' THEN 'Algemeen'
 WHEN 'vereniging/dirigent-fanfare' THEN 'Dirigent fanfare-orkest'
 WHEN 'vereniging/slagwerkgroep' THEN 'Algemeen'
 WHEN 'vereniging/dirigent-slagwerkgroep' THEN 'Dirigent slagwerkgroep'
 WHEN 'vereniging/bestuur' THEN 'Bestuur'
 WHEN 'vereniging/club-van-100' THEN 'Club van 100'
 WHEN 'vereniging/historie' THEN 'Historie'
 ELSE m.label END,
 m.sort_order=CASE p.slug
 WHEN 'vereniging/fanfare' THEN 1
 WHEN 'vereniging/dirigent-fanfare' THEN 2
 WHEN 'vereniging/slagwerkgroep' THEN 1
 WHEN 'vereniging/dirigent-slagwerkgroep' THEN 2
 WHEN 'vereniging/bestuur' THEN 1
 WHEN 'vereniging/club-van-100' THEN 2
 WHEN 'vereniging/historie' THEN 3
 ELSE m.sort_order END,
 m.is_active=TRUE
WHERE p.slug IN ('vereniging/fanfare','vereniging/dirigent-fanfare','vereniging/slagwerkgroep','vereniging/dirigent-slagwerkgroep','vereniging/bestuur','vereniging/club-van-100','vereniging/historie');
