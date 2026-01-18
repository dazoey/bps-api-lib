<template>
	<AdminLayout>
		<PageBreadcrumb :pageTitle="pageTitle" />
		<div class="p-6 bg-white rounded-lg shadow">
			<!-- Success Alert -->
			<div
				v-if="successMessages.length"
				class="rounded-xl border p-4 border-green-500 bg-green-50 dark:border-green-500/30 dark:bg-green-500/15 mb-6"
			>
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
			<form @submit.prevent="onSubmit">
				<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
					<!-- Item Kuesioner -->
					<SelectFilter
						widthClass="w-full"
						label="Item Kuesioner"
						v-model="form.id_itemkuesioner"
						:options="itemStore.itemKuesionerOptions"
						:is-loading="itemStore.isLoading"
						:has-more="itemStore.pagination.page < itemStore.pagination.pages"
						placeholder="Pilih Item Kuesioner"
						option-key="id_itemkuesioner"
						@search="itemStore.searchForFilter"
						@load-more="itemStore.loadMoreItemKuesioners"
					/>

					<!-- Domain -->
					<SelectFilter
						widthClass="w-full"
						label="Domain"
						v-model="form.domain"
						:options="domainsStore.domainOptions"
						:is-loading="domainsStore.isLoading"
						:has-more="domainsStore.pagination.page < domainsStore.pagination.pages"
						placeholder="Pilih Domain"
						option-key="domain_id"
						@search="domainsStore.searchForFilter"
						@load-more="domainsStore.loadMoreDomains"
					/>

					<!-- Variable -->
					<SelectFilter
						widthClass="w-full"
						label="Variable"
						v-model="form.var"
						:options="variableStore.variableOptions"
						:is-loading="variableStore.isLoading"
						:has-more="variableStore.pagination.page < variableStore.pagination.pages"
						placeholder="Pilih Variable"
						option-key="var_id"
						@search="variableStore.searchForFilter"
						@load-more="variableStore.loadMoreVariables"
					/>

					<!-- Vertical Variable -->
					<SelectFilter
						widthClass="w-full"
						label="Vertical Variable"
						v-model="form.vervar"
						:options="verticalVariableStore.verticalVariableOptions"
						:is-loading="verticalVariableStore.isLoading"
						:has-more="verticalVariableStore.pagination.page < verticalVariableStore.pagination.pages"
						placeholder="Pilih Variable"
						option-key="vervar_id"
						@search="verticalVariableStore.searchForFilter"
						@load-more="verticalVariableStore.loadMoreVerticalVariables"
					/>

					<!-- Derived Var -->
					<SelectFilter
						widthClass="w-full"
						label="Turunan Variable"
						v-model="form.turvar"
						:options="derivedVarStore.derivedVariableOptions"
						:is-loading="derivedVarStore.isLoading"
						:has-more="derivedVarStore.pagination.page < derivedVarStore.pagination.pages"
						placeholder="Pilih Turvar"
						option-key="turvar_id"
						@search="derivedVarStore.searchForFilter"
						@load-more="derivedVarStore.loadMoreDerivedVariables"
					/>

					<!-- Year -->
					<SelectFilter
						widthClass="w-full"
						label="Tahun"
						v-model="form.tahun_id"
						:options="periodStore.periodOptions"
						:is-loading="periodStore.isLoading"
						:has-more="periodStore.pagination.page < periodStore.pagination.pages"
						placeholder="Pilih Tahun"
						option-key="tahun_id"
						@search="periodStore.searchForFilter"
						@load-more="periodStore.loadMorePeriods"
					/>

					<!-- Derived Period -->
					<SelectFilter
						widthClass="w-full"
						label="Turunan Tahun"
						v-model="form.turth_id"
						:options="derivedPeriodStore.derivedPeriodOptions"
						:is-loading="derivedPeriodStore.isLoading"
						:has-more="derivedPeriodStore.pagination.page < derivedPeriodStore.pagination.pages"
						placeholder="Pilih Turunan Tahun"
						option-key="turth_id"
						@search="derivedPeriodStore.searchForFilter"
						@load-more="derivedPeriodStore.loadMoreDerivedPeriods"
					/>

					<!-- Scope & Notes -->
					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-400">
							Scope Wilayah
						</label>
						<div class="relative z-20 bg-transparent">
							<select v-model="form.scope_wilayah"
								class="mt-1 dark:bg-dark-900 h-10 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800 cursor-pointer"
								:class="{ 'text-gray-800 dark:text-white/90': form.scope_wilayah }">
								<option value="" selected disabled>Scope Wilayah</option>
								<option v-for="option in scopeWilayahOptions" :value="option.value" :key="option.value">
									{{ option.label }}
								</option>
							</select>
							<span
								class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
								<ChevronDownIcon />
							</span>
						</div>
					</div>

					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-400">
							Keterangan
						</label>
						<textarea rows="3" v-model="form.keterangan"
							class="mt-1 dark:bg-dark-900 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
							:class="{ 'text-gray-800 dark:text-white/90': form.scope_wilayah }">
						</textarea>
					</div>
				</div>
				<!-- Buttons -->
				<div class="mt-6 flex gap-2 justify-end">
					<Button
						type="button"
						size="sm"
						variant="grey"
						:disabled="isSaving"
						@click="onBack()"
					>
						Back
					</Button>
					<Button size="sm" variant="primary" :disabled="isSaving" type="submit">
						{{ isEdit ? 'Update' : 'Create' }}
					</Button>
				</div>
			</form>
		</div>
	</AdminLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDomainsStore } from '@/stores/domains'
import { useItemKuesionerStore } from '@/stores/itemKuesioner'
import { useVariablesStore } from '@/stores/variables'
import { useVerticalVariablesStore } from '@/stores/verticalVariables'
import { useDerivedVariablesStore } from '@/stores/derivedVariables'
import { usePeriodsStore } from '@/stores/periods'
import { useDerivedPeriodsStore } from '@/stores/derivedPeriods'
import { useMappingsStore } from '@/stores/mappings'
import type { MappingItem } from '@/types'
import SelectFilter from '@/components/filters/SelectFilter.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ChevronDownIcon from '@/icons/ChevronDownIcon.vue'
import Button from '@/components/ui/Button.vue'
import ErrorIcon from '@/icons/ErrorIcon.vue'
import SuccessIcon from '@/icons/SuccessIcon.vue'

const route = useRoute()
const router = useRouter()
const isEdit = ref<boolean>(route.name === 'MappingEdit')
const mappingsStore = useMappingsStore()

const domainsStore = useDomainsStore()
const itemStore = useItemKuesionerStore()
const variableStore = useVariablesStore()
const verticalVariableStore = useVerticalVariablesStore()
const derivedVarStore = useDerivedVariablesStore()
const periodStore = usePeriodsStore()
const derivedPeriodStore = useDerivedPeriodsStore()

function onBack() {
  	router.back()
}

const emptyForm: Partial<MappingItem> = {
	id_itemkuesioner: undefined,
	domain: undefined,
	var: undefined,
	vervar: undefined,
	turvar: undefined,
	tahun_id: undefined,
	turth_id: undefined,
	scope_wilayah: 1, // Default value for 'Scope Wilayah'
	keterangan: undefined
}
const form = ref<Partial<MappingItem>>({ ...emptyForm })

const pageTitle = computed(() =>
	isEdit.value ? `Edit Mapping #${route.params.id}` : 'Create New Mapping'
)

const scopeWilayahOptions = ref([
	{ value: '1', label: 'Nasional' },
	{ value: '2', label: 'Nasional/Provinsi' },
	{ value: '3', label: 'Nasional/Provinsi/Kabupaten/Kota' },
	{ value: '4', label: 'Provinsi' },
	{ value: '5', label: 'Provinsi/Kabupaten/Kota' },
	{ value: '6', label: 'Kabupaten/Kota' },
])

onMounted(async () => {
	domainsStore.searchQuery = ''
	itemStore.searchQuery = ''
	variableStore.searchQuery = ''
	verticalVariableStore.searchQuery = ''
	derivedVarStore.searchQuery = ''
	periodStore.searchQuery = ''
	derivedPeriodStore.searchQuery = ''

	await Promise.all([
		domainsStore.fetchDomains(),
		itemStore.fetchItemKuesioners(),
	])

	if (isEdit.value) {
		const id = Number(route.params.id)
		const data = await mappingsStore.getMappingById(id)

		if (!data) {
			router.replace('/mapping')
			return
		}

		form.value.id_itemkuesioner = data.id_itemkuesioner
		form.value.domain = data.domain
		form.value.var = data.var
		form.value.vervar = data.vervar
		form.value.turvar = data.turvar
		form.value.tahun_id = data.tahun_id
		form.value.turth_id = data.turth_id
		form.value.scope_wilayah = data.scope_wilayah
		form.value.keterangan = data.keterangan

		await itemStore.getItemKuesionerById(data.id_itemkuesioner)
		await domainsStore.getDomainByDomainID(data.domain)
		await variableStore.getVariableByDomainIDVarID(data.domain, data.var)
		await verticalVariableStore.getVerticalVariableById(data.domain, data.var, data.vervar ?? 0)
		await derivedVarStore.getDerivedVariableByDomainIDVarIDTurvarID(data.domain, data.var, data.turvar ?? 0)
		await periodStore.getPeriodByDomainIDVarID(data.domain, data.var, data.tahun_id ?? '')
		await derivedPeriodStore.getDerivedPeriodByDomainIDVarIDTurthID(data.domain, data.var, data.turth_id)

		if (data.domain) {
			await variableStore.fetchVariables(data.domain, undefined, undefined, true)
			await verticalVariableStore.fetchVerticalVariables(data.domain, data.var, undefined, true)
			await derivedVarStore.fetchDerivedVariables(data.domain, data.var, undefined, true)
			await periodStore.fetchPeriods(data.domain, data.var, undefined, true)
			await derivedPeriodStore.fetchDerivedPeriods(data.domain, data.var, undefined, true)
		}
	} else {
		await Promise.all([
			variableStore.fetchVariables(),
			verticalVariableStore.fetchVerticalVariables(),
			derivedVarStore.fetchDerivedVariables(),
			periodStore.fetchPeriods(),
			derivedPeriodStore.fetchDerivedPeriods()
		])
	}
})

watch(() => form.value.domain, async (newDomain) => {
	if (isEdit.value) return
	if (!newDomain) return

	form.value.var = undefined
	form.value.vervar = undefined
	form.value.turvar = undefined
	form.value.tahun_id = undefined
	form.value.turth_id = undefined

	await variableStore.fetchVariables(newDomain)
	await verticalVariableStore.fetchVerticalVariables(newDomain)
	await derivedVarStore.fetchDerivedVariables(newDomain)
	await periodStore.fetchPeriods(newDomain)
	await derivedPeriodStore.fetchDerivedPeriods(newDomain)
})

watch(() => form.value.var, async (newVar) => {
	if (isEdit.value) return
	if (!newVar) return

	form.value.vervar = undefined
	form.value.turvar = undefined
	form.value.tahun_id = undefined
	form.value.turth_id = undefined

	const domain = form.value.domain
	if (!domain || !newVar) return

	await verticalVariableStore.fetchVerticalVariables(domain, newVar)
	await derivedVarStore.fetchDerivedVariables(domain, newVar)
	await periodStore.fetchPeriods(domain, newVar)
	await derivedPeriodStore.fetchDerivedPeriods(domain, newVar)
})

const errors = ref<string[]>([])
const successMessages = ref<string[]>([])
const isSaving = ref(false)

async function onSubmit() {
	errors.value = []
	successMessages.value = []

	// validate
	if (!form.value.id_itemkuesioner) 	errors.value.push('Item Kuesioner wajib dipilih')
	if (!form.value.domain)          	errors.value.push('Domain wajib dipilih')
	if (!form.value.var)             	errors.value.push('Variable wajib dipilih')
	if (!form.value.scope_wilayah) 		errors.value.push('Scope Wilayah wajib dipilih')
	if (errors.value.length) return

	isSaving.value = true
	try {
		let response
		if (isEdit.value) {
			response = await mappingsStore.updateMapping(form.value.id!, form.value)

			if (response.status === "success") {
				successMessages.value.push(response.message)
			}
		} else {
			response = await mappingsStore.createMapping(form.value as any)
			Object.assign(form.value, emptyForm)
			mappingsStore.fetchMappings()

			if (response.status === "success") {
				successMessages.value.push(response.message)
				router.push({ name: "MappingList" })
			}
		}
	} catch (err: any) {
		errors.value.push(err?.message || 'Gagal menyimpan mapping. Silakan coba lagi.')
	} finally {
		isSaving.value = false
	}
}
</script>
