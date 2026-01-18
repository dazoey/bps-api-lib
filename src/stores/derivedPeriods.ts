import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, DerivedPeriod, Pagination } from '@/types'

interface DerivedPeriodsState {
	derivedPeriods: DerivedPeriod[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
	varId: number | null
	turthId: string | null
}

export const useDerivedPeriodsStore = defineStore('derivedPeriods', {
	state: (): DerivedPeriodsState => ({
		derivedPeriods: [],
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
		turthId: null
	}),

	getters: {
		derivedPeriodOptions: (state): { label: string; value: string }[] =>
			state.derivedPeriods.map((dp) => ({
				value: String(dp.turth_id),
				label: `(${dp.domain_id}:${dp.var_id}:${dp.turth_id}) ${dp.turth}`
			}))
	},

	actions: {
		async fetchDerivedPeriods(domainId?: string, varId?: number, turthId?: string, append = false) {
			try {
				this.isLoading = true
				this.error = null

				this.domainId = domainId ?? null
				this.varId = varId ?? null
				this.turthId = turthId ?? null

				const response = await api.get<ApiResponse<DerivedPeriod>>('/derived_periods.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(varId ? { 'filters[var_id]': varId } : {}),
						...(turthId ? { 'filters[turth_id]': turthId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.derivedPeriods = append
						? [...this.derivedPeriods, ...response.data.data.results]
						: response.data.data.results
					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch derived periods. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getDerivedPeriodByDomainIDVarIDTurthID(
			domainID: string,
			varID: number,
			turthID: number
		): Promise<DerivedPeriod | null> {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiSingleResponse<DerivedPeriod>>('/derived_periods.php', {
					params: {
						'filters[domain_id]': domainID,
						'filters[var_id]': varID,
						'filters[turth_id]': turthID
					}
				})

				if (response.data.status === 'success') {
					const derivedPeriod = response.data.data
					if (
						!this.derivedPeriods.find(
							(dp) =>
								dp.domain_id === derivedPeriod.domain_id &&
								dp.var_id === derivedPeriod.var_id &&
								dp.turth_id === derivedPeriod.turth_id
						)
					) {
						this.derivedPeriods.unshift(derivedPeriod)
					}
					return derivedPeriod
				} else {
					this.error = response.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch derived period.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined)
		},

		loadMoreDerivedPeriods() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchDerivedPeriods(this.domainId ?? undefined, this.varId ?? undefined, this.turthId ?? undefined, true)
			}
		}
	}
})
