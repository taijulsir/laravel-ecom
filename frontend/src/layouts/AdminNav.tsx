import { NavLink } from 'react-router'
import { usePermissions } from '@/features/auth/use-auth'
import { ADMIN_NAV } from './admin-nav'

export function AdminNav() {
  const can = usePermissions()

  return (
    <nav aria-label="Admin" className="flex gap-1 overflow-x-auto md:flex-col">
      {ADMIN_NAV.filter((item) => item.anyOf.some(can)).map((item) => (
        <NavLink
          key={item.path}
          to={`/admin/${item.path}`}
          className="rounded-md px-3 py-2 text-sm whitespace-nowrap hover:bg-accent aria-[current=page]:bg-accent aria-[current=page]:font-semibold"
        >
          {item.label}
        </NavLink>
      ))}
    </nav>
  )
}
