import { useId, type ComponentProps } from 'react'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect } from '@/components/ui/native-select'
import { Textarea } from '@/components/ui/textarea'

interface FieldProps {
  label: string
  error?: string
  hint?: string
}

function FieldMessage({ id, error, hint }: { id: string; error?: string; hint?: string }) {
  if (error) {
    return (
      <p id={id} className="text-sm text-destructive">
        {error}
      </p>
    )
  }
  if (hint) {
    return (
      <p id={id} className="text-sm text-muted-foreground">
        {hint}
      </p>
    )
  }
  return null
}

export function TextField({ label, error, hint, ...props }: FieldProps & ComponentProps<'input'>) {
  const id = useId()
  const messageId = `${id}-message`

  return (
    <div className="grid content-start gap-1.5">
      <Label htmlFor={id}>{label}</Label>
      <Input {...props} id={id} aria-invalid={Boolean(error)} aria-describedby={messageId} />
      <FieldMessage id={messageId} error={error} hint={hint} />
    </div>
  )
}

export function TextareaField({
  label,
  error,
  hint,
  ...props
}: FieldProps & ComponentProps<'textarea'>) {
  const id = useId()
  const messageId = `${id}-message`

  return (
    <div className="grid content-start gap-1.5">
      <Label htmlFor={id}>{label}</Label>
      <Textarea {...props} id={id} aria-invalid={Boolean(error)} aria-describedby={messageId} />
      <FieldMessage id={messageId} error={error} hint={hint} />
    </div>
  )
}

export function SelectField({
  label,
  error,
  hint,
  ...props
}: FieldProps & Omit<ComponentProps<'select'>, 'size'>) {
  const id = useId()
  const messageId = `${id}-message`

  return (
    <div className="grid content-start gap-1.5">
      <Label htmlFor={id}>{label}</Label>
      <NativeSelect {...props} id={id} aria-invalid={Boolean(error)} aria-describedby={messageId} />
      <FieldMessage id={messageId} error={error} hint={hint} />
    </div>
  )
}
