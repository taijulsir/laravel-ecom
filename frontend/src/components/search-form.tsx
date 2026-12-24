import { useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

interface SearchFormProps {
  label: string
  value: string
  onSearch: (value: string) => void
}

export function SearchForm({ label, value, onSearch }: SearchFormProps) {
  const [text, setText] = useState(value)

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    onSearch(text.trim())
  }

  return (
    <form role="search" className="flex gap-2" onSubmit={handleSubmit}>
      <Input
        type="search"
        aria-label={label}
        placeholder={label}
        value={text}
        maxLength={100}
        onChange={(event) => setText(event.target.value)}
      />
      <Button type="submit" variant="outline">
        Search
      </Button>
    </form>
  )
}
