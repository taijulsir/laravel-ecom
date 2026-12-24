import type { ReactNode } from 'react'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'

export function Loading() {
  return (
    <div role="status" className="space-y-3 py-4">
      <span className="sr-only">Loading</span>
      <Skeleton className="h-6 w-1/3" />
      <Skeleton className="h-24 w-full" />
    </div>
  )
}

export function LoadError({ error, onRetry }: { error: Error | null; onRetry: () => void }) {
  return (
    <Alert variant="destructive">
      <AlertTitle>Could not load this page</AlertTitle>
      <AlertDescription>
        <p>{error?.message}</p>
        <Button variant="outline" size="sm" onClick={onRetry}>
          Try again
        </Button>
      </AlertDescription>
    </Alert>
  )
}

export function ErrorAlert({ error }: { error: Error | null }) {
  if (!error) return null

  return (
    <Alert variant="destructive">
      <AlertDescription>{error.message}</AlertDescription>
    </Alert>
  )
}

export function SuccessAlert({ show, children }: { show: boolean; children: ReactNode }) {
  return (
    <div aria-live="polite">
      {show && (
        <Alert>
          <AlertDescription>{children}</AlertDescription>
        </Alert>
      )}
    </div>
  )
}

export function Empty({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <div className="rounded-lg border border-dashed p-8 text-center">
      <p className="font-medium">{title}</p>
      {children && <div className="mt-2 text-sm text-muted-foreground">{children}</div>}
    </div>
  )
}
