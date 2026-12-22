---
description: Vodnik za selitev z drugih portalov SMF na Light Portal
---

# Selitev na Light Portal

Prehod na nov portal je pomemben korak. V tem vodniku izveš, kako preneseš vsebino drugih portalov SMF na Light Portal.

## Priprava

### Varnostna kopija

Pred selitvijo pripravi popolno varnostno kopijo.

- Podatkovna baza foruma
- Datoteke foruma (`Themes` in `Sources`)

:::warning Opozorilo

Selitev preizkusi na krajevnem strežniku ali testnem spletišču, preden jo izvedeš na delujočem forumu.

:::

### Pregled trenutne vsebine

Pripravi seznam vsebine, ki jo želiš prenesti.

- Bloki
- Strani
- Kategorije

:::info Opomba

TinyPortal in EhPortal podpirata uvoz prilagojenih blokov BBCode, HTML in PHP. Uvoznik ezPortal podpira bloke HTML in PHP, strani pa uvozi kot HTML. Nepodprte bloke znova ustvari v Light Portal.

:::

### Odstranitev prejšnjega portala

Tabele prejšnjega portala ohrani v podatkovni bazi, ker so potrebne za uvoz.

## Selitev iz TinyPortal

1. Namesti in omogoči vtičnik TinyPortalMigration.
2. Odpri **Bloki**, **Strani** ali **Kategorije** in izberi **Uvozi iz TinyPortal**.

## Selitev iz EhPortal (SimplePortal)

1. Namesti in omogoči vtičnik EhPortalMigration.
2. Odpri **Bloki**, **Strani** ali **Kategorije** in izberi **Uvozi iz EhPortal**.

## Selitev iz ezPortal

1. Namesti in omogoči vtičnik EzPortalMigration.
2. Odpri **Bloki** ali **Strani** in izberi **Uvozi iz ezPortal**.

## Dodatna pomoč

Če se med selitvijo pojavijo težave, upoštevaj te korake.

1. Poišči rešitev na [forumu za podporo](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Ustvari novo objavo in opiši težavo.
3. Priloži posnetke zaslona in dnevnike napak.

Uporabiš lahko tudi komentarje na tej strani.
