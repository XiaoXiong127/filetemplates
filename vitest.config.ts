import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  test: {
    environment: 'jsdom',
    deps: {
      optimizer: {
        web: {
          include: ['@nextcloud/vue']
        }
      }
    }
  }
})
