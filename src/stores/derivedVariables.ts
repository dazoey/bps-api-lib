import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, DerivedVariable, Pagination } from '@/types'

interface DerivedVariablesState {
	derivedVariables: DerivedVariable[]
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

export const useDerivedVariablesStore = defineStore('derivedVariables', {
	state: (): DerivedVariablesState => ({
		derivedVariables: [],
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
		derivedVariableOptions: (state): { label: string; value: string }[] =>
			state.derivedVariables.map((dv) => ({
				value: String(dv.turvar_id),
				label: `(${dv.domain_id}:${dv.var_id}:${dv.turvar_id}) ${dv.turvar}`
			}))
	},

	actions: {
		async fetchDerivedVariables(domainId?: string, varId?: number, vervarId?: number, append = false) {
			try {
				this.isLoading = true
				this.error = null

				this.domainId = domainId ?? null
				this.varId = varId ?? null
				this.vervarId = vervarId ?? null

				const response = await api.get<ApiResponse<DerivedVariable>>('/derived_variables.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(varId ? { 'filters[var_id]': varId } : {}),
						...(vervarId ? { 'filters[turvar_id]': vervarId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.derivedVariables = append
						? [...this.derivedVariables, ...response.data.data.results]
						: response.data.data.results
					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch derived variables. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getDerivedVariableByDomainIDVarIDTurvarID(
			domainID: string,
			varID: number,
			turvarID: number
		): Promise<DerivedVariable | null> {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiSingleResponse<DerivedVariable>>('/derived_variables.php', {
					params: {
						'filters[domain_id]': domainID,
						'filters[var_id]': varID,
						'filters[turvar_id]': turvarID
					}
				})

				if (response.data.status === 'success') {
					const derivedVariable = response.data.data
					if (
						!this.derivedVariables.find(
							(dv) =>
								dv.domain_id === derivedVariable.domain_id &&
								dv.var_id === derivedVariable.var_id &&
								dv.turvar_id === derivedVariable.turvar_id
						)
					) {
						this.derivedVariables.unshift(derivedVariable)
					}
					return derivedVariable
				} else {
					this.error = response.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch derived variable.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined)
		},

		loadMoreDerivedVariables() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchDerivedVariables(this.domainId ?? undefined, this.varId ?? undefined, this.vervarId ?? undefined, true)
			}
		}
	}
})
