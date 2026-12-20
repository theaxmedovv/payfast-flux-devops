import { mockFetch } from './fetch-mock'

/** Layout har doim /health'ni so'raydi; testlar shuni har safar yozmasligi uchun. */
export function healthyApi() {
  const api = mockFetch()
  api.on('GET', '/health', { json: { status: 'ok', checks: { database: 'ok', cache: 'ok' }, version: '1.0.0' } })

  return api
}
