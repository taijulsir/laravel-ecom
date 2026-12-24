const currency = import.meta.env.VITE_CURRENCY || 'USD'
const money = new Intl.NumberFormat(undefined, { style: 'currency', currency })
const dateTime = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' })

export const formatMoney = (cents: number) => money.format(cents / 100)
export const formatDateTime = (iso: string) => dateTime.format(new Date(iso))
export const label = (value: string) =>
  value.charAt(0).toUpperCase() + value.slice(1).replace(/[_-]/g, ' ')

export const centsToInput = (cents: number) => (cents / 100).toFixed(2)

export function parseCents(value: string): number | null {
  const match = value.trim().match(/^(\d+)(?:\.(\d{1,2}))?$/)
  return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : null
}
