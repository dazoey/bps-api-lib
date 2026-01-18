<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="verticalVariablesStore.verticalVariables"
				:total-items="verticalVariablesStore.pagination.total"
				:items-per-page="verticalVariablesStore.pagination.per_page"
				:current-page="verticalVariablesStore.pagination.page"
				:search-query="verticalVariablesStore.searchQuery"
				:sort-field="verticalVariablesStore.sortField"
				:sort-direction="verticalVariablesStore.sortDirection"
				:is-loading="verticalVariablesStore.isLoading"
				:error="verticalVariablesStore.error"
				:row-key="'vervar_id'"
				@update:current-page="verticalVariablesStore.setCurrentPage"
				@update:items-per-page="verticalVariablesStore.setItemsPerPage"
				@update:search-query="(value) => verticalVariablesStore.setSearchQuery(value ?? '')"
				@sort="verticalVariablesStore.sortData"
			>
				<template #filters>
					<div class="flex flex-col items-end px-6 pb-4">
						<SelectFilter
							label="Domain"
							:options="domainOptions"
							:is-loading="domainsStore.isLoading"
							:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
							v-model="selectedDomainId"
							placeholder="Pilih Domain"
							@search="domainsStore.searchForFilter"
							@load-more="domainsStore.loadMoreDomains"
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
					<div class="flex flex-col">
						<span class="text-sm text-gray-500 dark:text-gray-400 mr-2">({{ item.var_id }})</span>
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.var_title }}</span>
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
import { useVerticalVariablesStore } from '@/stores/verticalVariables'
import { useDomainsStore } from '@/stores/domains'
import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Vertical Variables')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'var_id', label: 'Var ID', sortable: true },
	{ field: 'vervar_id', label: 'Vervar ID', sortable: true },
	{ field: 'vervar', label: 'Title', sortable: true },
	{ field: 'item_ver_id', label: 'Item ID', sortable: false },
	{ field: 'group_ver_id', label: 'Group ID', sortable: false },
	{ field: 'name_group_ver_id', label: 'Group Name', sortable: false }
]

const route = useRoute()
const verticalVariablesStore = useVerticalVariablesStore()
const domainsStore = useDomainsStore()

const selectedDomainId = ref<string>('')

const domainOptions = computed(() =>
	domainsStore.domains.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
)

watch(selectedDomainId, (newValue) => {
	verticalVariablesStore.fetchVerticalVariables(newValue || undefined)
	history.pushState({}, '', newValue ? `/vertical-variables?domain_id=${newValue}` : '/vertical-variables')
})

onMounted(() => {
	const domainId = route.query.domain_id as string || ''
	selectedDomainId.value = domainId
	domainsStore.fetchDomains()
	verticalVariablesStore.fetchVerticalVariables(domainId)
})
</script>
