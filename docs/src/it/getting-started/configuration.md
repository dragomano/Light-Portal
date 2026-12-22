---
description: Un breve riepilogo delle impostazioni del portale disponibili
order: 3
outline: [ 2, 3 ]
---

# Impostazioni Portale

Utilizza l'accesso rapido tramite la voce nel menu principale del forum o la sezione corrispondente nel pannello di amministrazione per aprire le impostazioni del portale.

Non verranno descritte nel dettaglio ciascuna delle impostazioni disponibili, verranno citate solo quelle più importanti.

## Impostazioni generali

In questa sezione è possibile personalizzare completamente il frontpage, abilitare la modalità standalone e modificare le autorizzazioni utenti per accedere agli elementi del portale.

### Impostazioni per frontpage e articoli {#settings-for-the-front-page-and-articles}

Per cambiare il contenuto della pagina iniziale, seleziona la modalità desiderata nell’impostazione della pagina iniziale del portale.

- Disabilitato
- Pagina specifica (verrà visualizzata solo la pagina selezionata)
- Tutte le pagine da una categoria selezionata
- Pagine selezionate
- Tutte le discussioni da sezioni selezionate
- Discussioni selezionate
- Sezioni selezionate

### Modalità Standalone

Questa è una modalità in cui puoi specificare la tua home page e rimuovere voci non necessarie dal menu principale (utenti, calendario, ecc.). Vedi ad esempio il file `portal.php` nella root del forum.

### Permessi

Definisci chi può accedere ai blocchi e alle pagine del portale e quali azioni può eseguire.

## Pagine e blocchi

In questa sezione puoi modificare le impostazioni generali delle pagine e dei blocchi utilizzati, sia in fase di creazione che in fase di visualizzazione.

## Pannelli

In questa sezione puoi modificare alcune impostazioni per i pannelli del portale e personalizzare la direzione dei blocchi.

![Pannelli del portale](panels.png)

## Varie

In questa sezione puoi modificare varie impostazioni ausiliarie del portale, che potrebbero essere utili agli sviluppatori di template e plugin.

### Modalità di compatibilità

- Modifica il parametro `action` per usare Light Portal insieme ad altre modifiche simili. La pagina iniziale si aprirà all’indirizzo indicato.
- Come per `action`, modifica il parametro `page` per aprire le pagine del portale a URL diversi.

### Manutenzione

- Ottimizzazione settimanale delle tabelle del portale - abilita questa opzione in modo che una volta alla settimana le righe con valori vuoti nelle tabelle del portale nel database vengano eliminate e le tabelle vengano ottimizzate.
