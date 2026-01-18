<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="derivedPeriodsStore.derivedPeriods"
				:total-items="derivedPeriodsStore.pagination.total"
				:items-per-page="derivedPeriodsStore.pagination.per_page"
				:current-page="derivedPeriodsStore.pagination.page"
				:search-query="derivedPeriodsStore.searchQuery"
				:sort-field="derivedPeriodsStore.sortField"
				:sort-direction="derivedPeriodsStore.sortDirection"
				:is-loading="derivedPeriodsStore.isLoading"
				:error="derivedPeriodsStore.error"
				:row-key="'turth_id'"
				@update:current-page="derivedPeriodsStore.setCurrentPage"
				@update:items-per-page="derivedPeriodsStore.setItemsPerPage"
				@update:search-query="(value) => derivedPeriodsStore.setSearchQuery(value ?? '')"
				@sort="derivedPeriodsStore.sortData"
			>
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter
							label="Domain"
							:options="domainsStore.domainOptions"
							:is-loading="domainsStore.isLoading"
							:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
							v-model="selectedDomainId"
							placeholder="Pilih Domain"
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
					<div>
						<span class="text-gray-500 dark:text-gray-400 mr-2">({{ item.domain_id }})</span>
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
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'

import { useDerivedPeriodsStore } from '@/stores/derivedPeriods'
import { useDomainsStore } from '@/stores/domains'
import { useVariablesStore } from '@/stores/variables'

import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Derived Periods')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'var_id', label: 'Variable', sortable: true },
	{ field: 'turth_id', label: 'Turtahun ID', sortable: true },
	{ field: 'turth', label: 'Title', sortable: true },
	{ field: 'group_turth_id', label: 'Group ID', sortable: false },
	{ field: 'name_group_turth', label: 'Group Name', sortable: false }
]

const route = useRoute()
const derivedPeriodsStore = useDerivedPeriodsStore()
const domainsStore = useDomainsStore()
const variablesStore = useVariablesStore()

const selectedDomainId = ref('')
const selectedVariableId = ref('')

// Watchers
watch(selectedDomainId, (domainId) => {
	variablesStore.fetchVariables(domainId || undefined)
	selectedVariableId.value = ''
	updateDerivedPeriods()
	updateUrl()
})

watch(selectedVariableId, () => {
	updateDerivedPeriods()
	updateUrl()
})

function updateDerivedPeriods() {
	derivedPeriodsStore.pagination.page = 1
	derivedPeriodsStore.fetchDerivedPeriods(
		selectedDomainId.value ?? undefined,
		selectedVariableId.value ? Number(selectedVariableId.value) : undefined
	)
}

function updateUrl() {
	const params = new URLSearchParams()
	if (selectedDomainId.value) params.set('domain_id', selectedDomainId.value)
	if (selectedVariableId.value) params.set('var_id', selectedVariableId.value)
	history.pushState({}, '', params.toString() ? `/derived-periods?${params}` : '/derived-periods')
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
			derivedPeriodsStore.fetchDerivedPeriods(domainId, Number(varId) ?? undefined)
		})
	} else {
		derivedPeriodsStore.fetchDerivedPeriods()
	}
})
</script>
