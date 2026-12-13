import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'

/** Qiymat o'zgarishi to'xtagandan keyin `delay` ms o'tgach yangilanadi (qidiruvda har harfga so'rov ketmasligi uchun). */
export function useDebouncedValue<T>(value: T, delay = 300): T {
  const [debounced, setDebounced] = useState(value)

  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), delay)

    return () => window.clearTimeout(timer)
  }, [value, delay])

  return debounced
}

export function usePageTitle(title: string): void {
  useEffect(() => {
    document.title = `${title} - Flux Kutubxona`
  }, [title])
}

/** URL'dagi ?page= ni o'qish va yozish; boshqa parametrlar saqlanadi. */
export function usePageParam(): [number, (page: number) => void] {
  const [params, setParams] = useSearchParams()
  const raw = Number(params.get('page'))
  const page = Number.isInteger(raw) && raw >= 1 ? raw : 1

  const setPage = (next: number) => {
    setParams(
      (current) => {
        const copy = new URLSearchParams(current)

        if (next <= 1) {
          copy.delete('page')
        } else {
          copy.set('page', String(next))
        }

        return copy
      },
      { replace: false },
    )
  }

  return [page, setPage]
}
