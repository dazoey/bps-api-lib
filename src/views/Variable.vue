<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />
		<div class="space-y-5 sm:space-y-6">
			<Table :columns="columns" :data="variablesStore.variables" :total-items="variablesStore.pagination.total"
				:items-per-page="variablesStore.pagination.per_page" :current-page="variablesStore.pagination.page"
				:search-query="variablesStore.searchQuery" :sort-field="variablesStore.sortField"
				:sort-direction="variablesStore.sortDirection" :is-loading="variablesStore.isLoading"
				:error="variablesStore.error" :row-key="'var_id'" @update:current-page="variablesStore.setCurrentPage"
				@update:items-per-page="variablesStore.setItemsPerPage"
				@update:search-query="(value) => variablesStore.setSearchQuery(value ?? '')" @sort="variablesStore.sortData">
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter label="Domains" :options="domainOptions" :is-loading="isDomainsLoading"
							:has-more="domainsPagination.page < domainsPagination.pages" v-model="selectedDomainId"
							placeholder="Pilih Domain" option-key="domain_id" @search="searchDomains"
							@load-more="loadMoreDomains" />
						<SelectFilter label="Subjects" :options="subjectOptions" :is-loading="isSubjectsLoading"
							:has-more="subjectsPagination.page < subjectsPagination.pages" v-model="selectedSubId"
							placeholder="Pilih Subject" option-key="sub_id" @search="searchSubjects"
							@load-more="loadMoreSubjects" />
						<SelectFilter label="Vertical Variables" :options="verticalVariableOptions"
							:is-loading="isVerticalVariablesLoading"
							:has-more="verticalVariablesPagination.page < verticalVariablesPagination.pages"
							v-model="selectedVervarId" placeholder="Pilih Vertical Variable" option-key="vervar_id"
							@search="searchVerticalVariables" @load-more="loadMoreVerticalVariables" />
					</div>
				</template>
				<template #cell-domain_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.domain_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.domain_name }}</span>
					</div>
				</template>
				<template #cell-sub_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.sub_id || '-' }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.sub_name || '-' }}</span>
					</div>
				</template>
				<template #cell-vertical="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.vertical || '-' }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.vertical_title || '-' }}</span>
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
import { useVariablesStore } from '@/stores/variables'
import type { TableColumn, ApiResponse, Domain, Subject, VerticalVariable, Pagination } from '@/types'

const currentPageTitle = ref('List Variables')

const columns: TableColumn[] = [
	{ field: 'domain_id', label: 'Domain', sortable: true },
	{ field: 'var_id', label: 'Variable ID', sortable: true },
	{ field: 'title', label: 'Title', sortable: true },
	{ field: 'sub_id', label: 'Subject', sortable: true },
	{ field: 'vertical', label: 'Vertical Variable', sortable: true },
	{ field: 'unit', label: 'Unit', sortable: false }
]

const route = useRoute()
const variablesStore = useVariablesStore()
const selectedDomainId = ref<string>('')
const selectedSubId = ref<string>('')
const selectedVervarId = ref<string>('')
const domains = ref<Domain[]>([])
const domainsPagination = ref<Pagination>({
	page: 1,
	pages: 1,
	per_page: 20,
	count: 0,
	total: 0
})
const isDomainsLoading = ref(false)
const domainSearchQuery = ref('')
const subjects = ref<Subject[]>([])
const subjectsPagination = ref<Pagination>({
	page: 1,
	pages: 1,
	per_page: 20,
	count: 0,
	total: 0
})
const isSubjectsLoading = ref(false)
const subjectSearchQuery = ref('')
const verticalVariables = ref<VerticalVariable[]>([])
const verticalVariablesPagination = ref<Pagination>({
	page: 1,
	pages: 1,
	per_page: 20,
	count: 0,
	total: 0
})
const isVerticalVariablesLoading = ref(false)
const verticalVariableSearchQuery = ref('')

const domainOptions = computed(() => [
	...domains.value.map(domain => ({
		value: domain.domain_id,
		label: `(${domain.domain_id}) ${domain.domain_name}`
	}))
])

const subjectOptions = computed(() => [
	...subjects.value.map(subject => ({
		value: subject.sub_id.toString(),
		label: `(${subject.domain_id}:${subject.sub_id}) ${subject.title}`
	}))
])

const verticalVariableOptions = computed(() => [
	...verticalVariables.value.map(vv => ({
		value: String(vv.vervar_id),
		label: `(${vv.domain_id}:${vv.vervar_id}) ${vv.vervar}`
	}))
])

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
			domains.value = append
				? [...domains.value, ...response.data.data.results]
				: response.data.data.results
			domainsPagination.value = response.data.data.pagination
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
		domainsPagination.value.page += 1
		fetchDomains(true)
	}
}

const fetchSubjects = async (append = false) => {
	try {
		isSubjectsLoading.value = true
		const response = await api.get<ApiResponse<Subject>>('/subjects.php', {
			params: {
				domain_id: selectedDomainId.value || undefined,
				page: subjectsPagination.value.page,
				per_page: subjectsPagination.value.per_page,
				search: subjectSearchQuery.value,
				sort: 'sub_id ASC'
			}
		})
		if (response.data.status === 'success') {
			subjects.value = append
				? [...subjects.value, ...response.data.data.results]
				: response.data.data.results
			subjectsPagination.value = response.data.data.pagination
		}
	} catch (error) {
		console.error('Failed to fetch subjects:', error)
	} finally {
		isSubjectsLoading.value = false
	}
}

const searchSubjects = (query: string) => {
	subjectSearchQuery.value = query
	subjectsPagination.value.page = 1
	fetchSubjects()
}

const loadMoreSubjects = () => {
	if (subjectsPagination.value.page < subjectsPagination.value.pages) {
		subjectsPagination.value.page += 1
		fetchSubjects(true)
	}
}

const fetchVerticalVariables = async (append = false) => {
	try {
		isVerticalVariablesLoading.value = true
		const response = await api.get<ApiResponse<VerticalVariable>>('/vertical_variables.php', {
			params: {
				domain_id: selectedDomainId.value || undefined,
				page: verticalVariablesPagination.value.page,
				per_page: verticalVariablesPagination.value.per_page,
				search: verticalVariableSearchQuery.value,
				sort: 'vervar_id ASC'
			}
		})
		if (response.data.status === 'success') {
			verticalVariables.value = append
				? [...verticalVariables.value, ...response.data.data.results]
				: response.data.data.results
			verticalVariablesPagination.value = response.data.data.pagination
		}
	} catch (error) {
		console.error('Failed to fetch vertical variables:', error)
	} finally {
		isVerticalVariablesLoading.value = false
	}
}

const searchVerticalVariables = (query: string) => {
	verticalVariableSearchQuery.value = query
	verticalVariablesPagination.value.page = 1
	fetchVerticalVariables()
}

const loadMoreVerticalVariables = () => {
	if (verticalVariablesPagination.value.page < verticalVariablesPagination.value.pages) {
		verticalVariablesPagination.value.page += 1
		fetchVerticalVariables(true)
	}
}

watch(selectedDomainId, (newValue) => {
	selectedSubId.value = ''
	selectedVervarId.value = ''
	variablesStore.fetchVariables(newValue || undefined, selectedSubId.value ? Number(selectedSubId.value) : undefined, selectedVervarId.value || undefined)
	fetchSubjects()
	fetchVerticalVariables()
	history.pushState({}, '', buildQueryUrl(newValue, selectedSubId.value, selectedVervarId.value))
})

watch(selectedSubId, (newValue) => {
	selectedVervarId.value = ''
	variablesStore.fetchVariables(selectedDomainId.value || undefined, newValue ? Number(newValue) : undefined, selectedVervarId.value || undefined)
	history.pushState({}, '', buildQueryUrl(selectedDomainId.value, newValue, selectedVervarId.value))
})

watch(selectedVervarId, (newValue) => {
	variablesStore.fetchVariables(selectedDomainId.value || undefined, selectedSubId.value ? Number(selectedSubId.value) : undefined, newValue || undefined)
	history.pushState({}, '', buildQueryUrl(selectedDomainId.value, selectedSubId.value, newValue))
})

const buildQueryUrl = (domainId: string, subId: string, vervarId: string) => {
	const params = new URLSearchParams()
	if (domainId) params.set('domain_id', domainId)
	if (subId) params.set('sub_id', subId)
	if (vervarId) params.set('vertical', vervarId)
	return params.toString() ? `/variables?${params.toString()}` : '/variables'
}

onMounted(() => {
	const domainId = route.query.domain_id as string | undefined
	const subId = route.query.sub_id as string | undefined
	const vervarId = route.query.vertical as string | undefined
	selectedDomainId.value = domainId || ''
	selectedSubId.value = subId || ''
	selectedVervarId.value = vervarId || ''
	fetchDomains()
	fetchSubjects()
	fetchVerticalVariables()
	variablesStore.fetchVariables(domainId, subId ? Number(subId) : undefined, vervarId)
})
</script>
