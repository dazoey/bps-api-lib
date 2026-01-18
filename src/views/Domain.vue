<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="domainsStore.domains"
				:total-items="domainsStore.pagination.total"
				:items-per-page="domainsStore.pagination.per_page"
				:current-page="domainsStore.pagination.page"
				:search-query="domainsStore.searchQuery"
				:sort-field="domainsStore.sortField"
				:sort-direction="domainsStore.sortDirection"
				:is-loading="domainsStore.isLoading"
				:error="domainsStore.error"
				:row-key="'domain_id'"
				@update:current-page="domainsStore.setCurrentPage"
				@update:items-per-page="domainsStore.setItemsPerPage"
				@update:search-query="(value) => domainsStore.setSearchQuery(value ?? '')"
				@sort="domainsStore.sortData"
			/>
		</div>
	</AdminLayout>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import Table from '@/components/tables/Table.vue'
import { useDomainsStore } from '@/stores/domains'
import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Domain')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain ID', sortable: true },
	{ field: 'domain_name', label: 'Domain Name', sortable: true },
	{ field: 'domain_url', label: 'Domain URL', sortable: false }
]

const domainsStore = useDomainsStore()

onMounted(() => {
	domainsStore.searchQuery = ''
	domainsStore.fetchDomains()
})
</script>
