import { defineStore } from 'pinia'
import api from '@/utils/api'
import type { ApiResponse, ApiSingleResponse, ItemKuesioner, Pagination } from '@/types'

interface ItemKuesionerState {
	itemKuesioners: ItemKuesioner[]
	pagination: Pagination
	searchQuery: string
	sortField: string
	sortDirection: 'ASC' | 'DESC'
	isLoading: boolean
	error: string | null
}

export const useItemKuesionerStore = defineStore('itemKuesioner', {
	state: (): ItemKuesionerState => ({
		itemKuesioners: [],
		pagination: {
			page: 1,
			pages: 1,
			per_page: 10,
			count: 0,
			total: 0
		},
		searchQuery: '',
		sortField: 'id_itemkuesioner',
		sortDirection: 'ASC',
		isLoading: false,
		error: null
	}),

	getters: {
		itemKuesionerOptions: (state): { value: number; label: string }[] =>
			state.itemKuesioners.map((item: ItemKuesioner) => ({
				value: item.id_itemkuesioner,
				label: `(${item.id_pertanyaan}) ${stripHtml(item.pertanyaan)}`
			}))
	},

	actions: {
		async fetchItemKuesioners(append = false) {
			this.isLoading = true
			this.error = null

			try {
				const response = await api.get<ApiResponse<ItemKuesioner>>('/item_kuesioner.php', {
					params: {
						search: this.searchQuery,
						sort: `${this.sortField} ${this.sortDirection}`,
						page: this.pagination.page,
						per_page: this.pagination.per_page
					}
				})

				if (response.data.status === 'success') {
					this.itemKuesioners = append
						? [...this.itemKuesioners, ...response.data.data.results]
						: response.data.data.results
					this.pagination = response.data.data.pagination
				} else {
					this.error = response.data.message
				}
			} catch (error) {
				this.error = 'Failed to fetch item kuesioner. Please try again.'
			} finally {
				this.isLoading = false
			}
		},

		async getItemKuesionerById(id_itemkuesioner: number): Promise<ItemKuesioner | null> {
			this.isLoading = true
			this.error = null
			try {
				const response = await api.get<ApiSingleResponse<ItemKuesioner>>('/item_kuesioner.php', {
					params: { 'filters[id_itemkuesioner]': id_itemkuesioner }
				})

				if (response.data.status === 'success') {
					const itemKuesioner = response.data.data
					if (!this.itemKuesioners.find(i => i.id_itemkuesioner === itemKuesioner.id_itemkuesioner)) {
						this.itemKuesioners.unshift(itemKuesioner)
					}
					return itemKuesioner
				} else {
					this.error = response.data.message
					return null
				}
			} catch (err: any) {
				this.error = err.message || 'Failed to fetch item kuesioner.'
				return null
			} finally {
				this.isLoading = false
			}
		},

		setSearchQuery(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchItemKuesioners()
		},

		setCurrentPage(page: number) {
			this.pagination.page = page
			this.fetchItemKuesioners()
		},

		setItemsPerPage(perPage: number) {
			this.pagination.per_page = perPage
			this.pagination.page = 1
			this.fetchItemKuesioners()
		},

		sortData(field: string) {
			if (this.sortField === field) {
				this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC'
			} else {
				this.sortField = field
				this.sortDirection = 'ASC'
			}
			this.fetchItemKuesioners()
		},

		searchForFilter(query: string) {
			this.searchQuery = query
			this.pagination.page = 1
			this.fetchItemKuesioners(false)
		},

		loadMoreItemKuesioners() {
			if (this.pagination.page < this.pagination.pages && !this.isLoading) {
				this.pagination.page += 1
				this.fetchItemKuesioners(true)
			}
		}
	}
})

function stripHtml(html: string): string {
	const div = document.createElement('div')
	div.innerHTML = html
	return div.textContent || div.innerText || ''
}
