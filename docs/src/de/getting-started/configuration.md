---
description: Eine kurze Zusammenfassung der verfügbaren Portaleinstellungen
order: 3
outline: [ 2, 3 ]
---

# Portaleinstellungen

Benutzen Sie den Schnellzugriff über den Eintrag im Hauptmenü des Forums oder den entsprechenden Abschnitt im Administrationsbereich, um die Portaleinstellungen zu öffnen.

Wir werden nicht im Detail jedes der verfügbaren Einstellungen beschreiben, wir werden nur die wichtigsten nennen.

## Allgemeine Einstellungen

Hier können Sie die Startseite anpassen, den eigenständigen Modus einschalten und die Zugriffsrechte für Portalelemente festlegen.

### Einstellungen für Startseite und Artikel {#settings-for-the-front-page-and-articles}

Wählen Sie für den Inhalt der Startseite den gewünschten Modus in der Einstellung für die Portal-Startseite.

- Deaktiviert
- Spezifische Seite (nur die ausgewählte Seite wird angezeigt)
- Alle Seiten aus ausgewählten Kategorien
- Ausgewählte Seiten
- Alle Themen aus ausgewählten Boards
- Ausgewählte Themen
- Ausgewählte Boards

### Autonomer Modus

In diesem Modus können Sie eine eigene Startseite festlegen und nicht benötigte Einträge wie die Mitgliederliste oder den Kalender aus dem Hauptmenü entfernen. Als Beispiel dient `portal.php` im Stammverzeichnis des Forums.

### Berechtigungen

Legen Sie fest, wer auf Portalblöcke und -seiten zugreifen darf und welche Aktionen erlaubt sind.

## Seiten und Blöcke

In diesem Abschnitt können Sie die allgemeinen Einstellungen von Seiten und Blöcken ändern, die verwendet werden, wenn diese erzeugt oder angezeigt werden.

## Paneles

In diesem Abschnitt können Sie einige der Einstellungen für existierende Portal-Felder ändern und die Richtung der Blöcke in diesen Feldern an Ihre Bedürfnisse anpassen.

![Portalpanels](panels.png)

## Sonstiges

Ihn diesem Abschnitt können Sie diverse zusätzliche Einstellungen des Portals anpassen, die bei der Entwicklung von Vorlagen und Plugins nützlich sein können.

### Kompatibilitätsmodus

- Ändern Sie den Parameter `action`, um Light Portal zusammen mit ähnlichen Modifikationen zu verwenden. Die Startseite wird dann unter der angegebenen Adresse geöffnet.
- Ändern Sie den Parameter `page` analog zu `action`, damit Portalseiten unter anderen URLs erreichbar sind.

### Wartung

- Wöchentliche Optimierung der Portaltabellen – aktivieren Sie diese Option, damit einmal pro Woche Zeilen mit leeren Werten aus den Datenbanktabellen des Portals entfernt und die Tabellen optimiert werden.
