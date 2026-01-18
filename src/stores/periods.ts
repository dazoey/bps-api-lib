import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, Period, Pagination } from '@/types'

interface PeriodsState {
	periods: Period[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
	varId: number | null
	thId: string | null
}

export const usePeriodsStore = defineStore('periods', {
	state: (): PeriodsState => ({
		periods: [],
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
		domainId: null,
		varId: null,
		thId: null
	}),

	getters: {
		periodOptions: (state): { label: string; value: string }[] =>
			state.periods.map((p) => ({
				value: String(p.th_id),
				label: `(${p.domain_id}:${p.var_id}:${p.th_id}) ${p.th}`
			}))
	},

	actions: {
		async fetchPeriods(domainId?: string, varId?: number, thId?: string, append = false) {
			try {
				this.isLoading = true
				this.error = null
				this.domainId = domainId ?? null
				this.varId = varId ?? null
				this.thId = thId ?? null

				const response = await api.get<ApiResponse<Period>>('/periods.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(varId ? { 'filters[var_id]': varId } : {}),
						...(thId ? { 'filters[th_id]': thId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.periods = append
						? [...this.periods, ...response.data.data.results]
						: response.data.data.results
					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch periods. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getPeriodByDomainIDVarID(
			domainID: string,
			varID: number,
			thID: number
		): Promise<Period | null> {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiSingleResponse<Period>>('/periods.php', {
					params: {
						'filters[domain_id]': domainID,
						'filters[var_id]': varID,
						'filters[th_id]': thID
					}
				})

				if (response.data.status === 'success') {
					const period = response.data.data
					if (
						!this.periods.find(
							(p) =>
								p.domain_id === period.domain_id &&
								p.var_id === period.var_id &&
								p.th_id === period.th_id
						)
					) {
						this.periods.unshift(period)
					}
					return period
				} else {
					this.error = response.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch period.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined)
		},

		loadMorePeriods() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.thId ?? undefined, true)
			}
		}
	}
})
