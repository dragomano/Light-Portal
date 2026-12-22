import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'es', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'Documentación en línea de Light Portal',
  themeConfig: {
    nav: [
      { text: 'Inicio', link: '/' },
      { text: 'Introducción', link: '/intro' },
      { text: 'Ejemplos', link: '/examples' },
      { text: 'Registro de cambios', link: '/changelog' },
    ],
    outline: {
      label: 'En esta página',
    },
    docFooter: {
      prev: 'Página anterior',
      next: 'Página siguiente',
    },
    darkModeSwitchLabel: 'Apariencia',
    lightModeSwitchTitle: 'Cambiar a tema claro',
    darkModeSwitchTitle: 'Cambiar a tema oscuro',
    sidebarMenuLabel: 'Menú',
    returnToTopLabel: 'Volver arriba',
    langMenuLabel: 'Cambiar idioma',
    lastUpdated: { text: 'Última actualización' },
    notFound: {
      title: 'PÁGINA NO ENCONTRADA',
      quote: 'Pero si no cambias de dirección y sigues buscando, puede que acabes adonde te diriges.',
      linkLabel: 'Ir al inicio',
      linkText: 'Volver al inicio',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'Buscar',
            buttonAriaLabel: 'Buscar',
          },
          modal: {
            displayDetails: 'Mostrar lista detallada',
            resetButtonTitle: 'Restablecer búsqueda',
            backButtonTitle: 'Cerrar búsqueda',
            noResultsText: 'Sin resultados para',
            footer: {
              selectText: 'seleccionar',
              navigateText: 'para navegar',
              closeText: 'cerrar',
            },
          },
        },
      },
    },
  },
})
