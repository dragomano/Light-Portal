---
description: Guide de migration vers Light Portal depuis d’autres portails SMF
---

# Migrer vers Light Portal

Passer à un nouveau portail est une étape importante. Ce guide explique comment transférer vos contenus depuis d’autres portails SMF vers Light Portal.

## Préparation

### Sauvegarde

Avant la migration, faites une sauvegarde complète.

- Base de données du forum
- Fichiers du forum (`Themes` et `Sources`)

:::warning Avertissement

Testez la migration sur un serveur local ou sur un site de test avant de la lancer sur le forum en production.

:::

### Examiner le contenu actuel

Dressez la liste des éléments à migrer.

- Blocs
- Pages
- Catégories

:::info Note

TinyPortal et EhPortal prennent en charge l’importation de blocs personnalisés en BBCode, HTML et PHP. L’importateur ezPortal prend en charge les blocs HTML et PHP et importe les pages au format HTML. Recréez les autres blocs dans Light Portal.

:::

### Supprimer l’ancien portail

Conservez les tables de l’ancien portail dans la base de données. L’importation en a besoin.

## Migrer depuis TinyPortal

1. Installez et activez le plugin TinyPortalMigration.
2. Ouvrez **Blocs**, **Pages** ou **Catégories**, puis sélectionnez **Importer depuis TinyPortal**.

## Migrer depuis EhPortal (SimplePortal)

1. Installez et activez le plugin EhPortalMigration.
2. Ouvrez **Blocs**, **Pages** ou **Catégories**, puis sélectionnez **Importer depuis EhPortal**.

## Migrer depuis ezPortal

1. Installez et activez le plugin EzPortalMigration.
2. Ouvrez **Blocs** ou **Pages**, puis sélectionnez **Importer depuis ezPortal**.

## Aide supplémentaire

En cas de difficulté pendant la migration, suivez ces étapes.

1. Cherchez une solution sur le [forum d’assistance](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Créez un sujet décrivant le problème.
3. Joignez les captures d’écran et les journaux d’erreurs.

Vous pouvez aussi laisser un commentaire sur cette page.
