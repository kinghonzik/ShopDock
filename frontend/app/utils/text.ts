export function stripHtml(value?: string | null) {
  return (value ?? '')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

export function truncateText(value: string, maxLength: number) {
  const normalized = value.trim()

  if (normalized.length <= maxLength) {
    return normalized
  }

  const sliced = normalized.slice(0, maxLength + 1)
  const boundary = Math.max(sliced.lastIndexOf(' '), sliced.lastIndexOf(','))

  return `${(boundary > 0 ? sliced.slice(0, boundary) : sliced.slice(0, maxLength)).trim()}…`
}
