<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="periodsStore.periods"
				:total-items="periodsStore.pagination.total"
				:items-per-page="periodsStore.pagination.per_page"
				:current-page="periodsStore.pagination.page"
				:search-query="periodsStore.searchQuery"
				:sort-field="periodsStore.sortField"
				:sort-direction="periodsStore.sortDirection"
				:is-loading="periodsStore.isLoading"
				:error="periodsStore.error"
				:row-key="'th_id'"
				@update:current-page="periodsStore.setCurrentPage"
				@update:items-per-page="periodsStore.setItemsPerPage"
				@update:search-query="(value) => periodsStore.setSearchQuery(value ?? '')"
				@sort="periodsStore.sortData"
			>
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter
							label="Domain"
							:options="domainsStore.domainOptions"
							:is-loading="domainsStore.isLoading"
							:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
							v-model="selectedDomainId"
							placeholder="Select Domain"
							@search="domainsStore.searchForFilter"
							@load-more="domainsStore.loadMoreDomains"
						/>

						<SelectFilter
							label="Variable"
							:options="variablesStore.variableOptions"
							:is-loading="variablesStore.isLoading"
							:has-more="variablesStore.pagination.page < variablesStore.pagination.pages"
							v-model="selectedVariableId"
							placeholder="Select Variable"
							@search="variablesStore.searchForFilter"
							@load-more="variablesStore.loadMoreVariables"
						/>
					</div>
				</template>

				<template #cell-domain_id="{ item }">
					<div class="flex flex-col">
						<span class="text-sm text-gray-500 dark:text-gray-400 mr-2">({{ item.domain_id }})</span>
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.domain_name }}</span>
					</div>
				</template>

				<template #cell-var_id="{ item }">
					<div v-tooltip="stripHtml(item.var_title)">
						<button
							class="px-2 py-1 border border-gray-500 rounded text-gray-800 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none">
							{{ item.var_id }}
						</button>
					</div>
				</template>
			</Table>
		</div>
	</AdminLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, computed } from 'vue'
import { useRoute } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'

import { usePeriodsStore } from '@/stores/periods'
import { useDomainsStore } from '@/stores/domains'
import { useVariablesStore } from '@/stores/variables'

import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Periods')
const route = useRoute()
const periodsStore = usePeriodsStore()
const domainsStore = useDomainsStore()
const variablesStore = useVariablesStore()

// Columns
const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'var_id', label: 'Variable', sortable: true },
	{ field: 'th_id', label: 'Period ID', sortable: true },
	{ field: 'th', label: 'Period', sortable: true }
]

// Filters
const selectedDomainId = ref('')
const selectedVariableId = ref('')

// Watchers
watch(selectedDomainId, (domainId) => {
	variablesStore.fetchVariables(domainId || undefined)
	selectedVariableId.value = ''
	updatePeriods()
	updateUrl()
})

watch(selectedVariableId, () => {
	updatePeriods()
	updateUrl()
})

function updatePeriods() {
	periodsStore.pagination.page = 1
	periodsStore.fetchPeriods(
		selectedDomainId.value || undefined,
		selectedVariableId.value ? Number(selectedVariableId.value) : undefined
	)
}

function updateUrl() {
	const params = new URLSearchParams()
	if (selectedDomainId.value) params.set('domain_id', selectedDomainId.value)
	if (selectedVariableId.value) params.set('var_id', selectedVariableId.value)
	history.pushState({}, '', params.toString() ? `/periods?${params}` : '/periods')
}

function stripHtml(html: string): string {
	const tmp = document.createElement('div')
	tmp.innerHTML = html
	return tmp.textContent?.replace(/\s+/g, ' ').trim() || ''
}

// Initial load
onMounted(() => {
	const domainId = (route.query.domain_id as string) || ''
	const varId = (route.query.var_id as string) || ''

	selectedDomainId.value = domainId
	selectedVariableId.value = varId

	domainsStore.fetchDomains()
	variablesStore.fetchVariables()
	if (domainId) {
		variablesStore.fetchVariables(domainId).then(() => {
			periodsStore.fetchPeriods(domainId, Number(varId))
		})
	} else {
		periodsStore.fetchPeriods()
	}
})
</script>
