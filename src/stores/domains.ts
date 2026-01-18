import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, Domain, Pagination } from '@/types'

interface DomainsState {
	domains: Domain[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
}

export const useDomainsStore = defineStore('domains', {
	state: (): DomainsState => ({
		domains: [],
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
		error: null
	}),
	getters: {
		domainOptions: (state): { label: string; value: string }[] =>
			state.domains.map(d => ({
				value: d.domain_id,
				label: `(${d.domain_id}) ${d.domain_name}`
			}))
	},
	actions: {
		async fetchDomains(append = false) {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiResponse<Domain>>('/domains.php', {
					params: {
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`
					}
				})

				if (response.data.status === 'success') {
					const { results, pagination } = response.data.data
					this.domains = append ? [...this.domains, ...results] : results
					this.pagination = pagination!
				} else {
					this.error = response.data.message
				}
			} catch {
				this.error = 'Failed to fetch domains. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getDomainByDomainID(domainID: string): Promise<Domain | null> {
			this.isLoading = true
			this.error = null
			try {
				const res = await api.get<ApiSingleResponse<Domain>>(
					'/domains.php',
					{ params: { 'filters[domain_id]': domainID } }
				)

				if (res.data.status === 'success') {
					const domain = res.data.data
					if (!this.domains.find(d => d.domain_id === domain.domain_id)) {
						this.domains.unshift(domain)
					}
					return domain
				} else {
					this.error = res.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch domain.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(perPage: number) {
			this.pagination.per_page = perPage
			this.pagination.page = 1
			this.fetchDomains()
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchDomains()
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchDomains()
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchDomains()
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchDomains(false)
		},

		loadMoreDomains() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchDomains(true)
			}
		}
	}
})
