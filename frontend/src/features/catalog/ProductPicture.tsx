export function ProductPicture({ url, alt }: { url: string | null | undefined; alt: string }) {
  if (!url) {
    return (
      <div className="flex aspect-square w-full items-center justify-center rounded-md bg-muted text-xs text-muted-foreground">
        No image
      </div>
    )
  }

  return (
    <img
      src={url}
      alt={alt}
      loading="lazy"
      className="aspect-square w-full rounded-md object-cover"
    />
  )
}
