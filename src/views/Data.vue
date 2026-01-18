<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />

		<div class="space-y-5 sm:space-y-6">
			<Table
				:columns="columns"
				:data="dataStore.data"
				:total-items="dataStore.pagination.total"
				:items-per-page="dataStore.pagination.per_page"
				:current-page="dataStore.pagination.page"
				:is-loading="dataStore.isLoading"
				:error="dataStore.error"
				:search-query="null"
				:sort-field="null"
				:sort-direction="null"
				:row-key="'id'"
				@update:current-page="dataStore.setCurrentPage"
			>
				<template #filters>
					<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 px-6 pb-4">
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
						<SelectFilter
							label="Variabel"
							:options="variablesStore.variableOptions"
							:is-loading="variablesStore.isLoading"
							:has-more="variablesStore.pagination.page < variablesStore.pagination.pages"
							v-model="selectedVarId"
							@search="variablesStore.searchForFilter"
							@load-more="variablesStore.loadMoreVariables"
						/>
						<SelectFilter
							label="Tahun"
							:options="tahunOptions"
							:is-loading="periodsStore.isLoading"
							:has-more="periodsStore.pagination.page < periodsStore.pagination.pages"
							v-model="selectedTh"
							@search="periodsStore.searchForFilter"
							@load-more="periodsStore.loadMorePeriods"
						/>
						<SelectFilter
							label="Vertical Variabel"
							:options="vervarOptions"
							:is-loading="vervarsStore.isLoading"
							:has-more="vervarsStore.pagination.page < vervarsStore.pagination.pages"
							v-model="selectedVervarId"
							@search="vervarsStore.searchForFilter"
							@load-more="vervarsStore.loadMoreVerticalVariables"
						/>
						<SelectFilter
							label="Turunan Variabel"
							:options="turvarOptions"
							:is-loading="turvarsStore.isLoading"
							:has-more="turvarsStore.pagination.page < turvarsStore.pagination.pages"
							v-model="selectedTurvarId"
							@search="turvarsStore.searchForFilter"
							@load-more="turvarsStore.loadMoreDerivedVariables"
						/>
						<SelectFilter
							label="Turunan Tahun"
							:options="turthOptions"
							:is-loading="turvarsStore.isLoading"
							:has-more="turvarsStore.pagination.page < turvarsStore.pagination.pages"
							v-model="selectedTurth"
							@search="turvarsStore.searchForFilter"
							@load-more="turvarsStore.loadMoreDerivedVariables"
						/>
					</div>
				</template>

				<template #cell-subject_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.subject_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.subject_label }}</span>
					</div>
				</template>

				<template #cell-var_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.var_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.var_label }}</span>
					</div>
				</template>

				<template #cell-vervar_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.vervar_id }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.vervar_label }}</span>
					</div>
				</template>

				<template #cell-tahun_val="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.tahun_val }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.tahun_label }}</span>
					</div>
				</template>

				<template #cell-turtahun_val="{ item }">
					<div class="flex flex-col">
						<span class="font-medium text-gray-800 dark:text-white/90">{{ item.turtahun_val }}</span>
						<span class="text-sm text-gray-500 dark:text-gray-400">{{ item.turtahun_label }}</span>
					</div>
				</template>

				<template #cell-tahun_label="{ item }">
					{{ item.tahun_label }}
				</template>

				<template #cell-data_value="{ item }">
					{{ item.data_value }}
				</template>
			</Table>
		</div>
	</AdminLayout>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'

import { useDataStore } from '@/stores/datas'
import { useDomainsStore } from '@/stores/domains'
import { useVariablesStore } from '@/stores/variables'
import { usePeriodsStore } from '@/stores/periods'
import { useVerticalVariablesStore } from '@/stores/verticalVariables'
import { useDerivedVariablesStore } from '@/stores/derivedVariables'
import { useDerivedPeriodsStore } from '@/stores/derivedPeriods'

import type { TableColumn } from '@/types'

const currentPageTitle = ref('List Data')
const dataStore = useDataStore()

const domainsStore = useDomainsStore()
const variablesStore = useVariablesStore()
const periodsStore = usePeriodsStore()
const vervarsStore = useVerticalVariablesStore()
const turvarsStore = useDerivedVariablesStore()
const derivedPeriodsStore = useDerivedPeriodsStore()

const selectedDomainId = ref(dataStore.domainId)
const selectedVarId = ref(dataStore.varId)
const selectedTh = ref(dataStore.th)
const selectedVervarId = ref(dataStore.vervarId ?? '')
const selectedTurvarId = ref(dataStore.turvarId ?? '')
const selectedTurth = ref(dataStore.turth ?? '')

const columns: TableColumn[] = [
	{ field: 'subject_id', label: 'Subjek', sortable: false },
	{ field: 'var_id', label: 'Variabel', sortable: true },
	{ field: 'vervar_id', label: 'Vervar', sortable: true },
	{ field: 'tahun_val', label: 'Tahun', sortable: true },
	{ field: 'turtahun_val', label: 'Turtahun', sortable: false },
	{ field: 'data_value', label: 'Nilai', sortable: false }
]

// Options
const domainOptions = computed(() =>
	domainsStore.domains.map(d => ({
		value: d.domain_id,
		label: `(${d.domain_id}) ${d.domain_name}`
	}))
)

const variableOptions = computed(() =>
	variablesStore.variables.map(v => ({
		value: v.var_id,
		label: `(${v.var_id}) ${v.title}`
	}))
)

const tahunOptions = computed(() =>
	periodsStore.periods.map(p => ({
		value: p.th_id,
		label: `(${p.domain_id}:${p.var_id}) ${p.th}`
	}))
)

const vervarOptions = computed(() =>
	vervarsStore.verticalVariables.map(v => ({
		value: v.vervar_id,
		label: `(${v.vervar_id}) ${v.vervar}`
	}))
)

const turvarOptions = computed(() =>
	turvarsStore.derivedVariables.map(v => ({
		value: v.turvar_id,
		label: `(${v.turvar_id}) ${v.turvar}`
	}))
)

const turthOptions = computed(() => {
	const seen = new Set()
	return derivedPeriodsStore.derivedPeriods
		.filter(p => {
			const key = p.turth_id + '-' + p.turth
			if (seen.has(key)) return false
			seen.add(key)
			return true
		})
		.map(p => ({
			value: String(p.turth_id),
			label: p.turth
		}))
})

// Watch filters
watch(selectedDomainId, (v) => dataStore.setFilter('domainId', v))
watch(selectedVarId, (v) => dataStore.setFilter('varId', v))
watch(selectedTh, (v) => dataStore.setFilter('th', v))
watch(selectedVervarId, (v) => dataStore.setFilter('vervarId', v))
watch(selectedTurvarId, (v) => dataStore.setFilter('turvarId', v))
watch(selectedTurth, (v) => dataStore.setFilter('turth', v))

onMounted(() => {
	domainsStore.fetchDomains()
	variablesStore.fetchVariables()
	periodsStore.fetchPeriods()
	vervarsStore.fetchVerticalVariables()
	turvarsStore.fetchDerivedVariables()
	derivedPeriodsStore.fetchDerivedPeriods()

	dataStore.fetchData()
})
</script>
