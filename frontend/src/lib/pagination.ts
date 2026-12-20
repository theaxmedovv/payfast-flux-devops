/** Joriy sahifa atrofidagi oyna: 1 ... 4 5 [6] 7 8 ... 20 ("gap" = o'tkazib yuborilgan oraliq). */
export function pageWindow(current: number, last: number): (number | 'gap')[] {
  const pages = new Set<number>([1, last, current - 1, current, current + 1])
  const sorted = [...pages].filter((page) => page >= 1 && page <= last).sort((a, b) => a - b)
  const result: (number | 'gap')[] = []

  sorted.forEach((page, index) => {
    const previous = sorted[index - 1]

    if (previous !== undefined && page - previous > 1) {
      result.push('gap')
    }

    result.push(page)
  })

  return result
}
