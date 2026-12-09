import { mount } from '@dragomano/memory-game'

/** @type {NodeListOf<HTMLElement>} */
const memoryBlocks = document.querySelectorAll('.memory_game')

memoryBlocks.forEach((element) => {
  if (!element.dataset.mounted) {
    const data = element.dataset.apiData ? JSON.parse(element.dataset.apiData) : window.portalJson

    mount(element, { locale: data?.context?.locale })

    element.dataset.mounted = 'true'
  }
})
