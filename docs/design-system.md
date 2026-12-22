# Design system & UI-consistentie

## Status en doel
Dit document is de verplichte ontwerpstandaard voor Eendracht Digitaal. Het voorkomt dat pagina's los van elkaar worden vormgegeven. De bestaande startpagina en de gedeelde site-header zijn het uitgangspunt voor de visuele identiteit.

**Hoofdregel:** alle pagina's gebruiken dezelfde visuele taal en gedeelde bouwstenen. Een afwijking is alleen toegestaan wanneer de gebruiker daar expliciet om vraagt of wanneer een aantoonbare functionele reden bestaat. Leg zo'n afwijking vast.

## 1. Visuele bron van waarheid
- Behandel de bestaande startpagina als referentie voor de algemene paginabreedte, horizontale uitlijning, buitenmarges, verticale ritmiek, header, footer en responsive gedrag.
- Hergebruik bestaande CSS-variabelen, stylesheets, componenten en templates. Zoek eerst naar bestaande implementaties voordat je nieuwe stijlen toevoegt.
- Introduceer geen tweede, concurrerend kleurenpalet, typografiesysteem, spacing-systeem of componentstijl.
- Als een bestaande pagina afwijkt, trek die gelijk met de referentie in plaats van de afwijking te kopiëren.

## 2. Verplichte consistentie
### Navigatie
- Iedere reguliere publieke pagina gebruikt dezelfde gedeelde header, logo/branding, menuvolgorde, dropdowns, actieve status, CTA en mobiele navigatie.
- Menu-items en links mogen alleen verschillen als de gebruikerservaring of toegangsrechten dat noodzakelijk maken.
- Bouw geen eigen pagina-specifieke navigatie.

### Layout en spacing
- Gebruik dezelfde centrale contentbreedte en horizontale paginaranden als de startpagina.
- Gebruik dezelfde container- en gutterlogica op desktop, tablet en mobiel.
- Houd consistente verticale afstanden tussen header, paginatitel, contentsecties en footer.
- Vermijd pagina-specifieke max-widths en marges zonder expliciete ontwerpreden.

### Typografie en kleur
- Gebruik de bestaande fontfamilies, gewichten, schaal en heading-hiërarchie.
- Gebruik uitsluitend het bestaande kleurpalet en de vastgelegde rollen voor achtergrond, tekst, accenten, randen en interactiestatussen.
- Links, knoppen, labels, meldingen en focus-/hoverstatussen volgen de bestaande patronen.

### Componenten en interactie
- Hergebruik bestaande knoppen, kaarten, formulieren, meldingen, tabellen, navigatie-elementen en andere componenten.
- Nieuwe componenten moeten visueel aansluiten en waar mogelijk generiek/herbruikbaar zijn.
- Houd radius, borders, schaduwen, iconen, hover/focus states en interactiegedrag consistent.
- Voorkom inline styles of lokale CSS-overrides wanneer een gedeelde stijl de juiste oplossing is.

### Responsive en toegankelijkheid
- Controleer desktop, tablet en mobiel; geen horizontale overflow of verborgen essentiële navigatie.
- Behoud toetsenbordbediening, zichtbare focus, voldoende contrast en semantische HTML.
- Mobiele menu's en componenten volgen dezelfde interactiepatronen als de rest van de site.
- Op mobiel staan de socialmedia-iconen direct onder de laatste menuoptie in het uitklapmenu; ze worden niet met een automatische flexmarge naar de onderkant van het scherm geduwd.

## 3. Werkwijze voor iedere wijziging
1. Bekijk de startpagina en minimaal één bestaande pagina met vergelijkbare functionaliteit.
2. Identificeer bestaande templates, CSS, componenten en tokens die hergebruikt kunnen worden.
3. Implementeer de wijziging met gedeelde bouwstenen; dupliceer geen complete header of stijlregels als een gedeelde oplossing mogelijk is.
4. Controleer alle relevante pagina's op dezelfde header, menuvolgorde, contentbreedte, buitenranden, typografie, kleuren en spacing.
5. Controleer desktop, tablet en mobiel.
6. Voer de relevante tests en browser-/smoketests uit. Controleer ook regressies op pagina's die dezelfde componenten gebruiken.
7. Beschrijf in de pull request welke pagina's en viewports zijn gecontroleerd. Vermeld expliciet iedere bewuste afwijking.

## 4. Definition of Done
Een wijziging is niet klaar zolang:
- [ ] De gedeelde header en navigatie gelijk zijn aan de afgesproken sitebrede standaard.
- [ ] Contentbreedte, buitenranden en uitlijning overeenkomen met de startpagina.
- [ ] Typografie, kleuren, spacing en componenten bestaande stijlen hergebruiken.
- [ ] Desktop-, tablet- en mobiele weergave zijn gecontroleerd.
- [ ] Gedeelde componenten geen ongewenste regressies op andere pagina's veroorzaken.
- [ ] Relevante lint-, test- en smoketests slagen.
- [ ] De pull request de gecontroleerde pagina's/viewports en eventuele afwijkingen vermeldt.

## 5. Afwijkingen en wijzigingen aan het systeem
- Een afwijking is nooit stilzwijgend: beschrijf waarom deze nodig is en beperk de afwijking tot het noodzakelijke.
- Een wijziging van de algemene stijl moet bewust en sitebreed worden doorgevoerd; pas niet één pagina aan als daarmee inconsistentie ontstaat.
- Werk dit document bij wanneer de ontwerpstandaard bewust verandert.
- Deze regels gelden voor alle publieke pagina's en nieuwe onderdelen van Eendracht Digitaal, waaronder concertkaarten en acties.
