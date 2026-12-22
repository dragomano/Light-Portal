---
title: Häufig gestellte Fragen
description: Häufig gestellte Fragen — Light Portal
---

# Häufig gestellte Fragen

Hier finden Sie Antworten auf häufige Fragen zu Light Portal.

## Allgemeine Fragen

### Welche SMF-Versionen werden unterstützt?

Siehe [Installation](./getting-started/installation.md).

### Wo kann ich Light Portal herunterladen?

Siehe [Installation](./getting-started/installation.md).

---

## Installation und Einrichtung

### Wie installiere ich Light Portal?

Siehe [Installation](./getting-started/installation.md).

### Wie mache ich das Portal zur Startseite?

Siehe [Portaleinstellungen](./getting-started/configuration.md#settings-for-the-front-page-and-articles).

### Kann ich Light Portal zusammen mit einem anderen Portal verwenden?

Sie können den Betrieb beider Portale ausprobieren.

1. Installieren Sie Light Portal zusätzlich zum bisherigen Portal.
2. Öffnen Sie **Einstellungen → Sonstiges** und wählen Sie für `action` und `page` andere Werte als im bisherigen Portal.

---

## Seiten

### Wie erstelle ich eine Seite?

Siehe [Seite hinzufügen](./pages/create-new.md).

### Wie richte ich SEO für Seiten ein?

Siehe [SEO-Reiter](./pages/create-new.md#seo-tab).

### Was sind Kategorien und Tags?

Siehe [Glossar](./glossary.md).

Erstellen Sie Kategorien unter **Portal → Kategorien** und Tags unter **Portal → Tags**.

---

## Blöcke

### Wie füge ich einen Block hinzu?

Siehe [Block hinzufügen](./blocks/create-new.md).

### Wie ordne ich Blöcke neu an?

Ziehen Sie die Blöcke in der Blockverwaltung an die gewünschte Stelle.

### Kann ich JavaScript in Blöcken verwenden?

Ja, verwenden Sie einen HTML-Block.

:::warning Warnung

Externe Skripte können das Laden verlangsamen oder Sicherheitslücken verursachen.

:::

---

## Plugins

### Was sind Plugins?

Plugins erweitern Light Portal um Blocktypen, Anbindungen an andere Modifikationen und zusätzliche Funktionen.

Siehe [Plugins verwalten](./plugins/manage.md).

### Wie installiere ich weitere Plugins?

Siehe [Weitere Plugins installieren](./plugins/manage.md#installing-additional-plugins).

---

## Design und Themes

### Wie ändere ich das Aussehen des Portals?

Light Portal verwendet das Forum-Theme. Das Layout der Startseite lässt sich anpassen.

1. Erstellen Sie `portal_custom.css` in `Themes/default/css`.
2. Erstellen Sie ein eigenes Startseitenlayout in `Themes/default/portal_layouts`.

Siehe [Eigene Layouts erstellen](./how-to/create-layout.md).

---

## Fehlerbehebung

### Eine Seite wird nicht angezeigt

Prüfen Sie Folgendes.

1. Seitenstatus (aktiviert oder deaktiviert)
2. Korrekte URL und Slug
3. Sichtbarkeit im Reiter für Zugriff und Platzierung

### Ein Block wird nicht angezeigt

Prüfen Sie Folgendes.

1. Ist der Block aktiviert?
2. Welchem Panel ist er zugeordnet?
3. Sichtbarkeit im Reiter für Zugriff und Platzierung des Blocks

### Fehler nach der Aktualisierung

1. Prüfen Sie, ob Light Portal und die installierten Plugins [gemeinsam aktualisiert wurden](./getting-started/updating.md).
2. Leeren Sie den Cache des Forums und des Browsers.

### Wo sind die Fehlerprotokolle?

Light Portal verwendet die regulären SMF-Protokolle. Den Debugmodus können Sie in den Portaleinstellungen aktivieren.

---

## Entwicklung

### Wie erstelle ich ein eigenes Plugin?

Siehe [Plugin hinzufügen](./plugins/create-new.md).

### Wo sind die Hooks dokumentiert?

Siehe [Portal-Hooks](./plugins/all-hooks.md).

---

## Brauchen Sie Hilfe?

Wenn hier keine Antwort steht, gehen Sie wie folgt vor.

1. Suchen Sie im [Supportforum](https://www.simplemachines.org/community/index.php?topic=572393.0) nach einer Lösung.
2. Erstellen Sie einen Beitrag, in dem Sie das Problem beschreiben.
3. Fügen Sie Bildschirmfotos und Fehlerprotokolle bei.

Alternativ können Sie direkt auf dieser Seite kommentieren.
