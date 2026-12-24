import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation, useNavigate, useParams } from 'react-router'
import { TextField } from '@/components/field'
import { ErrorAlert, LoadError, Loading, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { useMe } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import { formatMoney } from '@/lib/format'
import type { Cart, Data, Product } from '@/lib/types'
import { ProductPicture } from './ProductPicture'

export function ProductPage() {
  const { slug } = useParams()
  const productQuery = useQuery({
    queryKey: ['catalog', 'product', slug],
    queryFn: () => api.get<Data<Product>>(`products/${slug}`),
  })

  if (productQuery.isPending) return <Loading />
  if (!productQuery.data) {
    return <LoadError error={productQuery.error} onRetry={productQuery.refetch} />
  }

  const product = productQuery.data.data

  return <ProductDetail key={product.id} product={product} />
}

function ProductDetail({ product }: { product: Product }) {
  const meQuery = useMe()
  const navigate = useNavigate()
  const location = useLocation()
  const queryClient = useQueryClient()
  const [imageIndex, setImageIndex] = useState(0)
  const [quantity, setQuantity] = useState('1')
  const addToCart = useMutation({
    mutationFn: () =>
      api.post<Data<Cart>>('cart/items', {
        product_id: product.id,
        quantity: Number(quantity),
      }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['cart'] }),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    if (!meQuery.data) {
      navigate('/login', { state: { from: location.pathname } })
      return
    }
    addToCart.mutate()
  }

  let stockText = 'Out of stock'
  if (product.in_stock) stockText = `${product.stock} in stock`

  return (
    <article className="grid gap-8 md:grid-cols-2">
      <div className="space-y-2">
        <ProductPicture url={product.images[imageIndex]?.url} alt={product.name} />
        {product.images.length > 1 && (
          <div className="flex gap-2">
            {product.images.map((image, index) => (
              <button
                key={image.id}
                type="button"
                aria-label={`Show image ${index + 1}`}
                aria-pressed={index === imageIndex}
                className="w-16 rounded-md border-2 border-transparent aria-pressed:border-primary"
                onClick={() => setImageIndex(index)}
              >
                <ProductPicture url={image.url} alt="" />
              </button>
            ))}
          </div>
        )}
      </div>
      <div className="space-y-4">
        <Link
          to={`/?category=${product.category.slug}`}
          className="text-sm text-muted-foreground underline"
        >
          {product.category.name}
        </Link>
        <h1 className="text-2xl font-semibold">{product.name}</h1>
        <p className="text-xl font-semibold">{formatMoney(product.price_cents)}</p>
        <p className="text-sm text-muted-foreground">
          SKU {product.sku} · {stockText}
        </p>
        <p className="whitespace-pre-line">{product.description}</p>
        <form className="flex flex-wrap items-end gap-3" onSubmit={handleSubmit}>
          <TextField
            label="Quantity"
            type="number"
            min={1}
            max={Math.min(product.stock, 99)}
            required
            disabled={!product.in_stock}
            value={quantity}
            onChange={(event) => setQuantity(event.target.value)}
            error={fieldError(addToCart.error, 'quantity')}
          />
          <Button type="submit" disabled={!product.in_stock || addToCart.isPending}>
            Add to cart
          </Button>
        </form>
        <ErrorAlert error={addToCart.error} />
        <SuccessAlert show={addToCart.isSuccess}>
          Added to your cart.{' '}
          <Link to="/cart" className="underline">
            View cart
          </Link>
        </SuccessAlert>
      </div>
    </article>
  )
}
