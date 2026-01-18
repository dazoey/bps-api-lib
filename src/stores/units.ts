import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, Unit, Pagination } from '@/types'

interface UnitsState {
	units: Unit[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
}

export const useUnitsStore = defineStore('units', {
	state: (): UnitsState => ({
		units: [],
		pagination: {
			page: 1,
			pages: 1,
			per_page: 10,
			count: 0,
			total: 0
		},
		searchQuery: '',
		sortField: 'domain_id',
		sortDirection: 'ASC',
		isLoading: false,
		error: null,
		domainId: null
	}),

	getters: {
		unitOptions: (state): { label: string; value: number }[] =>
			state.units.map(u => ({
				value: u.unit_id,
				label: `(${u.domain_id}:${u.unit_id}) ${u.unit}`
			}))
	},

	actions: {
		async fetchUnits(domainId?: string, append = false) {
			try {
				this.isLoading = true
				this.error = null
				this.domainId = domainId ?? null

				const response = await api.get<ApiResponse<Unit>>('/units.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.units = append
						? [...this.units, ...response.data.data.results]
						: response.data.data.results

					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch units. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchUnits(this.domainId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchUnits(this.domainId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchUnits(this.domainId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchUnits(this.domainId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchUnits(this.domainId ?? undefined)
		},

		loadMoreUnits() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchUnits(this.domainId ?? undefined, true)
			}
		}
	}
})
