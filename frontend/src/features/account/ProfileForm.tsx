import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { TextField } from '@/components/field'
import { ErrorAlert, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { Data, User } from '@/lib/types'

export function ProfileForm({ user }: { user: User }) {
  const queryClient = useQueryClient()
  const [name, setName] = useState(user.name)
  const [email, setEmail] = useState(user.email)
  const [phone, setPhone] = useState(user.phone ?? '')
  const saveProfile = useMutation({
    mutationFn: () => api.patch<Data<User>>('profile', { name, email, phone }),
    onSuccess: (response) => queryClient.setQueryData(['me'], response.data),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveProfile.mutate()
  }

  return (
    <form aria-labelledby="profile-title" className="space-y-3" onSubmit={handleSubmit}>
      <h2 id="profile-title" className="text-lg font-semibold">
        Profile
      </h2>
      <ErrorAlert error={saveProfile.error} />
      <SuccessAlert show={saveProfile.isSuccess}>Profile saved.</SuccessAlert>
      <TextField
        label="Name"
        required
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldError(saveProfile.error, 'name')}
      />
      <TextField
        label="Email"
        type="email"
        required
        value={email}
        onChange={(event) => setEmail(event.target.value)}
        error={fieldError(saveProfile.error, 'email')}
      />
      <TextField
        label="Phone"
        value={phone}
        onChange={(event) => setPhone(event.target.value)}
        error={fieldError(saveProfile.error, 'phone')}
      />
      <Button type="submit" disabled={saveProfile.isPending}>
        Save profile
      </Button>
    </form>
  )
}
