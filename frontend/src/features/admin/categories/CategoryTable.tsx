import { ConfirmButton } from '@/components/confirm-button'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { Category } from '@/lib/types'

interface CategoryTableProps {
  categories: Category[]
  onEdit: (category: Category) => void
  onDeleted: () => void
}

export function CategoryTable({ categories, onEdit, onDeleted }: CategoryTableProps) {
  const can = usePermissions()

  async function deleteCategory(id: number) {
    await api.delete(`admin/categories/${id}`)
    onDeleted()
  }

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Name</TableHead>
          <TableHead>Products</TableHead>
          <TableHead>State</TableHead>
          <TableHead>
            <span className="sr-only">Actions</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {categories.map((category) => (
          <TableRow key={category.id}>
            <TableCell>{category.name}</TableCell>
            <TableCell>{category.products_count}</TableCell>
            <TableCell>
              <Badge variant={category.is_active ? 'default' : 'secondary'}>
                {category.is_active ? 'Active' : 'Inactive'}
              </Badge>
            </TableCell>
            <TableCell className="space-x-2 text-right">
              {can('categories.update') && (
                <Button
                  variant="outline"
                  size="sm"
                  aria-label={`Edit ${category.name}`}
                  onClick={() => onEdit(category)}
                >
                  Edit
                </Button>
              )}
              {can('categories.delete') && (
                <ConfirmButton
                  aria-label={`Delete ${category.name}`}
                  title="Delete category?"
                  description={`${category.name} will be removed. Categories with products cannot be deleted.`}
                  onConfirm={() => deleteCategory(category.id)}
                >
                  Delete
                </ConfirmButton>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
