---
title: Questions fréquentes
description: Questions fréquentes — Light Portal
---

# Questions fréquentes

Voici les réponses aux questions les plus courantes sur Light Portal.

## Questions générales

### Quelles versions de SMF sont prises en charge ?

Consultez [Installation](./getting-started/installation.md).

### Où télécharger Light Portal ?

Consultez [Installation](./getting-started/installation.md).

---

## Installation et configuration

### Comment installer Light Portal ?

Consultez [Installation](./getting-started/installation.md).

### Comment définir le portail comme page d’accueil ?

Consultez [Paramètres du portail](./getting-started/configuration.md#settings-for-the-front-page-and-articles).

### Puis-je utiliser Light Portal avec un autre portail ?

Vous pouvez essayer de faire fonctionner les deux portails ensemble.

1. Installez Light Portal en conservant le portail existant.
2. Dans **Paramètres → Divers**, attribuez à `action` et `page` des valeurs différentes de celles de l’autre portail.

---

## Pages

### Comment créer une page ?

Consultez [Ajouter une page](./pages/create-new.md).

### Comment configurer le SEO des pages ?

Consultez [Onglet SEO](./pages/create-new.md#seo-tab).

### À quoi servent les catégories et les étiquettes ?

Consultez [Glossaire](./glossary.md).

Créez des catégories dans **Portail → Catégories** et des étiquettes dans **Portail → Étiquettes**.

---

## Blocs

### Comment ajouter un bloc ?

Consultez [Ajouter un bloc](./blocks/create-new.md).

### Comment réorganiser les blocs ?

Faites glisser les blocs dans l’ordre voulu dans la gestion des blocs.

### Puis-je utiliser JavaScript dans les blocs ?

Oui, utilisez un bloc HTML.

:::warning Avertissement

Les scripts externes peuvent ralentir le chargement ou introduire des failles de sécurité.

:::

---

## Plugins

### Que sont les plugins ?

Ils ajoutent des types de blocs, des intégrations avec d’autres extensions et de nouvelles fonctions à Light Portal.

Consultez [Gérer les plugins](./plugins/manage.md).

### Comment installer un plugin supplémentaire ?

Consultez [Installer des plugins supplémentaires](./plugins/manage.md#installing-additional-plugins).

---

## Apparence et thèmes

### Comment changer l’apparence du portail ?

Light Portal reprend le thème du forum. Vous pouvez modifier la mise en page de l’accueil.

1. Créez `portal_custom.css` dans `Themes/default/css`.
2. Créez une mise en page d’accueil dans `Themes/default/portal_layouts`.

Consultez [Créer des mises en page personnalisées](./how-to/create-layout.md).

---

## Dépannage

### Une page ne s’affiche pas

Vérifiez les éléments suivants.

1. L’état de la page (active ou inactive)
2. L’URL et le slug
3. La visibilité dans l’onglet d’accès et de placement

### Un bloc ne s’affiche pas

Vérifiez les éléments suivants.

1. L’état du bloc
2. Le panneau auquel il est affecté
3. La visibilité dans l’onglet d’accès et de placement du bloc

### Erreurs après la mise à jour

1. Vérifiez que Light Portal et les plugins installés ont été [mis à jour ensemble](./getting-started/updating.md).
2. Videz le cache du forum et celui du navigateur.

### Où trouver les journaux d’erreurs ?

Light Portal utilise les journaux classiques de SMF. Vous pouvez activer le mode de débogage dans les paramètres du portail.

---

## Développement

### Comment créer mon propre plugin ?

Consultez [Ajouter un plugin](./plugins/create-new.md).

### Où trouver la documentation des hooks ?

Consultez [Hooks du portail](./plugins/all-hooks.md).

---

## Besoin d’aide ?

Si vous n’avez pas trouvé de réponse, suivez ces étapes.

1. Cherchez une solution sur le [forum d’assistance](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Créez un sujet décrivant le problème.
3. Joignez les captures d’écran et les journaux d’erreurs.

Vous pouvez aussi laisser un commentaire sur cette page.
