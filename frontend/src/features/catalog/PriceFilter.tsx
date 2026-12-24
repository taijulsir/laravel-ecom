import { useState, type FormEvent } from 'react'
import { TextField } from '@/components/field'
import { Button } from '@/components/ui/button'

interface PriceFilterProps {
  initialMin: string
  initialMax: string
  onApply: (min: string, max: string) => void
}

export function PriceFilter({ initialMin, initialMax, onApply }: PriceFilterProps) {
  const [min, setMin] = useState(initialMin)
  const [max, setMax] = useState(initialMax)

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    onApply(min, max)
  }

  return (
    <form aria-label="Price filter" className="flex items-end gap-3" onSubmit={handleSubmit}>
      <TextField
        label="Min price"
        type="number"
        min="0"
        step="0.01"
        value={min}
        onChange={(event) => setMin(event.target.value)}
      />
      <TextField
        label="Max price"
        type="number"
        min="0"
        step="0.01"
        value={max}
        onChange={(event) => setMax(event.target.value)}
      />
      <Button type="submit" variant="outline">
        Apply price
      </Button>
    </form>
  )
}
