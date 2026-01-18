import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, MappingItem, Pagination } from '@/types'

interface FilterState {
	id: number | null
	id_itemkuesioner: number | null
	domain: string | null
	var: string | null
	vervar: string | null
	turvar: string | null
	val_tahun: string | null
	val_turtahun: string | null
}

interface MappingsState {
	mappings: MappingItem[]
	pagination: Pagination
	searchQuery: string | null
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	filters: FilterState
}

export const useMappingsStore = defineStore('mappings', {
	state: (): MappingsState => ({
		mappings: [],
		pagination: { page: 1, pages: 1, per_page: 10, count: 0, total: 0 },
		searchQuery: '',
		sortField: 'id',
		sortDirection: 'ASC',
		isLoading: false,
		error: null,
		filters: {
			id: null,
			id_itemkuesioner: null,
			domain: null,
			var: null,
			vervar: null,
			turvar: null,
			val_tahun: null,
			val_turtahun: null,
		}
	}),

	getters: {
		requestParams(state): Record<string, any> {
			const params: any = {
				search: state.searchQuery,
				sort: `${state.sortField} ${state.sortDirection}`,
				page: state.pagination.page,
				per_page: state.pagination.per_page
			}
			const filterParams: Record<string, any> = {}
			Object.entries(state.filters).forEach(([key, value]) => {
				if (value != null && value !== '') {
					filterParams[key] = value
				}
			})
			if (Object.keys(filterParams).length) {
				params.filters = filterParams
			}
			return params
		}
	},

	actions: {
		async fetchMappings(append = false) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiResponse<MappingItem>>('/mapping.php', { params: this.requestParams })
				if (response.data.status === 'success') {
					const { results, pagination } = response.data.data
					this.mappings = append ? [...this.mappings, ...results] : results
					this.pagination = pagination
				} else {
					this.error = response.data.message
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch mappings'
			} finally {
				this.isLoading = false
			}
		},

		async getMappingById(id: number): Promise<MappingItem | null> {
			this.isLoading = true
			this.error = null
			try {
				const res = await api.get<ApiSingleResponse<MappingItem>>(
					'/mapping.php',
					{ params: { 'filters[id]': id } }
				)

				if (res.data.status === 'success') {
					return res.data.data
				} else {
					this.error = res.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message
				return null
			} finally {
				this.isLoading = false
			}
		},

		async createMapping(payload: Partial<MappingItem>) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.post<ApiResponse<{ id: number }>>('/mapping.php', payload)
				if (response.data.status !== 'success') {
					this.error = response.data.message
					throw new Error(response.data.message)
				}
				await this.fetchMappings()
				return response.data
			} finally {
				this.isLoading = false
			}
		},

		async updateMapping(id: number, payload: Partial<MappingItem>) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.put<ApiResponse<MappingItem>>('/mapping.php', payload, {
					params: { id }
				})
				if (response.data.status !== 'success') {
					this.error = response.data.message
					throw new Error(response.data.message)
				}
				await this.fetchMappings()
				return response.data
			} finally {
				this.isLoading = false
			}
		},

		async deleteMapping(id: number) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.delete<ApiResponse<null>>('/mapping.php', { params: { id } })
				if (response.data.status !== 'success') {
					this.error = response.data.message
					throw new Error(response.data.message)
				}
				this.mappings = this.mappings.filter(m => m.id !== id)
			} finally {
				this.isLoading = false
			}
		},

		async syncMapping(id: number) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.post<ApiResponse<null>>('/mapping.php',
					{ id, "sync": "true" }
				)
				if (response.data.status !== 'success') {
					this.error = response.data.message
					throw new Error(response.data.message)
				}

				return response.data;
			} finally {
				this.isLoading = false
			}
		},

		setSearchQuery(query: string | null) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchMappings()
		},

		setSortField(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchMappings()
		},

		setPage(page: number) {
			this.pagination.page = page
			this.fetchMappings()
		},

		setPerPage(perPage: number) {
			this.pagination.per_page = perPage
			this.pagination.page = 1
			this.fetchMappings()
		},

		setFilter<K extends keyof FilterState>(key: K, value: FilterState[K], options: { fetch?: boolean } = { fetch: true }) {
			this.filters[key] = value
			this.pagination.page = 1

			if (options.fetch) {
				this.fetchMappings()
			}
		},

		async loadMore() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page++
				await this.fetchMappings(true)
			}
		}
	}
})
