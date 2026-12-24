import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { TextField } from '@/components/field'
import { ErrorAlert, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'

const emptyForm = { current_password: '', password: '', password_confirmation: '' }

export function PasswordForm() {
  const [form, setForm] = useState(emptyForm)
  const changePassword = useMutation({
    mutationFn: () => api.put('profile/password', form),
    onSuccess: () => setForm(emptyForm),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    changePassword.mutate()
  }

  return (
    <form aria-labelledby="password-title" className="space-y-3" onSubmit={handleSubmit}>
      <h2 id="password-title" className="text-lg font-semibold">
        Password
      </h2>
      <ErrorAlert error={changePassword.error} />
      <SuccessAlert show={changePassword.isSuccess}>Password changed.</SuccessAlert>
      <TextField
        label="Current password"
        type="password"
        autoComplete="current-password"
        required
        value={form.current_password}
        onChange={(event) => setForm({ ...form, current_password: event.target.value })}
        error={fieldError(changePassword.error, 'current_password')}
      />
      <TextField
        label="New password"
        type="password"
        autoComplete="new-password"
        required
        value={form.password}
        onChange={(event) => setForm({ ...form, password: event.target.value })}
        error={fieldError(changePassword.error, 'password')}
      />
      <TextField
        label="Confirm new password"
        type="password"
        autoComplete="new-password"
        required
        value={form.password_confirmation}
        onChange={(event) => setForm({ ...form, password_confirmation: event.target.value })}
      />
      <Button type="submit" disabled={changePassword.isPending}>
        Change password
      </Button>
    </form>
  )
}
