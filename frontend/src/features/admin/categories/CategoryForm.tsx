import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { TextareaField, TextField } from '@/components/field'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { Category } from '@/lib/types'

export function CategoryForm({ category, onSaved }: { category?: Category; onSaved: () => void }) {
  const [name, setName] = useState(category?.name ?? '')
  const [description, setDescription] = useState(category?.description ?? '')
  const [isActive, setIsActive] = useState(category?.is_active ?? true)
  const saveCategory = useMutation({
    mutationFn: () => {
      const body = { name, description, is_active: isActive }
      if (category) return api.patch(`admin/categories/${category.id}`, body)
      return api.post('admin/categories', body)
    },
    onSuccess: onSaved,
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveCategory.mutate()
  }

  return (
    <form className="space-y-4" onSubmit={handleSubmit}>
      <ErrorAlert error={saveCategory.error} />
      <TextField
        label="Name"
        required
        maxLength={120}
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldError(saveCategory.error, 'name')}
      />
      <TextareaField
        label="Description"
        maxLength={2000}
        value={description}
        onChange={(event) => setDescription(event.target.value)}
        error={fieldError(saveCategory.error, 'description')}
      />
      <Label>
        <Checkbox checked={isActive} onCheckedChange={(checked) => setIsActive(checked === true)} />
        Active
      </Label>
      <Button type="submit" disabled={saveCategory.isPending}>
        Save category
      </Button>
    </form>
  )
}
