import { PageHeader } from '@/components/page'
import { useMe } from '@/features/auth/use-auth'
import { AddressList } from './AddressList'
import { PasswordForm } from './PasswordForm'
import { ProfileForm } from './ProfileForm'

export function AccountPage() {
  const meQuery = useMe()

  return (
    <div className="space-y-8">
      <PageHeader title="Account" />
      <div className="grid gap-8 md:grid-cols-2">
        {meQuery.data && <ProfileForm user={meQuery.data} />}
        <PasswordForm />
      </div>
      <AddressList />
    </div>
  )
}
