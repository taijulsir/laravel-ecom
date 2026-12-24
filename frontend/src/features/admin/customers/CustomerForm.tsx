import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { TextField } from '@/components/field'
import { ErrorAlert, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { Customer } from '@/lib/types'

export function CustomerForm({ customer }: { customer: Customer }) {
  const can = usePermissions()
  const queryClient = useQueryClient()
  const canUpdate = can('customers.update')
  const [name, setName] = useState(customer.name)
  const [phone, setPhone] = useState(customer.phone ?? '')
  const saveCustomer = useMutation({
    mutationFn: () => api.patch(`admin/customers/${customer.id}`, { name, phone }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin', 'customers'] }),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveCustomer.mutate()
  }

  return (
    <form aria-label="Customer details" className="max-w-sm space-y-3" onSubmit={handleSubmit}>
      <ErrorAlert error={saveCustomer.error} />
      <SuccessAlert show={saveCustomer.isSuccess}>Customer saved.</SuccessAlert>
      <TextField
        label="Name"
        required
        disabled={!canUpdate}
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldError(saveCustomer.error, 'name')}
      />
      <TextField
        label="Phone"
        disabled={!canUpdate}
        value={phone}
        onChange={(event) => setPhone(event.target.value)}
        error={fieldError(saveCustomer.error, 'phone')}
      />
      {canUpdate && (
        <Button type="submit" disabled={saveCustomer.isPending}>
          Save
        </Button>
      )}
    </form>
  )
}
