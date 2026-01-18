import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueJsx from '@vitejs/plugin-vue-jsx'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
    base: "/bps-api/",
    plugins: [
        vue(),
        vueJsx(),
        vueDevTools(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./src', import.meta.url))
        },
    },
	server: {
		proxy: {
			'/proxy-api': {
				target: 'https://siskurtannas.lemhannas.go.id',
				changeOrigin: true,
				secure: false,
				rewrite: (path) => path.replace(/^\/proxy-api/, '/bps-api/api')
			}
		}
	}
})
