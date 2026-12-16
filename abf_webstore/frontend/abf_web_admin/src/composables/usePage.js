import { ref } from 'vue'
import { pageTitles } from '../data/menu'

const DEFAULT_PAGE = 'dashboard'

function pageFromHash() {
  const raw = (window.location.hash || '').replace(/^#\/?/, '').trim()
  const page = raw.split('/')[0] || DEFAULT_PAGE
  return pageTitles[page] ? page : DEFAULT_PAGE
}

const currentPage = ref(pageFromHash())

function applyHash(page) {
  const next = `#/${page}`
  if (window.location.hash !== next) {
    window.location.hash = next
  }
}

if (!window.location.hash || !pageTitles[pageFromHash()]) {
  applyHash(currentPage.value)
}

window.addEventListener('hashchange', () => {
  currentPage.value = pageFromHash()
})

export function usePage() {
  function navigate(page) {
    if (!pageTitles[page]) return
    currentPage.value = page
    applyHash(page)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  return { currentPage, navigate }
}
