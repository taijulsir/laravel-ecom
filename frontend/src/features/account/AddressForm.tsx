import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { TextField } from '@/components/field'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { Address, Data } from '@/lib/types'

interface AddressFormProps {
  address?: Address
  onSaved: (address: Address) => void
  onCancel: () => void
}

export function AddressForm({ address, onSaved, onCancel }: AddressFormProps) {
  const queryClient = useQueryClient()
  const [form, setForm] = useState({
    recipient_name: address?.recipient_name ?? '',
    phone: address?.phone ?? '',
    line1: address?.line1 ?? '',
    line2: address?.line2 ?? '',
    city: address?.city ?? '',
    state: address?.state ?? '',
    postal_code: address?.postal_code ?? '',
    country: address?.country ?? '',
    is_default: address?.is_default ?? false,
  })
  const saveAddress = useMutation({
    mutationFn: () => {
      if (address) return api.put<Data<Address>>(`addresses/${address.id}`, form)
      return api.post<Data<Address>>('addresses', form)
    },
    onSuccess: async (response) => {
      await queryClient.invalidateQueries({ queryKey: ['addresses'] })
      onSaved(response.data)
    },
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveAddress.mutate()
  }

  return (
    <form
      aria-label={address ? 'Edit address' : 'New address'}
      className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
      onSubmit={handleSubmit}
    >
      <div className="sm:col-span-2">
        <ErrorAlert error={saveAddress.error} />
      </div>
      <TextField
        label="Recipient name"
        autoComplete="name"
        required
        value={form.recipient_name}
        onChange={(event) => setForm({ ...form, recipient_name: event.target.value })}
        error={fieldError(saveAddress.error, 'recipient_name')}
      />
      <TextField
        label="Phone"
        autoComplete="tel"
        required
        value={form.phone}
        onChange={(event) => setForm({ ...form, phone: event.target.value })}
        error={fieldError(saveAddress.error, 'phone')}
      />
      <TextField
        label="Address line 1"
        autoComplete="address-line1"
        required
        value={form.line1}
        onChange={(event) => setForm({ ...form, line1: event.target.value })}
        error={fieldError(saveAddress.error, 'line1')}
      />
      <TextField
        label="Address line 2"
        autoComplete="address-line2"
        value={form.line2}
        onChange={(event) => setForm({ ...form, line2: event.target.value })}
        error={fieldError(saveAddress.error, 'line2')}
      />
      <TextField
        label="City"
        autoComplete="address-level2"
        required
        value={form.city}
        onChange={(event) => setForm({ ...form, city: event.target.value })}
        error={fieldError(saveAddress.error, 'city')}
      />
      <TextField
        label="State / region"
        autoComplete="address-level1"
        value={form.state}
        onChange={(event) => setForm({ ...form, state: event.target.value })}
        error={fieldError(saveAddress.error, 'state')}
      />
      <TextField
        label="Postal code"
        autoComplete="postal-code"
        required
        value={form.postal_code}
        onChange={(event) => setForm({ ...form, postal_code: event.target.value })}
        error={fieldError(saveAddress.error, 'postal_code')}
      />
      <TextField
        label="Country code"
        autoComplete="country"
        hint="Two letters, for example US"
        maxLength={2}
        required
        value={form.country}
        onChange={(event) => setForm({ ...form, country: event.target.value })}
        error={fieldError(saveAddress.error, 'country')}
      />
      <Label className="sm:col-span-2">
        <Checkbox
          checked={form.is_default}
          onCheckedChange={(checked) => setForm({ ...form, is_default: checked === true })}
        />
        Default address
      </Label>
      <div className="flex gap-2 sm:col-span-2">
        <Button type="submit" disabled={saveAddress.isPending}>
          Save address
        </Button>
        <Button type="button" variant="outline" onClick={onCancel}>
          Cancel
        </Button>
      </div>
    </form>
  )
}
