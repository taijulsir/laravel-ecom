import { useState, type ComponentProps, type ReactNode } from 'react'
import { useMutation } from '@tanstack/react-query'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog'

export function ConfirmButton({
  title,
  description,
  onConfirm,
  children,
  ...trigger
}: Omit<ComponentProps<typeof Button>, 'title' | 'onClick'> & {
  title: string
  description: ReactNode
  onConfirm: () => Promise<unknown>
}) {
  const [open, setOpen] = useState(false)
  const action = useMutation({ mutationFn: onConfirm, onSuccess: () => setOpen(false) })

  return (
    <Dialog
      open={open}
      onOpenChange={(next) => {
        setOpen(next)
        action.reset()
      }}
    >
      <DialogTrigger asChild>
        <Button variant="outline" size="sm" {...trigger}>
          {children}
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        <ErrorAlert error={action.error} />
        <DialogFooter>
          <Button variant="outline" onClick={() => setOpen(false)}>
            Cancel
          </Button>
          <Button disabled={action.isPending} onClick={() => action.mutate()}>
            Confirm
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
