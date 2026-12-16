import { ref } from 'vue'
import { usePage } from './usePage'
import { useCatalog } from './useCatalog'

/** Teks di kotak search (boleh berubah tiap ketikan). */
const searchInput = ref('')

/** Query yang sudah di-submit → dipakai untuk hit API. */
const searchQuery = ref('')

export function useSearch() {
  const { navigate } = usePage()
  const { searchCatalog, clearProductSearch } = useCatalog()

  async function submitSearch(value) {
    const q = String(value ?? searchInput.value ?? '').trim()
    searchInput.value = q
    searchQuery.value = q
    navigate('shop')

    if (q) {
      await searchCatalog(q, { sort: 'price-high' })
    } else {
      clearProductSearch()
    }
  }

  function clearSearch() {
    searchInput.value = ''
    searchQuery.value = ''
    clearProductSearch()
  }

  return {
    searchInput,
    searchQuery,
    submitSearch,
    clearSearch,
  }
}
