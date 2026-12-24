import { screen } from '@testing-library/react'
import { expect, it } from 'vitest'
import { renderWith, userWith } from '@/test/utils'
import { AdminNav } from './AdminNav'

it('shows only the sections the user may view', () => {
  renderWith(<AdminNav />, { user: userWith('admin.access', 'orders.view', 'roles.assign') })

  expect(screen.getAllByRole('link').map((link) => link.textContent)).toEqual(['Orders', 'Roles'])
})
