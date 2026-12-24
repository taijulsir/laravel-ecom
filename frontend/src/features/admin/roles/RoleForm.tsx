import { useState, type FormEvent } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { TextField } from '@/components/field'
import { ErrorAlert, LoadError, Loading } from '@/components/states'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import { label } from '@/lib/format'
import type { Data, Permission, Role } from '@/lib/types'

export function RoleForm({ role, onSaved }: { role?: Role; onSaved: () => void }) {
  const can = usePermissions()
  const [name, setName] = useState(role?.name ?? '')
  const [selected, setSelected] = useState<Permission[]>(role?.permissions ?? [])
  const permissionsQuery = useQuery({
    queryKey: ['admin', 'permissions'],
    queryFn: () => api.get<Data<Permission[]>>('admin/permissions'),
  })
  const saveRole = useMutation({
    mutationFn: () => {
      if (!role) return api.post('admin/roles', { name, permissions: selected })
      // System roles cannot be renamed, so their name is not sent.
      if (role.is_system) return api.patch(`admin/roles/${role.id}`, { permissions: selected })
      return api.patch(`admin/roles/${role.id}`, { name, permissions: selected })
    },
    onSuccess: onSaved,
  })

  function togglePermission(permission: Permission, checked: boolean) {
    if (checked) {
      setSelected([...selected, permission])
    } else {
      setSelected(selected.filter((item) => item !== permission))
    }
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    saveRole.mutate()
  }

  return (
    <form className="space-y-4" onSubmit={handleSubmit}>
      <ErrorAlert error={saveRole.error} />
      <TextField
        label="Name"
        required
        maxLength={100}
        disabled={role?.is_system}
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldError(saveRole.error, 'name')}
      />
      {permissionsQuery.isPending && <Loading />}
      {permissionsQuery.isError && (
        <LoadError error={permissionsQuery.error} onRetry={permissionsQuery.refetch} />
      )}
      <fieldset className="grid gap-2 sm:grid-cols-2">
        <legend className="mb-2 text-sm font-medium">Permissions</legend>
        {permissionsQuery.data?.data.map((permission) => (
          <Label key={permission} className="font-normal">
            <Checkbox
              checked={selected.includes(permission)}
              disabled={!can(permission)}
              onCheckedChange={(checked) => togglePermission(permission, checked === true)}
            />
            {label(permission.replace('.', ': '))}
          </Label>
        ))}
      </fieldset>
      <Button type="submit" disabled={saveRole.isPending || !permissionsQuery.data}>
        Save role
      </Button>
    </form>
  )
}
