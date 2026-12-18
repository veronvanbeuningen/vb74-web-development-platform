-- Update public Eendracht history and ensemble descriptions with the supplied historical information.
-- Apply after migration 015.

UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht'
SET p.title='Meer dan een eeuw muziek in Afferden.',
    p.eyebrow='ONS VERHAAL SINDS 1908',
    p.intro='Van de oprichting van de fanfare in 1908 tot de huidige fanfare en Drumcombinatie Afferden–Puiflijk: ontdek de geschiedenis van Eendracht.',
    p.body_text='Muziekvereniging Eendracht werd in 1908 opgericht. De fanfare en de slagwerkgroep hebben sindsdien ieder hun eigen ontwikkeling doorgemaakt en vormen samen de vereniging van vandaag.',
    p.is_published=TRUE
WHERE p.slug='vereniging/historie';

UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht'
SET p.intro='Sinds 1908 brengt het fanfareorkest van Eendracht Afferden muzikanten samen.',
    p.body_text='Fanfare Eendracht werd in 1908 opgericht en groeide uit tot een orkest van circa 45 musici. Het orkest komt momenteel uit in de tweede divisie. Onder leiding van dirigent Rens van Leeuwen werkt de fanfare aan een gevarieerd repertoire en bereidt zij zich voor op concerten, optredens en bijzondere gelegenheden. In 2000 werd Eendracht Nederlands kampioen en in 2003 promoveerde het orkest naar de Eerste divisie. Plezier, ontwikkeling en samenspel staan centraal.',
    p.is_published=TRUE
WHERE p.slug='vereniging/fanfare';

UPDATE content_pages p
JOIN organizations o ON o.id=p.organization_id AND o.code='eendracht'
SET p.intro='De Drumcombinatie Afferden–Puiflijk (DCAP) is de slagwerkgroep van Eendracht en komt uit in de Eredivisie.',
    p.body_text='De geschiedenis van de slagwerkgroep gaat terug tot de drumband D.E.S., opgericht in 1959. Na een herstart in 1966 ontstond in 1997 uit de samenwerking met K.N.A. uit Puiflijk de huidige Drumcombinatie Afferden–Puiflijk (DCAP). De combinatie bestaat uit 15 slagwerkers en staat sinds 20 november 2013 onder leiding van dirigent Melvin Puijn. DCAP komt uit in de Eredivisie en brengt ritme, energie en dynamiek in Eendracht.',
    p.is_published=TRUE
WHERE p.slug='vereniging/slagwerkgroep';
