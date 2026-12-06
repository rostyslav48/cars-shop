export const MAX_UNSIGNED_INT = 4294967295

/** Parses a dollar amount typed by the user ("12", "12.5", "12.50") into integer cents; `null` when invalid. */
export function dollarsToCents(text: string): number | null {
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(text.trim())
  if (!match) return null
  const cents = Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'))
  return cents <= MAX_UNSIGNED_INT ? cents : null
}

export function centsToDollars(cents: number): string {
  return (cents / 100).toFixed(2)
}
