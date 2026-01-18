<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="unitsStore.units"
				:total-items="unitsStore.pagination.total"
				:items-per-page="unitsStore.pagination.per_page"
				:current-page="unitsStore.pagination.page"
				:search-query="unitsStore.searchQuery"
				:sort-field="unitsStore.sortField"
				:sort-direction="unitsStore.sortDirection"
				:is-loading="unitsStore.isLoading"
				:error="unitsStore.error"
				:row-key="'unit_id'"
				@update:current-page="unitsStore.setCurrentPage"
				@update:items-per-page="unitsStore.setItemsPerPage"
				@update:search-query="(value) => unitsStore.setSearchQuery(value ?? '')"
				@sort="unitsStore.sortData"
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
					<div class="">
						<span class="text-gray-500 dark:text-gray-400 mr-2">({{ item.domain_id }})</span>
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.domain_name }}</span>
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
import { useUnitsStore } from '@/stores/units'
import { useDomainsStore } from '@/stores/domains'
import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Units')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'unit_id', label: 'Unit ID', sortable: true },
	{ field: 'unit', label: 'Unit', sortable: true }
]

const route = useRoute()
const unitsStore = useUnitsStore()
const domainsStore = useDomainsStore()

const selectedDomainId = ref('')

const domainOptions = computed(() =>
	domainsStore.domains.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
)

watch(selectedDomainId, (newValue) => {
	unitsStore.fetchUnits(newValue || undefined)
	history.pushState({}, '', newValue ? `/units?domain_id=${newValue}` : '/units')
})

onMounted(() => {
	const domainId = route.query.domain_id as string || ''
	selectedDomainId.value = domainId
	domainsStore.fetchDomains()
	unitsStore.fetchUnits(domainId)
})
</script>
