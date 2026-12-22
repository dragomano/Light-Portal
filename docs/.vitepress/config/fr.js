import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'fr', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'Documentation en ligne de Light Portal',
  themeConfig: {
    nav: [
      { text: 'Accueil', link: '/' },
      { text: 'Introduction', link: '/intro' },
      { text: 'Exemples', link: '/examples' },
      { text: 'Journal des modifications', link: '/changelog' },
    ],
    outline: {
      label: 'Sur cette page',
    },
    docFooter: {
      prev: 'Page précédente',
      next: 'Page suivante',
    },
    darkModeSwitchLabel: 'Apparence',
    lightModeSwitchTitle: 'Basculer vers le thème clair',
    darkModeSwitchTitle: 'Basculer vers le thème sombre',
    sidebarMenuLabel: 'Menu',
    returnToTopLabel: 'Retour en haut',
    langMenuLabel: 'Changer de langue',
    lastUpdated: { text: 'Dernière mise à jour' },
    notFound: {
      title: 'PAGE INTROUVABLE',
      quote: 'Mais si vous ne changez pas de direction et continuez de chercher, vous finirez peut-être là où vous allez.',
      linkLabel: "aller à la page d'accueil",
      linkText: 'Retour à l’accueil',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'Chercher',
            buttonAriaLabel: 'Chercher',
          },
          modal: {
            displayDetails: 'Afficher la liste détaillée',
            resetButtonTitle: 'Réinitialiser la recherche',
            backButtonTitle: 'Fermer la recherche',
            noResultsText: 'Aucun résultat pour',
            footer: {
              selectText: 'pour sélectionner',
              navigateText: 'pour naviguer',
              closeText: 'fermer',
            },
          },
        },
      },
    },
  },
})
