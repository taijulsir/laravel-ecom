import { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { AddressLines } from '@/components/address-lines'
import { ConfirmButton } from '@/components/confirm-button'
import { Empty, LoadError, Loading } from '@/components/states'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import type { Address } from '@/lib/types'
import { AddressForm } from './AddressForm'
import { useAddresses } from './use-addresses'

export function AddressList() {
  const addressesQuery = useAddresses()
  const queryClient = useQueryClient()
  const [isAdding, setIsAdding] = useState(false)
  const [editingAddress, setEditingAddress] = useState<Address | null>(null)

  function closeForm() {
    setIsAdding(false)
    setEditingAddress(null)
  }

  async function deleteAddress(id: number) {
    await api.delete(`addresses/${id}`)
    await queryClient.invalidateQueries({ queryKey: ['addresses'] })
  }

  return (
    <section aria-labelledby="addresses-title" className="space-y-3">
      <div className="flex items-center justify-between gap-3">
        <h2 id="addresses-title" className="text-lg font-semibold">
          Addresses
        </h2>
        <Button
          variant="outline"
          onClick={() => {
            closeForm()
            setIsAdding(true)
          }}
        >
          Add address
        </Button>
      </div>
      {isAdding && <AddressForm onSaved={closeForm} onCancel={closeForm} />}
      {editingAddress && (
        <AddressForm
          key={editingAddress.id}
          address={editingAddress}
          onSaved={closeForm}
          onCancel={closeForm}
        />
      )}
      {addressesQuery.isPending && <Loading />}
      {addressesQuery.isError && (
        <LoadError error={addressesQuery.error} onRetry={addressesQuery.refetch} />
      )}
      {addressesQuery.data?.data.length === 0 && <Empty title="No saved addresses" />}
      <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {addressesQuery.data?.data.map((address) => (
          <li key={address.id} className="space-y-3 rounded-lg border p-4">
            <AddressLines address={address} />
            {address.is_default && <Badge variant="secondary">Default</Badge>}
            <div className="flex gap-2">
              <Button
                variant="outline"
                size="sm"
                onClick={() => {
                  closeForm()
                  setEditingAddress(address)
                }}
              >
                Edit
              </Button>
              <ConfirmButton
                title="Delete address?"
                description={`${address.line1}, ${address.city} will be removed.`}
                onConfirm={() => deleteAddress(address.id)}
              >
                Delete
              </ConfirmButton>
            </div>
          </li>
        ))}
      </ul>
    </section>
  )
}
