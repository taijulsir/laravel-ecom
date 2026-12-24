import { useMutation } from '@tanstack/react-query'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'

export function DownloadButton({
  path,
  filename,
  children,
}: {
  path: string
  filename: string
  children: string
}) {
  const download = useMutation({ mutationFn: () => api.download(path, filename) })

  return (
    <div className="grid justify-items-start gap-1">
      <Button
        variant="outline"
        size="sm"
        disabled={download.isPending}
        onClick={() => download.mutate()}
      >
        {children}
      </Button>
      {download.error && (
        <p role="alert" className="text-sm text-destructive">
          {download.error.message}
        </p>
      )}
    </div>
  )
}
