---
title: Veelgestelde vragen
description: Veelgestelde vragen — Light Portal
---

# Veelgestelde vragen

Hier vind je antwoorden op de meestgestelde vragen over Light Portal.

## Algemene vragen

### Welke SMF-versies worden ondersteund?

Zie [Installatie](./getting-started/installation.md).

### Waar kan ik Light Portal downloaden?

Zie [Installatie](./getting-started/installation.md).

---

## Installatie en configuratie

### Hoe installeer ik Light Portal?

Zie [Installatie](./getting-started/installation.md).

### Hoe maak ik het portal de startpagina?

Zie [Portalinstellingen](./getting-started/configuration.md#settings-for-the-front-page-and-articles).

### Kan ik Light Portal naast een ander portal gebruiken?

Je kunt proberen beide portals tegelijk te gebruiken.

1. Installeer Light Portal en laat het bestaande portal staan.
2. Ga naar **Instellingen → Overige** en geef `action` en `page` andere waarden dan in het andere portal.

---

## Pagina’s

### Hoe maak ik een pagina?

Zie [Pagina toevoegen](./pages/create-new.md).

### Hoe stel ik SEO voor pagina’s in?

Zie [Tabblad SEO](./pages/create-new.md#seo-tab).

### Wat zijn categorieën en tags?

Zie [Begrippenlijst](./glossary.md).

Maak categorieën aan onder **Portal → Categorieën** en tags onder **Portal → Tags**.

---

## Blokken

### Hoe voeg ik een blok toe?

Zie [Blok toevoegen](./blocks/create-new.md).

### Hoe wijzig ik de volgorde van blokken?

Sleep de blokken in blokbeheer naar de gewenste positie.

### Kan ik JavaScript gebruiken in blokken?

Ja, gebruik een HTML-blok.

:::warning Waarschuwing

Externe scripts kunnen het laden vertragen of beveiligingsproblemen veroorzaken.

:::

---

## Plugins

### Wat zijn plugins?

Plugins breiden Light Portal uit met bloktypen, integraties met andere modificaties en extra functies.

Zie [Plugins beheren](./plugins/manage.md).

### Hoe installeer ik een extra plugin?

Zie [Meer plugins installeren](./plugins/manage.md#installing-additional-plugins).

---

## Vormgeving en thema’s

### Hoe verander ik het uiterlijk van het portal?

Light Portal gebruikt het thema van het forum. Je kunt wel de indeling van de startpagina aanpassen.

1. Maak `portal_custom.css` in `Themes/default/css`.
2. Maak een eigen indeling in `Themes/default/portal_layouts`.

Zie [Eigen indelingen maken](./how-to/create-layout.md).

---

## Problemen oplossen

### Een pagina wordt niet weergegeven

Controleer het volgende.

1. De paginastatus (actief of uitgeschakeld)
2. De URL en slug
3. De zichtbaarheid bij toegang en plaatsing van de pagina

### Een blok wordt niet weergegeven

Controleer het volgende.

1. Of het blok actief is
2. Aan welk paneel het is toegewezen
3. De zichtbaarheid bij toegang en plaatsing van het blok

### Fouten na een update

1. Controleer of Light Portal en de geïnstalleerde plugins [samen zijn bijgewerkt](./getting-started/updating.md).
2. Wis de cache van het forum en van je browser.

### Waar staan de foutlogboeken?

Light Portal gebruikt de gebruikelijke SMF-logboeken. Je kunt de foutopsporingsmodus in de portalinstellingen inschakelen.

---

## Ontwikkeling

### Hoe maak ik een eigen plugin?

Zie [Plugin toevoegen](./plugins/create-new.md).

### Waar vind ik de documentatie van hooks?

Zie [Portalhooks](./plugins/all-hooks.md).

---

## Hulp nodig?

Als je geen antwoord hebt gevonden, volg dan deze stappen.

1. Zoek een oplossing op het [ondersteuningsforum](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Plaats een nieuw bericht waarin je het probleem beschrijft.
3. Voeg schermafbeeldingen en foutlogboeken toe.

Je kunt ook op deze pagina reageren.
