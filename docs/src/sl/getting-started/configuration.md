---
description: Kratek povzetek razpoložljivih nastavitev portala
order: 3
outline: [ 2, 3 ]
---

# Nastavitve portala

Uporabi hiter dostop preko elementa v glavnem meniju foruma ali ustreznega razdelka v administratorskem panelu za odpiranje nastavitev portala.

Vsake razpoložljive nastavitve ne bomo podrobno opisali, omenili bomo samo najpomembnejše.

## Splošne nastavitve

V tem razdelku lahko popolnoma prilagodiš začetno stran portala, omogočiš samostojni način in spremeniš dovoljenja uporabnikov za dostop do elementov portala.

### Nastavitve za začetno stran in članke {#settings-for-the-front-page-and-articles}

Za spremembo vsebine začetne strani portala izberi ustrezen način "začetna stran portala":

- Onemogočeno
- Določena stran (prikazana bo samo izbrana stran)
- Vse strani iz izbranih kategorij
- Izbrane strani
- Vse teme iz izbranih desk
- Izbrane teme
- Izbrane deske

### Samostojni način

V tem načinu lahko določiš lastno začetno stran in iz glavnega menija odstraniš nepotrebne možnosti, na primer seznam članov ali koledar. Za primer si oglej `portal.php` v korenski mapi foruma.

### Dovoljenja

Določi, kdo lahko dostopa do blokov in strani portala ter kaj lahko z njimi počne.

## Strani in bloki

V tem razdelku lahko spremeniš splošne nastavitve strani in blokov, ki se uporabljajo tako pri njihovem ustvarjanju kot tudi pri njihovem prikazu.

## Plošče

V tem razdelku lahko spremeniš nekatere nastavitve obstoječih portalnih plošč in prilagodiš smer blokov v teh ploščah.

![Plošče portala](panels.png)

## Razno

V tem delu lahko spremeniš različne dodatne nastavitve portala, ki so lahko koristne za razvijalce predlog in vtičnikov.

### Združljivostni način

- Spremeni parameter `action`, če želiš Light Portal uporabljati skupaj s podobnimi razširitvami. Začetna stran se bo odprla na navedenem naslovu.
- Tako kot pri parametru `action` lahko spremeniš parameter `page`, da se strani portala odpirajo na drugih naslovih URL.

### Vzdrževanje

- Tedenska optimizacija portalnih tabel - omogoči to možnost, da se enkrat na teden izbrišejo vrstice s praznimi vrednostmi v tabelah portala v podatkovni bazi in da se tabele optimizirajo.
