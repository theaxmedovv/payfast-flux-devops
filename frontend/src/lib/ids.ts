/** URL parametridan musbat butun ID; noto'g'ri bo'lsa null (API ham 18 xonadan uzun ID'ni 404 qiladi). */
export function parseId(value: string | null | undefined): number | null {
  if (!value || !/^\d{1,15}$/.test(value)) {
    return null
  }

  const id = Number(value)

  return id > 0 ? id : null
}
