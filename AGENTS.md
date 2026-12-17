# Repository instructions for AI agents and contributors

## Verplichte ontwerpguardrail
Voor iedere wijziging aan de gebruikersinterface moet je eerst `docs/design-system.md` lezen en de daarin beschreven regels volgen. Dit is een harde acceptatievoorwaarde, geen vrijblijvende stijladvies.

- Gebruik de startpagina als visuele referentie.
- Hergebruik gedeelde header, navigatie, templates, CSS-tokens en componenten.
- Houd menu, typografie, kleuren, contentbreedte, buitenmarges, spacing en responsive gedrag sitebreed gelijk.
- Maak geen pagina-specifieke stijl of navigatie als de bestaande gedeelde oplossing kan worden gebruikt.
- Controleer bij een gedeelde component ook de andere pagina's die deze component gebruiken.
- Controleer desktop, tablet en mobiel en rapporteer de gecontroleerde pagina's in de pull request.
- Een afwijking mag alleen met expliciete opdracht of aantoonbare functionele noodzaak; motiveer en documenteer deze.
- Werk niet om een visuele test heen en claim geen testresultaat dat niet daadwerkelijk is uitgevoerd.

## Werkwijze
- Houd wijzigingen binnen de afgesproken branch- en releasewerkwijze uit `README.md`.
- TEST is de validatieomgeving. Productie mag nooit worden bijgewerkt zonder expliciete toestemming.
- Werk documentatie bij wanneer architectuur, functionaliteit, ontwerpstandaard of deploymentproces verandert.
