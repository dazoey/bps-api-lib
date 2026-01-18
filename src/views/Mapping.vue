<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="currentPageTitle" />

		<div class="space-y-5 sm:space-y-6">
			<!-- Success Alert -->
			<div v-if="successMessages.length"
				class="rounded-xl border p-4 border-green-500 bg-green-50 dark:border-green-500/30 dark:bg-green-500/15 mb-6">
				<div class="flex items-start gap-3">
					<SuccessIcon class="text-green-500 -mt-0.5" />
					<div>
						<h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-1">
							Success
						</h4>
						<ul class="list-disc list-inside text-sm text-gray-700 dark:text-gray-300">
							<li v-for="(msg, i) in successMessages" :key="i">
								{{ msg }}
							</li>
						</ul>
					</div>
				</div>
			</div>

			<!-- Error banner -->
			<div v-if="errors.length"
				class="rounded-xl border p-4 border-error-500 bg-error-50 dark:border-error-500/30 dark:bg-error-500/15 mb-6">
				<div class="flex items-start gap-3">
					<ErrorIcon class="text-error-500 -mt-0.5" />
					<div>
						<h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-1">
							Error
						</h4>
						<ul class="list-disc list-inside text-sm text-gray-500 dark:text-gray-400">
							<li v-for="(msg, i) in errors" :key="i">{{ msg }}</li>
						</ul>
					</div>
				</div>
			</div>

			<Table :columns="columns" :data="mappingsStore.mappings" :total-items="mappingsStore.pagination.total"
				:items-per-page="mappingsStore.pagination.per_page" :current-page="mappingsStore.pagination.page"
				:search-query="mappingsStore.searchQuery" :sort-field="mappingsStore.sortField"
				:sort-direction="mappingsStore.sortDirection" :is-loading="mappingsStore.isLoading"
				:error="mappingsStore.error" row-key="id" @update:current-page="mappingsStore.setPage"
				@update:items-per-page="mappingsStore.setPerPage" @update:search-query="mappingsStore.setSearchQuery"
				@sort="mappingsStore.setSortField">
				<!-- Filters slot remains here -->
				<template #filters>
					<div class="px-6 pb-4 flex flex-col sm:flex-row sm:gap-4 justify-end">
						<SelectFilter label="Domain" v-model="mappingsStore.filters.domain" :options="domainsStore.domainOptions"
							:is-loading="domainsStore.isLoading"
							:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
							option-key="domain_id" placeholder="Pilih Domain" @search="domainsStore.searchForFilter"
							@load-more="domainsStore.loadMoreDomains" />

						<SelectFilter label="Item Kuesioner" v-model="mappingsStore.filters.id_itemkuesioner"
							:options="itemStore.itemKuesionerOptions" :is-loading="itemStore.isLoading"
							:has-more="itemStore.pagination.page < itemStore.pagination.pages"
							option-key="id_itemkuesioner" placeholder="Pilih Item" @search="itemStore.searchForFilter"
							@load-more="itemStore.loadMoreItemKuesioners" />
					</div>
				</template>

				<!-- Data Columns -->
				<template #cell-domain="{ item }">
					<div class="flex flex-col">
						<span class="font-medium">{{ item.domain }}</span>
						<span class="text-sm text-gray-500">{{ item.domain_name }}</span>
					</div>
				</template>

				<template #cell-pertanyaan="{ item }">
					<div v-tooltip="stripHtml(item.pertanyaan)">
						<button
							class="px-2 py-1 border border-gray-500 rounded text-gray-800 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none">
							{{ item.id_itemkuesioner }}:{{ item.id_pertanyaan }}
						</button>
					</div>
				</template>

				<template #cell-var="{ item }">
					<div v-tooltip="stripHtml(item.var_title)">
						<button
							class="px-2 py-1 border border-gray-500 rounded text-gray-800 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none">
							{{ item.var }}
						</button>
					</div>
				</template>

				<template #cell-vervar="{ item }">
					<div class="flex flex-col">
						<span class="font-medium">{{ item.vervar }}</span>
						<span class="text-sm text-gray-500">{{ item.vervar_title || '-' }}</span>
					</div>
				</template>

				<template #cell-turvar="{ item }">
					<div class="flex flex-col">
						<span class="font-medium">{{ item.turvar }}</span>
						<span class="text-sm text-gray-500">{{ item.turvar_label || '-' }}</span>
					</div>
				</template>

				<template #cell-tahun_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium">{{ item.tahun_id }}</span>
						<span class="text-sm text-gray-500">{{ item.tahun_label || '-' }}</span>
					</div>
				</template>

				<template #cell-turth_id="{ item }">
					<div class="flex flex-col">
						<span class="font-medium">{{ item.turth_id }}</span>
						<span class="text-sm text-gray-500">{{ item.turth_label || '-' }}</span>
					</div>
				</template>

				<template #cell-actions="{ item }">
					<div class="flex gap-2">
						<Button size="sm" variant="primary" @click="onSyncClick(item.id)">
							<SyncIcon />
						</Button>
						<Button size="sm" variant="warning" @click="onEdit(item.id)">
							<PencilIcon />
						</Button>
						<Button size="sm" variant="danger" @click="onDeleteClick(item.id)">
							<TrashIcon />
						</Button>
					</div>
				</template>
			</Table>
		</div>

		<!-- Delete Confirmation Modal -->
		<Modal v-model:show="confirmingDelete">
			<template #header>
				<div class="flex items-center gap-3">
					<div class="bg-red-100 p-2 rounded-full">
						<TrashIcon class="text-red-600" />
					</div>
					<h3 class="font-semibold">Delete Mapping?</h3>
				</div>
			</template>
			<template #body>
				<p>Are you sure you want to delete mapping #{{ toDeleteId }}? This cannot be undone.</p>
			</template>
			<template #footer>
				<div class="flex gap-2">
					<Button size="sm" variant="grey" @click="confirmingDelete = false">Cancel</Button>
					<Button size="sm" variant="danger" @click="confirmDelete">Delete</Button>
				</div>
			</template>
		</Modal>

		<!-- Sync Confirmation Modal -->
		<Modal v-model:show="confirmingSync">
			<template #header>
				<div class="flex items-center gap-3">
					<div class="bg-red-100 p-2 rounded-full">
						<TrashIcon class="text-red-600" />
					</div>
					<h3 class="font-semibold">Sync Mapping?</h3>
				</div>
			</template>
			<template #body>
				<p>Are you sure you want to sync mapping #{{ toSyncId }}?</p>
			</template>
			<template #footer>
				<div class="flex gap-2">
					<Button size="sm" variant="grey" @click="confirmingSync = false">Cancel</Button>
					<Button size="sm" variant="primary" @click="confirmSync">Sync</Button>
				</div>
			</template>
		</Modal>
	</AdminLayout>
</template>


<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import Table from '@/components/tables/Table.vue'
import SelectFilter from '@/components/filters/SelectFilter.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import TrashIcon from '@/icons/TrashIcon.vue'
import PencilIcon from '@/icons/PencilIcon.vue'

import { useMappingsStore } from '@/stores/mappings'
import { useDomainsStore } from '@/stores/domains'
import { useItemKuesionerStore } from '@/stores/itemKuesioner'
import type { TableColumn } from '@/types'
import SyncIcon from '@/icons/SyncIcon.vue'

import { useToasts } from '@/composables/useToasts'
const { push: pushToast, update: updateToast } = useToasts()

const router = useRouter()
const route = useRoute()

const mappingsStore = useMappingsStore()
const domainsStore = useDomainsStore()
const itemStore = useItemKuesionerStore()

const toDeleteId = ref<number | null>(null)
const toSyncId = ref<number | null>(null)
const confirmingDelete = ref(false)
const confirmingSync = ref(false)
const errors = ref<string[]>([])
const successMessages = ref<string[]>([])

const isSyncing = ref(false)
const syncingId = ref<number | null>(null)

const currentPageTitle = 'List Mapping'

const columns: TableColumn[] = [
	{ field: 'id', label: 'ID', sortable: true },
	{ field: 'domain', label: 'Domain', sortable: true },
	{ field: 'pertanyaan', label: 'Item Kuesioner', sortable: false },
	{ field: 'var', label: 'Variable ID', sortable: true },
	{ field: 'vervar', label: 'VerVar', sortable: false },
	{ field: 'turvar', label: 'TurVar', sortable: false },
	{ field: 'tahun_id', label: 'Tahun', sortable: false },
	{ field: 'turth_id', label: 'Turtahun', sortable: false },
	{ field: 'scope_wilayah', label: 'Scope Wilayah', sortable: false },
	{ field: 'keterangan', label: 'Keterangan', sortable: false },
	{ field: 'last_sync_at', label: 'Sync Terakhir', sortable: false },
	{ field: 'actions', label: 'Actions', sortable: false }
]

function onEdit(id: number) {
	router.push({ name: 'MappingEdit', params: { id } })
}

function onDeleteClick(id: number) {
	toDeleteId.value = id
	confirmingDelete.value = true
}

async function confirmDelete() {
	if (toDeleteId.value === null) return

	errors.value = []
	successMessages.value = []

	try {
		await mappingsStore.deleteMapping(toDeleteId.value)
		successMessages.value.push(`Mapping #${toDeleteId.value} deleted successfully.`)
	} catch (err: any) {
		errors.value.push(err.message || 'Failed to delete mapping.')
	} finally {
		confirmingDelete.value = false
		toDeleteId.value = null
		await mappingsStore.fetchMappings()
	}
}


function onSyncClick(id: number) {
	toSyncId.value = id
	confirmingSync.value = true
}

async function confirmSync() {
	if (toSyncId.value === null) return

	errors.value = []
	successMessages.value = []

	confirmingSync.value = false

	// show loading toast (persistent)
	const id = toSyncId.value
	const toastId = pushToast({
		type: 'loading',
		title: `Syncing mapping #${id}`,
		message: 'Loading...',
		duration: 0,
	})

	try {
		const response = await mappingsStore.syncMapping(id)

		console.log(response)

		updateToast(toastId, {
			type: 'success',
			title: `Mapping #${id} synced`,
			message: response.message,
			duration: 10000,
		})
		successMessages.value.push(response.message)
	} catch (err: any) {
		updateToast(toastId, {
			type: 'error',
			title: `Sync failed for #${id}`,
			message: err?.message ?? 'Unexpected error.',
			duration: 7000,
		})
		errors.value.push(err?.message || 'Failed to sync mapping.')
	} finally {
		toSyncId.value = null
		await mappingsStore.fetchMappings()
	}
}

watch(
	() => mappingsStore.filters.domain,
	(newDomain) => {
		router.replace({ query: { ...route.query, domain: newDomain || undefined } })
		mappingsStore.setFilter('domain', newDomain)
	}
)

watch(
	() => mappingsStore.filters.id_itemkuesioner,
	(newItem) => {
		router.replace({
			query: {
				...route.query,
				id_itemkuesioner: newItem || undefined
			}
		})
		mappingsStore.setFilter('id_itemkuesioner', newItem)
	}
)

function stripHtml(html: string): string {
	const tmp = document.createElement('div')
	tmp.innerHTML = html
	return tmp.textContent?.replace(/\s+/g, ' ').trim() || ''
}

onMounted(() => {
	const { domain, id_itemkuesioner } = route.query
	let hydrated = false

	if (domain) {
		mappingsStore.setFilter('domain', domain as string, { fetch: false })
		hydrated = true
	}
	if (id_itemkuesioner) {
		mappingsStore.setFilter('id_itemkuesioner', Number(id_itemkuesioner), { fetch: false })
		hydrated = true
	}

	domainsStore.fetchDomains()
	itemStore.fetchItemKuesioners()

	if (!hydrated) {
		mappingsStore.fetchMappings()
	}
})
</script>
