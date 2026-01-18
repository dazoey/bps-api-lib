<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table :columns="columns" :data="subjectsStore.subjects" :total-items="subjectsStore.pagination.total"
				:items-per-page="subjectsStore.pagination.per_page" :current-page="subjectsStore.pagination.page"
				:search-query="subjectsStore.searchQuery" :sort-field="subjectsStore.sortField"
				:sort-direction="subjectsStore.sortDirection" :is-loading="subjectsStore.isLoading"
				:error="subjectsStore.error" :row-key="'sub_id'" @update:current-page="subjectsStore.setCurrentPage"
				@update:items-per-page="subjectsStore.setItemsPerPage"
				@update:search-query="(value) => subjectsStore.setSearchQuery(value ?? '')" @sort="subjectsStore.sortData">
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter label="Domain" :options="domainOptions" :is-loading="isDomainsLoading"
							:has-more="domainsPagination.page < domainsPagination.pages" v-model="selectedDomainId"
							placeholder="Pilih Domain" option-key="domain_id" @search="searchDomains"
							@load-more="loadMoreDomains" />
						<SelectFilter label="Kategori Subjek" :options="subcatOptions"
							:is-loading="isSubcatsLoading" :has-more="subcatsPagination.page < subcatsPagination.pages"
							v-model="selectedSubcatId" placeholder="Pilih Kategori Subjek" option-key="subcat_id"
							@search="searchSubcats" @load-more="loadMoreSubcats" />
					</div>
				</template>
				<template #cell-domain_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.domain_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.domain_name }}</span>
					</div>
				</template>
				<template #cell-subcat_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.subcat_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.subcat_title }}</span>
					</div>
				</template>
			</Table>
		</div>
	</AdminLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, computed } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/utils/api'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'
import { useSubjectsStore } from '@/stores/subjects'
import type { TableColumn, ApiResponse, Domain, SubjectCategory, Pagination } from '@/types'

const currentPageTitle = ref('List Subjects')
const route = useRoute()
const subjectsStore = useSubjectsStore()

// ========== Table Columns ==========
const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'subcat_id', label: 'Subject Category', sortable: true },
	{ field: 'sub_id', label: 'Subject ID', sortable: true },
	{ field: 'title', label: 'Title', sortable: true }
]

// ========== Filters ==========
const selectedDomainId = ref<string>('')
const selectedSubcatId = ref<string>('')

// ========== Domains ==========
const domains = ref<Domain[]>([])
const domainsPagination = ref<Pagination>({ page: 1, pages: 1, per_page: 20, count: 0, total: 0 })
const isDomainsLoading = ref(false)
const domainSearchQuery = ref('')

const domainOptions = computed(() =>
	domains.value.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
)

const fetchDomains = async (append = false) => {
	try {
		isDomainsLoading.value = true
		const response = await api.get<ApiResponse<Domain>>('/domains.php', {
			params: {
				page: domainsPagination.value.page,
				per_page: domainsPagination.value.per_page,
				search: domainSearchQuery.value,
				sort: 'domain_id ASC'
			}
		})
		if (response.data.status === 'success') {
			const { results, pagination } = response.data.data
			domains.value = append ? [...domains.value, ...results] : results
			domainsPagination.value = pagination
		}
	} catch (error) {
		console.error('Failed to fetch domains:', error)
	} finally {
		isDomainsLoading.value = false
	}
}

const searchDomains = (query: string) => {
	domainSearchQuery.value = query
	domainsPagination.value.page = 1
	fetchDomains()
}

const loadMoreDomains = () => {
	if (domainsPagination.value.page < domainsPagination.value.pages) {
		domainsPagination.value.page++
		fetchDomains(true)
	}
}

// ========== Subject Categories ==========
const subcats = ref<SubjectCategory[]>([])
const subcatsPagination = ref<Pagination>({ page: 1, pages: 1, per_page: 20, count: 0, total: 0 })
const isSubcatsLoading = ref(false)
const subcatSearchQuery = ref('')

const subcatOptions = computed(() =>
	subcats.value.map(subcat => ({
		value: subcat.subcat_id.toString(),
		label: `(${subcat.domain_id}:${subcat.subcat_id}) ${subcat.title}`
	}))
)

const fetchSubcats = async (append = false) => {
	// if (!selectedDomainId.value) return
	try {
		isSubcatsLoading.value = true
		const response = await api.get<ApiResponse<SubjectCategory>>('/subject_categories.php', {
			params: {
				page: subcatsPagination.value.page,
				per_page: subcatsPagination.value.per_page,
				search: subcatSearchQuery.value,
				sort: 'domain_id ASC',
				'filters[domain_id]': selectedDomainId.value
			}
		})
		if (response.data.status === 'success') {
			const { results, pagination } = response.data.data
			subcats.value = append ? [...subcats.value, ...results] : results
			subcatsPagination.value = pagination
		}
	} catch (error) {
		console.error('Failed to fetch subject categories:', error)
	} finally {
		isSubcatsLoading.value = false
	}
}

const searchSubcats = (query: string) => {
	subcatSearchQuery.value = query
	subcatsPagination.value.page = 1
	fetchSubcats()
}

const loadMoreSubcats = () => {
	if (subcatsPagination.value.page < subcatsPagination.value.pages) {
		subcatsPagination.value.page++
		fetchSubcats(true)
	}
}

// ========== Watchers ==========
watch(selectedDomainId, (domainId) => {
	selectedSubcatId.value = ''
	subcats.value = []
	subcatsPagination.value.page = 1
	subcatSearchQuery.value = ''
	subjectsStore.fetchSubjects(domainId || undefined)
	fetchSubcats()
	updateUrl(domainId, '')
})

watch(selectedSubcatId, (subcatId) => {
	subjectsStore.fetchSubjects(
		selectedDomainId.value || undefined,
		subcatId ? parseInt(subcatId) : undefined
	)
	updateUrl(selectedDomainId.value, subcatId)
})

// ========== Helpers ==========
const updateUrl = (domainId: string, subcatId: string) => {
	const params = new URLSearchParams()
	if (domainId) params.set('domain_id', domainId)
	if (subcatId) params.set('subcat_id', subcatId)
	history.pushState({}, '', params.toString() ? `/subjects?${params}` : '/subjects')
}

// ========== On Mount ==========
onMounted(() => {
	const domainId = (route.query.domain_id as string) || ''
	const subcatId = (route.query.subcat_id as string) || ''

	selectedDomainId.value = domainId
	selectedSubcatId.value = subcatId

	fetchDomains()
	// if (domainId) fetchSubcats()
	fetchSubcats()

	subjectsStore.fetchSubjects(
		domainId || undefined,
		subcatId ? parseInt(subcatId) : undefined
	)
})
</script>
