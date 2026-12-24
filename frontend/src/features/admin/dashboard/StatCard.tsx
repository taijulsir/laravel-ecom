export function StatCard({ title, value }: { title: string; value: string | number }) {
  return (
    <div className="rounded-lg border p-4">
      <dt className="text-sm text-muted-foreground">{title}</dt>
      <dd className="text-2xl font-semibold">{value}</dd>
    </div>
  )
}
