import { useSearchParams } from 'react-router'

export function useListParams() {
  const [params, setParams] = useSearchParams()

  return {
    get: (key: string) => params.get(key) ?? '',
    page: Math.max(1, Number(params.get('page')) || 1),
    update(changes: Record<string, string>) {
      setParams((current) => {
        const next = new URLSearchParams(current)
        if (!('page' in changes)) next.delete('page')
        for (const [key, value] of Object.entries(changes)) {
          if (value) next.set(key, value)
          else next.delete(key)
        }
        return next
      })
    },
  }
}
