import axios from 'axios'

const api = axios.create({
	baseURL: import.meta.env.DEV ? '/proxy-api' : (import.meta.env.VITE_API_BASE_URL || 'https://siskurtannas.lemhannas.go.id/bps-api/api'),
	headers: {
		'Content-Type': 'application/json',
	},
	timeout: 60000,
})

export default api
