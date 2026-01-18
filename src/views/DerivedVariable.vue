<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />

		<div class="space-y-5 sm:space-y-6">
			<Table :columns="columns" :data="derivedVariablesStore.derivedVariables"
				:total-items="derivedVariablesStore.pagination.total"
				:items-per-page="derivedVariablesStore.pagination.per_page"
				:current-page="derivedVariablesStore.pagination.page" :search-query="derivedVariablesStore.searchQuery"
				:sort-field="derivedVariablesStore.sortField" :sort-direction="derivedVariablesStore.sortDirection"
				:is-loading="derivedVariablesStore.isLoading" :error="derivedVariablesStore.error"
				:row-key="'turvar_id'" @update:current-page="derivedVariablesStore.setCurrentPage"
				@update:items-per-page="derivedVariablesStore.setItemsPerPage"
				@update:search-query="val => derivedVariablesStore.setSearchQuery(val ?? '')" @sort="derivedVariablesStore.sortData">
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter label="Domain" :options="domainOptions" :is-loading="domainsStore.isLoading"
							:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
							v-model="selectedDomainId" placeholder="Select Domain"
							@search="domainsStore.searchForFilter" @load-more="domainsStore.loadMoreDomains" />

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
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'
import { useDerivedVariablesStore } from '@/stores/derivedVariables'
import { useDomainsStore } from '@/stores/domains'
import { useVariablesStore } from '@/stores/variables'
import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Derived Variables')
const derivedVariablesStore = useDerivedVariablesStore()
const domainsStore = useDomainsStore()
const variablesStore = useVariablesStore()

const selectedDomainId = ref('')
const selectedVariableId = ref('')
const route = useRoute()

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'var_id', label: 'Var ID', sortable: true },
	{ field: 'turvar_id', label: 'Turvar ID', sortable: true },
	{ field: 'turvar', label: 'Title', sortable: true },
	{ field: 'group_turvar_id', label: 'Group ID', sortable: true },
	{ field: 'name_group_turvar', label: 'Group Name', sortable: false }
]

const domainOptions = computed(() =>
	domainsStore.domains.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
)

watch(selectedDomainId, (newVal) => {
	variablesStore.fetchVariables(newVal || undefined)
	selectedVariableId.value = ''
	derivedVariablesStore.fetchDerivedVariables(newVal || undefined)
	history.pushState({}, '', newVal ? `/derived-variables?domain_id=${newVal}` : '/derived-variables')
})

watch(selectedVariableId, () => {
	updateDerivedVariable()
	updateUrl()
})

function updateUrl() {
	const params = new URLSearchParams()
	if (selectedDomainId.value) params.set('domain_id', selectedDomainId.value)
	if (selectedVariableId.value) params.set('var_id', selectedVariableId.value)
	history.pushState({}, '', params.toString() ? `/derived-variables?${params}` : '/derived-variables')
}

function updateDerivedVariable() {
	derivedVariablesStore.pagination.page = 1
	derivedVariablesStore.fetchDerivedVariables(
		selectedDomainId.value || undefined,
		selectedVariableId.value ? Number(selectedVariableId.value) : undefined
	)
}

function stripHtml(html: string): string {
	const tmp = document.createElement('div')
	tmp.innerHTML = html
	return tmp.textContent?.replace(/\s+/g, ' ').trim() || ''
}

onMounted(() => {
	const domainId = route.query.domain_id as string || ''
	const varId = (route.query.var_id as string) || ''

	selectedDomainId.value = domainId
	selectedVariableId.value = varId

	domainsStore.fetchDomains()
	variablesStore.fetchVariables()

	if (domainId) {
		variablesStore.fetchVariables(domainId).then(() => {
			derivedVariablesStore.fetchDerivedVariables(domainId, Number(varId))
		})
	} else {
		derivedVariablesStore.fetchDerivedVariables()
	}

})
</script>
