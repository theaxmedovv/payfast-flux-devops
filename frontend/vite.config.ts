import react from '@vitejs/plugin-react'
import { loadEnv } from 'vite'
import { defineConfig } from 'vitest/config'

// Brauzer API'ga faqat shu originning o'zi orqali murojaat qiladi (/api va /health),
// shuning uchun CORS kerak emas. Dev va preview rejimida so'rovlar VITE_API_TARGET'ga proksilanadi;
// production'da buni nginx qiladi (nginx/default.conf.template).
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.VITE_API_TARGET || 'http://localhost:8080'

  const proxy = {
    '/api': { target, changeOrigin: true },
    '/health': { target, changeOrigin: true },
  }

  return {
    plugins: [react()],
    server: {
      host: true,
      port: 5173,
      proxy,
      // Windows bind mount ichidagi Docker konteynerida fayl hodisalari kelmaydi.
      watch: env.VITE_USE_POLLING === 'true' ? { usePolling: true, interval: 300 } : undefined,
    },
    preview: { host: true, port: 4173, proxy },
    build: { sourcemap: false, target: 'es2022' },
    test: {
      environment: 'jsdom',
      setupFiles: ['./src/test/setup.ts'],
      css: false,
      restoreMocks: true,
      unstubGlobals: true,
      clearMocks: true,
      testTimeout: 15000,
    },
  }
})
