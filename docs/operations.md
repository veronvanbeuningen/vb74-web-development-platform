# Operationele releaseprocedure

Deze procedure geldt voor Eendracht Digitaal. De repository bevat een maatwerk-PHP-applicatie; WordPress-instructies zijn niet van toepassing.

## 1. Wijziging voorbereiden
1. Maak een feature- of fixbranch vanaf de actuele `develop`.
2. Lees `AGENTS.md`. Bij UI-wijzigingen is `docs/design-system.md` verplicht.
3. Implementeer de wijziging en werk relevante documentatie bij.
4. Voer projectchecks uit en noteer exact welke tests zijn uitgevoerd.

## 2. Pull request en TEST
1. Open een pull request naar `develop`.
2. Controleer de volledige diff, eventuele SQL-migraties en de bijgewerkte documentatie.
3. Merge volgens de afgesproken repositorywerkwijze.
4. Een push naar `develop` start **Test and deploy TEST**.
5. Wacht tot de workflowrun `completed` is met conclusie `success`. Een merge alleen bewijst niet dat deployment is geslaagd.
6. Test de gewijzigde functionaliteit op [TEST](http://test.vb74.nl), inclusief relevante desktop-, tablet- en mobiele weergaven.
7. Voer noodzakelijke SQL-migraties apart uit, uitsluitend na controle van de databaseschema-status en een passende back-up. De deployment voert geen migraties uit.

## 3. Productievrijgave
Productie wordt nooit bijgewerkt door een merge naar `develop`.

1. Accepteer de exacte release op TEST.
2. Open GitHub Actions en start **Deploy production**.
3. Vul het ID van de geslaagde TEST-run en de exacte commit-SHA van die run in.
4. Laat een bevoegde reviewer de beschermde GitHub Environment `production` goedkeuren.
5. Controleer de deploymentrun en voer de afgesproken productiesmoketest/acceptatietest uit.
6. Leg commit, run-ID, eventuele migraties, acceptatie en vrijgave vast.

De productieworkflow downloadt het artifact van de geselecteerde TEST-run; bouw niet opnieuw vanaf een andere branch of commit.

## 4. Database en rollback
- Databasewijzigingen zijn afzonderlijk van code-deployment.
- Maak vóór risicovolle migraties een bruikbare databaseback-up.
- Een code-rollback draait een databaseschemawijziging niet automatisch terug.
- Controleer vóór rollback of de oudere codeversie compatibel is met de actuele database.
- Herstel database en uploads volgens [IT Continuïteit en Disaster Recovery](it-continuity-disaster-recovery.md).

## 5. Registratie
Noteer per release minimaal:
- PR en merge-commit;
- TEST-workflowrun en conclusie;
- uitgevoerde functionele tests en gecontroleerde viewports;
- eventuele migratienummers en uitvoeringsstatus per omgeving;
- productierun en expliciete goedkeuring, indien van toepassing;
- openstaande bevindingen.

Productie blijft ongemoeid tenzij de gebruiker expliciet om een productierelease vraagt en de vereiste vrijgave uitvoert.
