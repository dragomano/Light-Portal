---
description: Handleiding voor migratie van andere SMF-portals naar Light Portal
---

# Migreren naar Light Portal

Overstappen op een nieuw portaal is een belangrijke stap. In deze handleiding lees je hoe je inhoud van andere SMF-portals overzet naar Light Portal.

## Voorbereiding

### Back-up

Maak vóór de migratie een volledige back-up.

- Forumdatabase
- Forumbestanden (`Themes` en `Sources`)

:::warning Waarschuwing

Test de migratie op een lokale server of testsite voordat je het liveforum migreert.

:::

### Bestaande inhoud inventariseren

Maak een lijst van de onderdelen die je wilt overzetten.

- Blokken
- Pagina’s
- Categorieën

:::info Opmerking

TinyPortal en EhPortal ondersteunen het importeren van aangepaste BBCode-, HTML- en PHP-blokken. De importfunctie voor ezPortal ondersteunt HTML- en PHP-blokken en importeert pagina’s als HTML. Maak overige blokken opnieuw in Light Portal.

:::

### Het vorige portal verwijderen

Laat de tabellen van het vorige portal in de database staan. Ze zijn nodig voor de import.

## Migreren van TinyPortal

1. Installeer en activeer de plugin TinyPortalMigration.
2. Open **Blokken**, **Pagina’s** of **Categorieën** en kies **Importeren uit TinyPortal**.

## Migreren van EhPortal (SimplePortal)

1. Installeer en activeer de plugin EhPortalMigration.
2. Open **Blokken**, **Pagina’s** of **Categorieën** en kies **Importeren uit EhPortal**.

## Migreren van ezPortal

1. Installeer en activeer de plugin EzPortalMigration.
2. Ga naar **Blokken** of **Pagina’s** en kies **Importeren uit ezPortal**.

## Meer hulp

Volg bij problemen met de migratie deze stappen.

1. Zoek een oplossing op het [ondersteuningsforum](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Plaats een nieuw bericht waarin je het probleem beschrijft.
3. Voeg schermafbeeldingen en foutlogboeken toe.

Je kunt ook op deze pagina reageren.
