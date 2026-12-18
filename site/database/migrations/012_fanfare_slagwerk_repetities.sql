-- Consolidate conductor information on the ensemble pages and add rehearsal links.
UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht' AND o.is_active=1
SET p.title='Samen muziek maken in de fanfare.',
    p.eyebrow='HET FANFAREORKEST',
    p.intro='Een fanfare is een orkest waarin koperblazers, saxofoons en slagwerk samen zorgen voor een veelzijdige en herkenbare klank.',
    p.body_text='Een fanfare bestaat uit verschillende instrumentgroepen. De koperblazers – zoals bugels, trompetten, hoorns, baritons, trombones en bassen – vormen samen met de saxofoons en de slagwerkers het orkest. Iedere groep heeft een eigen klank en rol; juist in het samenspel ontstaat de rijke fanfareklank.\n\nEendracht Afferden combineert traditionele optredens tijdens Koningsdag en Carnaval met een meerjarenprogramma. Daarin wisselen themaconcerten en bijzondere projecten elkaar af. Denk aan een Dinner Show, Maestro, een uitwisselingsconcert en een Kerstconcert. Eens in de vier jaar neemt het orkest deel aan een concours.\n\nEen vaste traditie is het jaarlijkse Lindeboomconcert, onder de lindeboom op ’t Hoog in Afferden. Het muzikale seizoen sluiten we traditioneel af met een buitenconcert ergens in een wijk in de gemeente. Zo laten we op verschillende plekken horen waar Eendracht voor staat: samen muziek maken en mensen bij elkaar brengen.'
WHERE p.slug='vereniging/fanfare';
UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht' AND o.is_active=1
SET p.title='Ritme, energie en samenspel.',
    p.eyebrow='DE SLAGWERKGROEP',
    p.intro='De slagwerkgroep van Eendracht brengt ritme, energie en dynamiek in de vereniging.',
    p.body_text='In de slagwerkgroep draait het om timing, samenspel en plezier. Van ritmische basis tot melodisch slagwerk: samen maken de muzikanten muziek die je niet alleen hoort, maar ook voelt. De groep treedt op tijdens concerten en andere activiteiten van Eendracht en laat graag zien hoe veelzijdig slagwerk kan zijn.'
WHERE p.slug='vereniging/slagwerkgroep';

-- The conductors remain editable CMS records, but are presented within their ensemble pages.
UPDATE content_menu_items m
JOIN content_pages p ON p.id=m.page_id
SET m.is_active=FALSE
WHERE p.slug IN ('vereniging/dirigent-fanfare','vereniging/dirigent-slagwerkgroep');

-- Rehearsals are submenu links that point to the rehearsal section on the ensemble page.
INSERT INTO content_menu_items (organization_id,page_id,parent_label,label,sort_order,is_active)
SELECT p.organization_id,p.id,
       CASE p.slug WHEN 'vereniging/fanfare' THEN 'Fanfare' ELSE 'Slagwerk' END,
       'Repetities',1,TRUE
FROM content_pages p
WHERE p.slug IN ('vereniging/fanfare','vereniging/slagwerkgroep')
ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=VALUES(is_active);

UPDATE content_menu_items m
JOIN content_pages p ON p.id=m.page_id
SET m.parent_label='Vereniging',m.label=CASE p.slug WHEN 'vereniging/fanfare' THEN 'Fanfare' ELSE 'Slagwerk' END,m.sort_order=CASE p.slug WHEN 'vereniging/fanfare' THEN 2 ELSE 3 END,m.is_active=TRUE
WHERE p.slug IN ('vereniging/fanfare','vereniging/slagwerkgroep');
