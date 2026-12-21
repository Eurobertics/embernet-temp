import { ref, onMounted, onUnmounted } from 'vue'

const theme = ref('dark')

function detectSystemTheme() {
  if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
    return 'light'
  }
  return 'dark'
}

function applyTheme(t) {
  theme.value = t
  document.documentElement.setAttribute('data-theme', t)
  localStorage.setItem('embernet-theme', t)
}

export function useTheme() {
  const mediaQuery = ref(null)

  onMounted(() => {
    const saved = localStorage.getItem('embernet-theme')
    applyTheme(saved ?? detectSystemTheme())

    mediaQuery.value = window.matchMedia('(prefers-color-scheme: light)')
    mediaQuery.value.addEventListener('change', (e) => {
      if (!localStorage.getItem('embernet-theme')) {
        applyTheme(e.matches ? 'light' : 'dark')
      }
    })
  })

  onUnmounted(() => {
    mediaQuery.value?.removeEventListener('change', () => {})
  })

  function toggleTheme() {
    applyTheme(theme.value === 'dark' ? 'light' : 'dark')
  }

  function setTheme(t) {
    applyTheme(t)
  }

  return { theme, toggleTheme, setTheme }
}
