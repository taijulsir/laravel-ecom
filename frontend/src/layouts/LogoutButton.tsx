import { useMutation } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { Button } from '@/components/ui/button'
import { useSetSession } from '@/features/auth/use-auth'
import { api } from '@/lib/api'

export function LogoutButton() {
  const setSession = useSetSession()
  const navigate = useNavigate()
  const logout = useMutation({
    mutationFn: () => api.post('auth/logout'),
    onSuccess: () => {
      navigate('/')
      setSession(null)
    },
  })

  return (
    <>
      <Button
        variant="outline"
        size="sm"
        disabled={logout.isPending}
        onClick={() => logout.mutate()}
      >
        Sign out
      </Button>
      {logout.error && (
        <span role="alert" className="text-sm text-destructive">
          {logout.error.message}
        </span>
      )}
    </>
  )
}
