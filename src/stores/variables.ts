import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, Variable, Pagination } from '@/types'

interface VariablesState {
	variables: Variable[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
	subId: number | null
	vervarId: string | null
}

export const useVariablesStore = defineStore('variables', {
	state: (): VariablesState => ({
		variables: [],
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
		subId: null,
		vervarId: null
	}),

	getters: {
		variableOptions: (state): { label: string; value: number }[] =>
			state.variables.map((v: Variable) => ({
				value: v.var_id,
				label: `(${v.domain_id}:${v.var_id}) ${v.title}`
			}))
	},

	actions: {
		async fetchVariables(
			domainId?: string,
			subId?: number,
			vervarId?: string,
			append = false
		) {
			this.isLoading = true
			this.error = null

			this.domainId = domainId ?? null
			this.subId = subId ?? null
			this.vervarId = vervarId ?? null

			try {
				const response = await api.get<ApiResponse<Variable>>('/variables.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(subId ? { 'filters[sub_id]': subId } : {}),
						...(vervarId ? { 'filters[var_id]': vervarId } : {})
					}
				})

				if (response.data.status === 'success') {
					const { results, pagination } = response.data.data
					this.variables = append ? [...this.variables, ...results] : results
					this.pagination = pagination!
				} else {
					this.error = response.data.message
				}
			} catch {
				this.error = 'Failed to fetch variables. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getVariableByDomainIDVarID(
			domainID: string,
			varID: number
		): Promise<Variable | null> {
			this.isLoading = true
			this.error = null
			try {
				const res = await api.get<ApiSingleResponse<Variable>>('/variables.php', {
					params: {
						'filters[domain_id]': domainID,
						'filters[var_id]': varID
					}
				})

				if (res.data.status === 'success') {
					const variable = res.data.data
					if (
						!this.variables.find(
							v =>
								v.domain_id === variable.domain_id &&
								v.var_id === variable.var_id
						)
					) {
						this.variables.unshift(variable)
					}
					return variable
				} else {
					this.error = res.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch variable.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined)
		},

		loadMoreVariables() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchVariables(this.domainId ?? undefined, this.subId ?? undefined, this.vervarId ?? undefined, true)
			}
		}
	}
})
