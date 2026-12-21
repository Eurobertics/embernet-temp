export function useFormatter() {
  function formatDate(isoString) {
    return new Intl.DateTimeFormat('de-DE', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    }).format(new Date(isoString))
  }

  function formatDateShort(isoString) {
    return new Intl.DateTimeFormat('de-DE', {
      day: '2-digit',
      month: '2-digit',
      hour: '2-digit',
      minute: '2-digit'
    }).format(new Date(isoString))
  }

  function formatTokens(count) {
    return new Intl.NumberFormat('de-DE').format(count)
  }

  return { formatDate, formatDateShort, formatTokens }
}
