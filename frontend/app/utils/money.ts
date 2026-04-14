export function formatMinorPrice(value: number | null | undefined, currency = 'CZK') {
  if (value === null || value === undefined) {
    return null
  }

  return new Intl.NumberFormat('cs-CZ', {
    currency,
    style: 'currency',
  }).format(value / 100)
}
