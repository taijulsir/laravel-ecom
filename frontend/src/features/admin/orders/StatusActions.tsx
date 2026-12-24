import { useQueryClient } from '@tanstack/react-query'
import { ConfirmButton } from '@/components/confirm-button'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { label } from '@/lib/format'
import type { Order, OrderStatus } from '@/lib/types'

export function StatusActions({ order }: { order: Order }) {
  const can = usePermissions()
  const queryClient = useQueryClient()

  const allowed = order.allowed_transitions.filter((status) => {
    if (status === 'cancelled') return can('orders.cancel')
    return can('orders.update-status')
  })

  async function changeStatus(status: OrderStatus) {
    try {
      await api.patch(`admin/orders/${order.id}/status`, { status })
    } finally {
      queryClient.invalidateQueries({ queryKey: ['admin'] })
      queryClient.invalidateQueries({ queryKey: ['orders'] })
      queryClient.invalidateQueries({ queryKey: ['catalog'] })
    }
  }

  return allowed.map((status) => {
    let buttonText = `Mark ${status}`
    let description = `Order ${order.number} will be marked as ${status}.`
    if (status === 'cancelled') {
      buttonText = 'Cancel order'
      description = 'The order will be cancelled and its items returned to stock.'
    }

    return (
      <ConfirmButton
        key={status}
        title={`Change status to ${label(status)}?`}
        description={description}
        onConfirm={() => changeStatus(status)}
      >
        {buttonText}
      </ConfirmButton>
    )
  })
}
