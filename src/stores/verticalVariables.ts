import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, VerticalVariable, Pagination } from '@/types'

interface VerticalVariablesState {
	verticalVariables: VerticalVariable[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
	varId: number | null
	vervarId: number | null
}

export const useVerticalVariablesStore = defineStore('verticalVariables', {
	state: (): VerticalVariablesState => ({
		verticalVariables: [],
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
		vervarId: null
	}),

	getters: {
		verticalVariableOptions: (state): { label: string; value: string }[] =>
			state.verticalVariables.map(v => ({
				value: String(v.vervar_id),
				label: `(${v.domain_id}:${v.var_id}:${v.vervar_id}) ${v.vervar}`
			}))
	},

	actions: {
		async fetchVerticalVariables(domainId?: string, varId?: number, vervarId?: number, append = false) {
			this.isLoading = true
			this.error = null

			this.domainId = domainId ?? null
			this.varId = varId ?? null
			this.vervarId = vervarId ?? null

			try {
				const response = await api.get<ApiResponse<VerticalVariable>>('/vertical_variables.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(varId ? { 'filters[var_id]': varId } : {}),
						...(vervarId ? { 'filters[vervar_id]': vervarId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.verticalVariables = append
						? [...this.verticalVariables, ...response.data.data.results]
						: response.data.data.results

					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch {
				this.error = 'Failed to fetch vertical variables. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getVerticalVariableById(domainId: string, varId: number, vervarId?: number): Promise<VerticalVariable | null> {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiSingleResponse<VerticalVariable>>('/vertical_variables.php', {
					params: {
						'filters[domain_id]': domainId,
						'filters[var_id]': varId,
						'filters[vervar_id]': vervarId
					}
				})

				if (response.data.status === 'success') {
					const verticalVariable = response.data.data
					if (
						!this.verticalVariables.find(
							v =>
								v.domain_id === verticalVariable.domain_id &&
								v.var_id === verticalVariable.var_id &&
								v.vervar_id === verticalVariable.vervar_id
						)
					) {
						this.verticalVariables.unshift(verticalVariable)
					}
					return verticalVariable
				} else {
					this.error = response.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch vertical variable.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		loadMoreVerticalVariables() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchVerticalVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined, true)
			}
		}
	}
})
