<template>
	<!-- Error Message -->
	<Alert
		v-if="error"
		variant="error"
		title="Error"
		:message="error"
		:showLink="false"
	/>
	<div class="overflow-visible rounded-lg border border-gray-200 bg-white pt-3 dark:border-gray-800 dark:bg-white/[0.03]">
		<!-- Filter Slot -->
    	<slot name="filters"></slot>

		<!-- Search and Items Per Page -->
		<div class="flex flex-col gap-5 px-6 mb-2 sm:flex-row sm:items-center sm:justify-between">
			<div class="flex items-center gap-3">
				<span class="text-sm text-gray-500 dark:text-gray-400">Show</span>
				<div class="relative z-20">
					<select v-model="localItemsPerPage" @change="updateItemsPerPage"
						class="w-full py-1 pl-3 pr-8 text-sm text-gray-800 bg-transparent border border-gray-300 rounded-lg appearance-none dark:bg-dark-900 h-8 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
						<option value="10">10</option>
						<option value="20">20</option>
						<option value="50">50</option>
					</select>
					<span
						class="absolute z-30 text-gray-500 -translate-y-1/2 pointer-events-none right-2 top-1/2 dark:text-gray-400">
						<svg class="stroke-current" width="16" height="16" viewBox="0 0 16 16" fill="none"
							xmlns="http://www.w3.org/2000/svg">
							<path d="M3.8335 5.9165L8.00016 10.0832L12.1668 5.9165" stroke="" stroke-width="1.2"
								stroke-linecap="round" stroke-linejoin="round" />
						</svg>
					</span>
				</div>
			</div>
			<div class="flex flex-col gap-3 sm:flex-row sm:items-center">
				<form @submit.prevent>
					<div class="relative">
						<button class="absolute -translate-y-1/2 left-4 top-1/2" type="button">
							<SearchIcon />
						</button>
						<input v-model="localSearchQuery" @input="debouncedUpdateSearch" type="text" placeholder="Search..."
							class="dark:bg-dark-900 h-10 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-[42px] pr-4 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800 xl:w-[300px]" />
						<button
							v-if="localSearchQuery"
							@click="clearSearch"
							class="absolute -translate-y-1/2 right-4 top-1/2 text-gray-500 dark:text-gray-400"
							type="button"
						>
							<svg
							class="w-4 h-4"
							viewBox="0 0 20 20"
							fill="currentColor"
							xmlns="http://www.w3.org/2000/svg"
							>
							<path
								fill-rule="evenodd"
								d="M10 8.586L13.536 5.05a1 1 0 011.414 1.414L11.414 10l3.536 3.536a1 1 0 01-1.414 1.414L10 11.414l-3.536 3.536a1 1 0 01-1.414-1.414L8.586 10 5.05 6.464a1 1 0 011.414-1.414L10 8.586z"
								clip-rule="evenodd"
							/>
							</svg>
						</button>
					</div>
				</form>
			</div>
		</div>

		<!-- Table -->
		<div class="overflow-x-auto">
			<table class="min-w-full">
				<thead>
					<tr class="border-y border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
						<th v-for="column in columns" :key="column.field" class="px-5 py-3 text-left sm:px-6"
							:class="{ 'cursor-pointer': column.sortable }"
							@click="column.sortable && emit('sort', column.field)">
							<p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
								{{ column.label }}
								<span v-if="column.sortable">{{ sortIndicator(column.field) }}</span>
							</p>
						</th>
					</tr>
				</thead>
				<tbody class="divide-y divide-gray-200 dark:divide-gray-700">
					<!-- Loading State -->
					<tr v-if="isLoading">
						<td :colspan="columns.length" class="px-5 py-4 text-center">
							<div class="flex items-center justify-center">
								<div
									class="animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-brand-500 dark:border-brand-300">
								</div>
							</div>
						</td>
					</tr>
					<!-- Data Rows -->
					<tr v-else-if="data.length" v-for="item in data" :key="item[props.rowKey]"
						class="border-t border-gray-100 dark:border-gray-800">
						<td
							v-for="column in columns"
							:key="column.field"
							class="px-5 py-2 sm:px-6"
						>
							<slot
								v-if="$slots[`cell-${column.field}`]"
								:name="`cell-${column.field}`"
								:item="item"
							/>
							<span
								v-else
								class="block font-medium text-gray-800 text-theme-sm dark:text-white/90"
							>
								{{ item[column.field] }}
							</span>
						</td>
					</tr>
					<!-- Empty State -->
					<tr v-else>
						<td :colspan="columns.length" class="px-5 py-4 text-center text-gray-500 dark:text-gray-400">
							No Data Available
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- Pagination -->
		<div v-if="data.length && !isLoading" class="p-2 border-t border-gray-100 dark:border-gray-800 sm:p-2">
			<div class="flex flex-col sm:flex-row justify-between">
				<div class="flex items-center justify-center px-4">
					<p
						class="text-sm font-medium text-center text-gray-500 dark:text-gray-400 xl:border-b-0 xl:pb-0 xl:text-left">
						Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to
						{{ Math.min(currentPage * itemsPerPage, totalItems) }} of
						{{ totalItems }} entries
					</p>
				</div>
				<div class="space-y-5">
					<div class="flex items-center justify-between gap-2 px-6 py-2 sm:justify-normal">
						<button @click="changePage(currentPage - 1)" :disabled="currentPage === 1"
							class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white p-2 sm:p-2 text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed">
							<ChevronLeftIcon />
						</button>
						<span class="block text-sm font-medium text-gray-700 dark:text-gray-400 sm:hidden">
							Page {{ currentPage }} of {{ totalPages }}
						</span>
						<ul class="hidden items-center gap-0.5 sm:flex">
							<li v-for="(page, index) in paginationRange" :key="index">
								<a
									v-if="typeof page === 'number'"
									href="#"
									@click.prevent="changePage(page)"
									:class="[
										'flex items-center justify-center w-9 h-9 text-sm font-medium rounded-lg',
										currentPage === page
											? 'text-white bg-brand-500 hover:bg-brand-600'
											: 'text-gray-700 hover:bg-brand-500 hover:text-white dark:text-gray-400 dark:hover:text-white',
									]"
								>
									{{ page }}
								</a>
								<span
									v-else
									class="flex items-center justify-center w-9 h-9 text-sm font-medium text-gray-500 dark:text-gray-400"
								>
									...
								</span>
							</li>
						</ul>
						<button @click="changePage(currentPage + 1)" :disabled="currentPage === totalPages"
							class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white p-2 sm:p-2 text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed">
							<ChevronRightIcon />
						</button>
					</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import { debounce } from 'lodash'
import type { TableColumn } from '@/types'
import ChevronLeftIcon from '@/icons/ChevronLeftIcon.vue'
import ChevronRightIcon from '@/icons/ChevronRightIcon.vue'
import SearchIcon from '@/icons/SearchIcon.vue'
import Alert from '../ui/Alert.vue'

const props = defineProps<{
	columns: TableColumn[]
	data: any[]
	totalItems: number
	itemsPerPage: number
	currentPage: number
	searchQuery: string | null
	isLoading: boolean
	error: string | null
	sortField: string | null
	sortDirection: 'ASC' | 'DESC' | null
	rowKey: string
}>()

const emit = defineEmits<{
	(e: 'update:currentPage', value: number): void
	(e: 'update:itemsPerPage', value: number): void
	(e: 'update:searchQuery', value: string | null): void
	(e: 'sort', field: string): void
}>()

const localCurrentPage = ref(props.currentPage)
const localItemsPerPage = ref(props.itemsPerPage)
const localSearchQuery = ref(props.searchQuery)
const sortIndicator = (field: string) =>
  	props.sortField !== field ? '⇅' : props.sortDirection === 'ASC' ? '↑' : '↓'

const totalPages = computed(() => Math.ceil(props.totalItems / props.itemsPerPage))

const paginationRange = computed(() => {
	const total = totalPages.value
	if (total <= 1) return [1]

	const range: (number | string)[] = []
	const edge = 2
	const delta = 1

	range.push(1)

	if (props.currentPage > edge + delta + 1) {
		range.push('...')
	}

	const left = Math.max(2, props.currentPage - delta)
	const right = Math.min(total - 1, props.currentPage + delta)
	for (let i = left; i <= right; i++) {
		range.push(i)
	}

	if (props.currentPage < total - edge - delta) {
		range.push('...')
	}

	if (total > 1) {
		range.push(total)
	}

	return range
})
const debouncedUpdateSearch = debounce(() => {
	emit('update:searchQuery', localSearchQuery.value)
}, 300)

const changePage = (page: number) => {
	if (page >= 1 && page <= totalPages.value) {
		localCurrentPage.value = page
		emit('update:currentPage', page)
	}
}

const updateItemsPerPage = () => {
	emit('update:itemsPerPage', Number(localItemsPerPage.value))
}

const clearSearch = () => {
	localSearchQuery.value = ''
	debouncedUpdateSearch()
}

watch(localItemsPerPage, (newValue) => emit('update:itemsPerPage', newValue))
watch(localCurrentPage, (newValue) => emit('update:currentPage', newValue))
watch(
	() => props.currentPage,
	(v) => (localCurrentPage.value = v)
)
watch(
	() => props.itemsPerPage,
	(v) => (localItemsPerPage.value = v)
)

watch(
	() => props.searchQuery,
	(v) => (localSearchQuery.value = v)
)

</script>

<style scoped>
/* Add any additional styles here if needed */
</style>
