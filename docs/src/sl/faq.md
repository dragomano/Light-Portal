---
title: Pogosta vprašanja
description: Pogosta vprašanja — Light Portal
---

# Pogosta vprašanja

Tukaj najdeš odgovore na pogosta vprašanja o Light Portal.

## Splošna vprašanja

### Katere različice SMF so podprte?

Glej [Namestitev](./getting-started/installation.md).

### Kje lahko prenesem Light Portal?

Glej [Namestitev](./getting-started/installation.md).

---

## Namestitev in nastavitve

### Kako namestim Light Portal?

Glej [Namestitev](./getting-started/installation.md).

### Kako nastavim portal kot začetno stran?

Glej [Nastavitve portala](./getting-started/configuration.md#settings-for-the-front-page-and-articles).

### Ali lahko Light Portal uporabljam skupaj z drugim portalom?

Lahko preizkusiš oba portala hkrati.

1. Namesti Light Portal in obdrži prejšnji portal.
2. V **Nastavitve → Razno** parametroma `action` in `page` določi drugačni vrednosti kot na drugem portalu.

---

## Strani

### Kako ustvarim novo stran?

Glej [Dodaj stran](./pages/create-new.md).

### Kako nastavim SEO strani?

Glej [Zavihek SEO](./pages/create-new.md#seo-tab).

### Kaj so kategorije in oznake?

Glej [Slovar](./glossary.md).

Kategorije ustvariš v **Portal → Kategorije**, oznake pa v **Portal → Oznake**.

---

## Bloki

### Kako dodam blok?

Glej [Dodaj blok](./blocks/create-new.md).

### Kako spremenim vrstni red blokov?

V upravljanju blokov povleci bloke na želena mesta.

### Ali lahko uporabim JavaScript v blokih?

Da, uporabi blok HTML.

:::warning Opozorilo

Zunanji skripti lahko upočasnijo nalaganje strani ali povzročijo varnostne ranljivosti.

:::

---

## Vtičniki

### Kaj so vtičniki?

Vtičniki razširijo Light Portal z vrstami blokov, integracijami z drugimi razširitvami in dodatnimi funkcijami.

Glej [Upravljanje vtičnikov](./plugins/manage.md).

### Kako namestim dodaten vtičnik?

Glej [Namestitev dodatnih vtičnikov](./plugins/manage.md#installing-additional-plugins).

---

## Videz in teme

### Kako spremenim videz portala?

Light Portal uporablja isto temo kot forum. Razporeditev začetne strani lahko prilagodiš.

1. Ustvari `portal_custom.css` v `Themes/default/css`.
2. Ustvari postavitev začetne strani v `Themes/default/portal_layouts`.

Glej [Ustvari postavitve po meri](./how-to/create-layout.md).

---

## Odpravljanje težav

### Stran se ne prikaže

Preveri naslednje.

1. Stanje strani (omogočena ali onemogočena)
2. URL in identifikator strani
3. Vidnost na zavihku za dostop in postavitev strani

### Blok se ne prikaže

Preveri naslednje.

1. Ali je blok omogočen
2. Na kateri plošči je blok
3. Vidnost na zavihku za dostop in postavitev bloka

### Napake po posodobitvi

1. Preveri, ali so bili Light Portal in nameščeni vtičniki [posodobljeni skupaj](./getting-started/updating.md).
2. Počisti predpomnilnik foruma in brskalnika.

### Kje so dnevniki napak?

Light Portal uporablja običajne dnevnike SMF. Razhroščevanje lahko omogočiš v nastavitvah portala.

---

## Razvoj

### Kako ustvarim svoj vtičnik?

Glej [Dodaj vtičnik](./plugins/create-new.md).

### Kje je dokumentacija kavljev?

Glej [Kavlji portala](./plugins/all-hooks.md).

---

## Potrebuješ pomoč?

Če nisi našel odgovora, upoštevaj te korake.

1. Poišči rešitev na [forumu za podporo](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Ustvari novo objavo in opiši težavo.
3. Priloži posnetke zaslona in dnevnike napak.

Uporabiš lahko tudi komentarje na tej strani.
