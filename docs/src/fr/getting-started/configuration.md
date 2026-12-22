---
description: Un bref résumé des paramètres du portail disponible
order: 3
outline: [ 2, 3 ]
---

# Paramètres du portail

Utilisez l'accès rapide via l'élément dans le menu principal du forum ou la section correspondante dans le panneau d'administration pour ouvrir les paramètres du portail.

Nous ne décrirons pas en détail chacun des paramètres disponibles, nous ne mentionnerons que les plus importants.

## Paramètres généraux

Ici, vous pouvez personnaliser l’accueil du portail, activer le mode autonome et régler les droits d’accès aux éléments du portail.

### Paramètres de la page d’accueil et des articles {#settings-for-the-front-page-and-articles}

Pour changer le contenu de l’accueil, sélectionnez le mode voulu dans le paramètre de la page d’accueil du portail.

- Désactivée
- Page spécifiée (seule la page sélectionnée sera affichée)
- Toutes les pages des catégories sélectionnées
- Pages sélectionnées
- Tous les sujets des tableaux sélectionnés
- Sujets sélectionnés
- Sections sélectionnées

### Mode autonome

Ce mode vous permet de définir votre propre page d’accueil et de retirer du menu principal les éléments inutiles, comme la liste des membres ou le calendrier. Consultez par exemple `portal.php` à la racine du forum.

### Permissions

Définissez qui peut accéder aux blocs et aux pages du portail et quelles actions ces personnes peuvent effectuer.

## Pages et blocs

Dans cette section, vous pouvez modifier les paramètres généraux des pages et des blocs utilisés lors de leur création et de leur affichage.

## Panneaux

Dans cette section, vous pouvez modifier certains des paramètres des panneaux de portail existants et personnaliser la direction des blocs dans ces panneaux.

![Panneaux du portail](panels.png)

## Divers

Dans cette section, vous pouvez modifier divers paramètres auxiliaires du portail, ce qui peut être utile pour les développeurs de modèles et de plugins.

### Mode de compatibilité

- Modifiez le paramètre `action` pour utiliser Light Portal avec d’autres extensions similaires. La page d’accueil s’ouvrira à l’adresse indiquée.
- Comme pour `action`, modifiez le paramètre `page` pour que les pages du portail s’ouvrent à des URL différentes.

### Entretien

- Optimisation hebdomadaire des tables de portails - activez cette option pour qu'une fois par semaine, les lignes avec des valeurs vides dans les tables de portails dans la base de données soient supprimées et les tables seront optimisées.
