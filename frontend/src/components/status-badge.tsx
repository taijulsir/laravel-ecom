import { Badge } from '@/components/ui/badge'
import { label } from '@/lib/format'

export function StatusBadge({ status }: { status: string }) {
  let variant: 'default' | 'secondary' | 'destructive' = 'secondary'

  if (status === 'cancelled' || status === 'failed') variant = 'destructive'
  if (status === 'delivered' || status === 'completed' || status === 'published') {
    variant = 'default'
  }

  return <Badge variant={variant}>{label(status)}</Badge>
}
