---
description: Anleitung zum Wechsel von anderen SMF-Portalen zu Light Portal
---

# Zu Light Portal wechseln

Der Wechsel zu einem neuen Portal ist ein wichtiger Schritt. Diese Anleitung hilft Ihnen, Inhalte aus anderen SMF-Portalen zu Light Portal zu übertragen.

## Vorbereitung

### Datensicherung

Erstellen Sie vor der Migration eine vollständige Sicherung.

- Datenbank des Forums
- Dateien des Forums (`Themes`, `Sources`)

:::warning Warnung

Testen Sie die Migration zuerst auf einem lokalen Server oder einer Testinstallation, bevor Sie sie im laufenden Forum ausführen.

:::

### Vorhandene Inhalte prüfen

Listen Sie auf, was übertragen werden soll.

- Blöcke
- Seiten
- Kategorien

:::info Hinweis

TinyPortal und EhPortal unterstützen den Import von benutzerdefinierten BBCode-, HTML- und PHP-Blöcken. Der ezPortal-Importer übernimmt HTML- und PHP-Blöcke sowie Seiten als HTML. Legen Sie nicht unterstützte Blöcke in Light Portal neu an.

:::

### Bisheriges Portal entfernen

Lassen Sie die Tabellen des bisherigen Portals in der Datenbank. Sie werden für den Import benötigt.

## Migration von TinyPortal

1. Installieren und aktivieren Sie das Plugin TinyPortalMigration.
2. Öffnen Sie **Blöcke**, **Seiten** oder **Kategorien** und wählen Sie **Aus TinyPortal importieren**.

## Migration von EhPortal (SimplePortal)

1. Installieren und aktivieren Sie das Plugin EhPortalMigration.
2. Öffnen Sie **Blöcke**, **Seiten** oder **Kategorien** und wählen Sie **Aus EhPortal importieren**.

## Migration von ezPortal

1. Installieren und aktivieren Sie das Plugin EzPortalMigration.
2. Öffnen Sie **Blöcke** oder **Seiten** und wählen Sie **Aus ezPortal importieren**.

## Weitere Hilfe

Bei Schwierigkeiten mit der Migration helfen diese Schritte.

1. Suchen Sie im [Supportforum](https://www.simplemachines.org/community/index.php?topic=572393.0) nach einer Lösung.
2. Erstellen Sie einen Beitrag, in dem Sie das Problem beschreiben.
3. Fügen Sie Bildschirmfotos und Fehlerprotokolle bei.

Alternativ können Sie direkt auf dieser Seite kommentieren.
