import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.LARAVEL_PROXY_TARGET || 'http://127.0.0.1:8011'
  const proxy = Object.fromEntries(
    ['/api', '/sanctum', '/dashboard/session'].map(path => [path, { target }]),
  )
  return {
    plugins: [react(), tailwindcss()],
    server: { proxy },
    preview: { proxy },
  }
})
