import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { Role, StaffUser } from '@/lib/types'

interface AssignRolesFormProps {
  user: StaffUser
  roles: Role[]
  onSaved: () => void
}

export function AssignRolesForm({ user, roles, onSaved }: AssignRolesFormProps) {
  const can = usePermissions()
  const [selected, setSelected] = useState(user.roles)
  const saveRoles = useMutation({
    mutationFn: () => api.put(`admin/users/${user.id}/roles`, { roles: selected }),
    onSuccess: onSaved,
  })

  function toggleRole(name: string, checked: boolean) {
    if (checked) {
      setSelected([...selected, name])
    } else {
      setSelected(selected.filter((item) => item !== name))
    }
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveRoles.mutate()
  }

  return (
    <form className="space-y-3" onSubmit={handleSubmit}>
      <ErrorAlert error={saveRoles.error} />
      {roles.map((role) => (
        <Label key={role.id} className="font-normal">
          <Checkbox
            checked={selected.includes(role.name)}
            disabled={!role.permissions.every(can)}
            onCheckedChange={(checked) => toggleRole(role.name, checked === true)}
          />
          {role.name}
        </Label>
      ))}
      <Button type="submit" disabled={saveRoles.isPending}>
        Save assignments
      </Button>
    </form>
  )
}
