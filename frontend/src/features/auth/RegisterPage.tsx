import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Link } from 'react-router'
import { TextField } from '@/components/field'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { Data, User } from '@/lib/types'
import { useSetSession } from './use-auth'

export function RegisterPage() {
  const setSession = useSetSession()
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
  })
  const register = useMutation({
    mutationFn: () => api.post<Data<User>>('auth/register', form),
    onSuccess: (response) => setSession(response.data),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    register.mutate()
  }

  return (
    <div className="mx-auto max-w-sm space-y-4">
      <h1 className="text-2xl font-semibold">Create account</h1>
      <form className="space-y-4" onSubmit={handleSubmit}>
        <ErrorAlert error={register.error} />
        <TextField
          label="Name"
          autoComplete="name"
          required
          value={form.name}
          onChange={(event) => setForm({ ...form, name: event.target.value })}
          error={fieldError(register.error, 'name')}
        />
        <TextField
          label="Email"
          type="email"
          autoComplete="email"
          required
          value={form.email}
          onChange={(event) => setForm({ ...form, email: event.target.value })}
          error={fieldError(register.error, 'email')}
        />
        <TextField
          label="Password"
          type="password"
          autoComplete="new-password"
          required
          value={form.password}
          onChange={(event) => setForm({ ...form, password: event.target.value })}
          error={fieldError(register.error, 'password')}
        />
        <TextField
          label="Confirm password"
          type="password"
          autoComplete="new-password"
          required
          value={form.password_confirmation}
          onChange={(event) => setForm({ ...form, password_confirmation: event.target.value })}
        />
        <Button type="submit" className="w-full" disabled={register.isPending}>
          Create account
        </Button>
      </form>
      <p className="text-sm">
        Already registered?{' '}
        <Link to="/login" className="text-primary underline">
          Sign in
        </Link>
      </p>
    </div>
  )
}
