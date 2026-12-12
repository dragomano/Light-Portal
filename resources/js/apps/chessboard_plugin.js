import { mount } from '@dragomano/chess-board'

/** @type {NodeListOf<HTMLElement>} */
const chessBlocks = document.querySelectorAll('.chess_board')

chessBlocks.forEach((element) => {
  if (!element.dataset.mounted) {
    const data = element.dataset.apiData ? JSON.parse(element.dataset.apiData) : window.portalJson

    if (!data?.context?.engineUrl) return

    mount(element, data.context)

    element.dataset.mounted = 'true'
  }
})
