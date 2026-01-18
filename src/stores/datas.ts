import api from '@/utils/api'
import type { DataItem } from '@/types'
import type { Pagination, ApiResponse } from '@/types'
import { defineStore } from 'pinia'

export const useDataStore = defineStore('data', {
	state: () => ({
		data: [] as DataItem[],
		pagination: {
			page: 1,
			pages: 1,
			per_page: 10,
			count: 0,
			total: 0
		} as Pagination,
		isLoading: false,
		error: null as string | null,

		// Filters with required defaults
		domainId: '0000',
		varId: 1,
		turvarId: null,
		vervarId: null,
		th: '119',
		turth: null
	}),

	actions: {
		async fetchData() {
			this.isLoading = true
			this.error = null

			try {
				const response = await api.get<ApiResponse<DataItem>>('/data.php', {
					params: {
						domain: this.domainId,
						var: this.varId,
						turvar: this.turvarId,
						vervar: this.vervarId,
						th: this.th,
						turth: this.turth,
						page: this.pagination.page
					}
				})

				if (response.data.status === 'success') {
					this.data = response.data.data.results
					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message || 'Failed to fetch data.'
				}
			} catch (err: any) {
				this.error = err.message || 'Unexpected error occurred.'
			} finally {
				this.isLoading = false
			}
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchData()
		},

		setFilter(
			name: 'domainId' | 'varId' | 'turvarId' | 'vervarId' | 'th' | 'turth',
			value: any
		) {
			(this as any)[name] = value
			this.pagination.page = 1
			this.fetchData()
		}
	}
})
