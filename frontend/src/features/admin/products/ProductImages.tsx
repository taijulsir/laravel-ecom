import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { ConfirmButton } from '@/components/confirm-button'
import { TextField } from '@/components/field'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { AdminProduct } from '@/lib/types'

export function ProductImages({
  product,
  canManage,
}: {
  product: AdminProduct
  canManage: boolean
}) {
  const queryClient = useQueryClient()
  const [file, setFile] = useState<File | null>(null)
  const [inputKey, setInputKey] = useState(0)

  function refreshProducts() {
    queryClient.invalidateQueries({ queryKey: ['admin', 'products'] })
    queryClient.invalidateQueries({ queryKey: ['catalog'] })
  }

  const uploadImage = useMutation({
    mutationFn: (image: File) => {
      const body = new FormData()
      body.append('image', image)
      return api.post(`admin/products/${product.id}/images`, body)
    },
    onSuccess: () => {
      setFile(null)
      setInputKey(inputKey + 1)
      refreshProducts()
    },
  })

  async function deleteImage(imageId: number) {
    await api.delete(`admin/products/${product.id}/images/${imageId}`)
    refreshProducts()
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    if (file) uploadImage.mutate(file)
  }

  return (
    <section aria-labelledby="images-title" className="space-y-3">
      <h2 id="images-title" className="text-lg font-semibold">
        Images
      </h2>
      {product.images.length === 0 && (
        <p className="text-sm text-muted-foreground">No images yet.</p>
      )}
      <ul className="flex flex-wrap gap-3">
        {product.images.map((image, index) => (
          <li key={image.id} className="space-y-2">
            <img
              src={image.url}
              alt={`${product.name}, image ${index + 1}`}
              className="size-32 rounded-md border object-cover"
            />
            {canManage && (
              <ConfirmButton
                aria-label={`Delete image ${index + 1}`}
                title="Delete image?"
                description="The image will be permanently removed."
                onConfirm={() => deleteImage(image.id)}
              >
                Delete
              </ConfirmButton>
            )}
          </li>
        ))}
      </ul>
      {canManage && (
        <form className="flex flex-wrap items-end gap-3" onSubmit={handleSubmit}>
          <TextField
            key={inputKey}
            label="Add image"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            required
            hint="JPG, PNG or WebP, up to 2 MB"
            onChange={(event) => setFile(event.target.files?.[0] ?? null)}
            error={fieldError(uploadImage.error, 'image')}
          />
          <Button type="submit" variant="outline" disabled={uploadImage.isPending}>
            Upload
          </Button>
        </form>
      )}
      <ErrorAlert error={uploadImage.error} />
    </section>
  )
}
