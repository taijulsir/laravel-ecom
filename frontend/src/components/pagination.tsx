import { Button } from '@/components/ui/button'
import type { PageMeta } from '@/lib/types'

export function Pagination({ meta, onPage }: { meta: PageMeta; onPage: (page: string) => void }) {
  if (meta.last_page <= 1) return null
  return (
    <nav aria-label="Pagination" className="flex items-center justify-between gap-3 text-sm">
      <p className="text-muted-foreground">
        Page {meta.current_page} of {meta.last_page} ({meta.total} total)
      </p>
      <div className="flex gap-2">
        <Button
          variant="outline"
          size="sm"
          disabled={meta.current_page <= 1}
          onClick={() => onPage(String(meta.current_page - 1))}
        >
          Previous
        </Button>
        <Button
          variant="outline"
          size="sm"
          disabled={meta.current_page >= meta.last_page}
          onClick={() => onPage(String(meta.current_page + 1))}
        >
          Next
        </Button>
      </div>
    </nav>
  )
}
