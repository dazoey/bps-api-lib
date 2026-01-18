import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, Subject, Pagination } from '@/types'

interface SubjectsState {
	subjects: Subject[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
	domainId: string | null
	subcatId: number | null
}

export const useSubjectsStore = defineStore('subjects', {
	state: (): SubjectsState => ({
		subjects: [],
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
		subcatId: null
	}),

	actions: {
		async fetchSubjects(domainId?: string, subcatId?: number, append = false) {
			try {
				this.isLoading = true
				this.error = null

				this.domainId = domainId ?? null
				this.subcatId = subcatId ?? null

				const response = await api.get<ApiResponse<Subject>>('/subjects.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page,
						...(domainId ? { 'filters[domain_id]': domainId } : {}),
						...(subcatId ? { 'filters[subcat_id]': subcatId } : {})
					}
				})

				if (response.data.status === 'success') {
					this.subjects = append
						? [...this.subjects, ...response.data.data.results]
						: response.data.data.results

					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch subjects. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		setItemsPerPage(itemsPerPage: number) {
			this.pagination.per_page = itemsPerPage
			this.pagination.page = 1
			this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined)
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined)
		},

		setSearchQuery(searchQuery: string) {
			this.searchQuery = searchQuery
			this.pagination.page = 1
			this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined)
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined)
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined)
		},

		loadMoreSubjects() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchSubjects(this.domainId ?? undefined, this.subcatId ?? undefined, true)
			}
		}
	}
})
