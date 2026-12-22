import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'pl', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'Dokumentacja online Light Portal',
  themeConfig: {
    nav: [
      { text: 'Strona główna', link: '/' },
      { text: 'Wprowadzenie', link: '/intro' },
      { text: 'Przykłady', link: '/examples' },
      { text: 'Lista zmian', link: '/changelog' },
    ],
    outline: {
      label: 'Na tej stronie',
    },
    docFooter: {
      prev: 'Poprzednia strona',
      next: 'Następna strona',
    },
    darkModeSwitchLabel: 'Wygląd',
    lightModeSwitchTitle: 'Przełącz na jasny motyw',
    darkModeSwitchTitle: 'Przełącz na ciemny motyw',
    sidebarMenuLabel: 'Menu',
    returnToTopLabel: 'Powrót do góry',
    langMenuLabel: 'Zmień język',
    lastUpdated: { text: 'Ostatnia aktualizacja' },
    notFound: {
      title: 'NIE ZNALEZIONO STRONY',
      quote: 'Ale jeśli nie zmienisz kierunku, a jeśli będziesz szukać, możesz skończyć tam, gdzie się kierujesz.',
      linkLabel: 'Przejdź do strony głównej',
      linkText: 'Wróć do strony głównej',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'Szukaj',
            buttonAriaLabel: 'Szukaj',
          },
          modal: {
            displayDetails: 'Wyświetl szczegółową listę',
            resetButtonTitle: 'Resetuj wyszukiwanie',
            backButtonTitle: 'Zamknij wyszukiwanie',
            noResultsText: 'Brak wyników dla',
            footer: {
              selectText: 'wybrać',
              navigateText: 'nawigować',
              closeText: 'zamknąć',
            },
          },
        },
      },
    },
  },
})
