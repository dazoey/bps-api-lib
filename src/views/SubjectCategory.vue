<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table :columns="columns" :data="subjectCategoriesStore.subjectCategories"
				:total-items="subjectCategoriesStore.pagination.total"
				:items-per-page="subjectCategoriesStore.pagination.per_page"
				:current-page="subjectCategoriesStore.pagination.page"
				:search-query="subjectCategoriesStore.searchQuery" :sort-field="subjectCategoriesStore.sortField"
				:sort-direction="subjectCategoriesStore.sortDirection" :is-loading="subjectCategoriesStore.isLoading"
				:error="subjectCategoriesStore.error" :row-key="'subcat_id'"
				@update:current-page="subjectCategoriesStore.setCurrentPage"
				@update:items-per-page="subjectCategoriesStore.setItemsPerPage"
				@update:search-query="query => subjectCategoriesStore.setSearchQuery(query ?? '')"
				@sort="subjectCategoriesStore.sortData">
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
import { useSubjectCategoriesStore } from '@/stores/subjectCategories'
import { useDomainsStore } from '@/stores/domains'
import type { TableColumn } from '@/types'
import SelectFilter from '@/components/filters/SelectFilter.vue'

const currentPageTitle = ref('List Kategori Subjek')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'subcat_id', label: 'Subcat ID', sortable: true },
	{ field: 'title', label: 'Title', sortable: true }
]

const route = useRoute()
const subjectCategoriesStore = useSubjectCategoriesStore()
const domainsStore = useDomainsStore()

const selectedDomainId = ref('')
const domainOptions = computed(() =>
	domainsStore.domains.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
)

watch(selectedDomainId, (newValue) => {
	subjectCategoriesStore.fetchSubjectCategories(newValue || undefined)
	history.pushState({}, '', newValue ? `/subject-categories?domain_id=${newValue}` : '/subject-categories')
})

onMounted(() => {
	const domainId = route.query.domain_id as string || ''
	selectedDomainId.value = domainId
	domainsStore.fetchDomains()
	subjectCategoriesStore.fetchSubjectCategories(domainId)
})
</script>
