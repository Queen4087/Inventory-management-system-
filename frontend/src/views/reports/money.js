// A null amount means no cost was recorded, so it cannot be calculated.
export const money = (value) =>
  value === null
    ? '—'
    : '$' + Math.abs(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

export const profitText = (value) => {
  if (value === null) return '—'
  if (value === 0) return money(0)
  return `${value > 0 ? 'Profit' : 'Loss'} ${money(value)}`
}

export const profitClass = (value) => {
  if (!value) return 'text-gray-700'
  return value > 0 ? 'text-green-600' : 'text-red-600'
}
