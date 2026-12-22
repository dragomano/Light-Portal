import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'ru', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'Онлайн-документация Light Portal',
  themeConfig: {
    nav: [
      { text: 'Главная', link: '/' },
      { text: 'Введение', link: '/intro' },
      { text: 'Примеры', link: '/examples' },
      { text: 'Обновления', link: '/changelog' },
    ],
    outline: {
      label: 'Содержание этой страницы',
    },
    docFooter: {
      prev: 'Предыдущая страница',
      next: 'Следующая страница',
    },
    darkModeSwitchLabel: 'Оформление',
    lightModeSwitchTitle: 'Переключить на светлую тему',
    darkModeSwitchTitle: 'Переключить на тёмную тему',
    sidebarMenuLabel: 'Меню',
    returnToTopLabel: 'Вернуться к началу',
    langMenuLabel: 'Изменить язык',
    lastUpdated: { text: 'Последнее обновление' },
    notFound: {
      title: 'СТРАНИЦА НЕ НАЙДЕНА',
      quote: 'Но если вы не смените направление и продолжите искать, то можете оказаться там, куда движетесь.',
      linkLabel: 'перейти на главную',
      linkText: 'Вернуться на главную',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'Поиск',
            buttonAriaLabel: 'Поиск',
          },
          modal: {
            displayDetails: 'Отобразить подробный список',
            resetButtonTitle: 'Сбросить поиск',
            backButtonTitle: 'Закрыть поиск',
            noResultsText: 'Нет результатов для',
            footer: {
              selectText: 'выбрать',
              navigateText: 'перейти',
              closeText: 'закрыть',
            },
          },
        },
      },
    },
  },
})
