<template>
	<div :class="['relative', containerClass]" ref="trigger">
		<label class="block text-sm font-medium text-gray-700 dark:text-gray-400" :for="dropdownId">{{ label }}</label>

		<div :id="dropdownId"
			class="mt-1 w-full h-10 py-2.5 px-3 rounded-lg border border-gray-300 bg-white text-sm text-gray-800 dark:bg-gray-900 dark:border-gray-700 dark:text-white/90 focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/10 dark:focus-within:border-brand-800 cursor-pointer flex items-center justify-between"
			role="combobox" :aria-expanded="isOpen" tabindex="0" @click="toggleDropdown"
			@keydown.esc="isOpen = false" ref="dropdown">
			<span class="truncate pr-4" v-html="selectedOptionLabel || allLabel"></span>
			<span class="text-gray-500 dark:text-gray-400">
				<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
					xmlns="http://www.w3.org/2000/svg">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
				</svg>
			</span>
		</div>

		<teleport to="body">
			<div v-if="isOpen"
				class="absolute z-50 mt-1 w-full max-w-xs border border-gray-300 bg-white dark:bg-gray-900 dark:border-gray-700 rounded-lg shadow-lg"
				:style="{
					top:  `${menuY}px`,
					left: `${menuX}px`,
					width: `${triggerWidth}px`
				}">
				<div class="relative p-2" @click.stop>
					<button class="absolute -translate-y-1/2 left-4 top-1/2" type="button">
						<SearchIcon />
					</button>
					<input v-model="searchQuery" type="text" :placeholder="`Search ${label.toLowerCase()}...`"
						class="dark:bg-dark-900 h-10 w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-[42px] pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
						@input="debouncedSearch" @click.stop />
					<button v-if="searchQuery" @click.stop="clearSearch"
						class="absolute -translate-y-1/2 right-4 top-1/2 text-gray-500 dark:text-gray-400" type="button">
						<svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
							<path fill-rule="evenodd"
								d="M10 8.586L13.536 5.05a1 1 0 011.414 1.414L11.414 10l3.536 3.536a1 1 0 01-1.414 1.414L10 11.414l-3.536 3.536a1 1 0 01-1.414-1.414L8.586 10 5.05 6.464a1 1 0 011.414-1.414L10 8.586z"
								clip-rule="evenodd" />
						</svg>
					</button>
				</div>

				<ul class="max-h-48 overflow-y-auto" @scroll="handleScroll">
					<li class="px-3 py-2 text-sm text-gray-800 dark:text-white/90 hover:bg-brand-500 hover:text-white cursor-pointer"
						@click="selectOption({ value: '', label: allLabel })">
						{{ allLabel }}
					</li>
					<li v-for="option in options" :key="option.value"
						class="px-3 py-2 text-sm text-gray-800 dark:text-white/90 hover:bg-brand-500 hover:text-white cursor-pointer"
						@click="selectOption(option)">
						<span v-html="option.label"></span>
					</li>
					<li v-if="isLoading" class="flex items-center justify-center py-2">
						<div class="animate-spin rounded-full h-5 w-5 border-t-2 border-b-2 border-brand-500"></div>
					</li>
					<li v-else-if="!hasMore" class="text-center text-sm text-gray-500 dark:text-gray-400 py-2">
						No more {{ label.toLowerCase() }}
					</li>
				</ul>

				<div class="p-2 border-t border-gray-200 dark:border-gray-700" v-if="searchQuery">
					<button @click="resetSearch"
						class="w-full py-1.5 px-3 text-sm text-gray-700 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">
						Reset Search
					</button>
				</div>
			</div>
		</teleport>
	</div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { debounce } from 'lodash'
import SearchIcon from '@/icons/SearchIcon.vue'
import type { SelectOption } from '@/types'

const dropdownId = `dropdown-${Math.random().toString(36).substring(2, 9)}`

const props = defineProps<{
	label: string
	options: SelectOption[]
	modelValue: string | number | null | undefined
	isLoading: boolean
	hasMore: boolean
	widthClass?: string
	placeholder?: string
	allLabel?: string
}>()

const containerClass = computed(() => {
	return props.widthClass
		? props.widthClass
		: 'max-w-sm xl:w-[300px] w-56'
})

const emit = defineEmits<{
	(e: 'update:modelValue', value: string | number): void
	(e: 'search', query: string): void
	(e: 'loadMore'): void
}>()

const trigger = ref<HTMLElement|null>(null)
const isOpen = ref(false)
const menuX = ref(0)
const menuY = ref(0)
const triggerWidth = ref(0)
const searchQuery = ref('')
const dropdown = ref<HTMLElement | null>(null)

const selectedOptionLabel = computed(() => {
	const val = props.modelValue
	if (val === null || val === undefined) return ''
	const opt = props.options.find(option => option.value == val)
	return opt ? opt.label : ''
})

const allLabel = computed(() => props.allLabel ?? `All ${props.label}`)

const debouncedSearch = debounce(() => {
	emit('search', searchQuery.value)
}, 300)

const toggleDropdown = (e: MouseEvent) => {
	if (!trigger.value) return

	const rect = trigger.value.getBoundingClientRect()
	triggerWidth.value = rect.width

	// Calculate left so that dropdown's right edge matches trigger's right edge
	menuX.value = rect.right - rect.width
	menuY.value = rect.bottom

	isOpen.value = !isOpen.value
}

function selectOption(option: SelectOption) {
	emit('update:modelValue', option.value)
	isOpen.value = false
}

function clearSearch() {
	searchQuery.value = ''
	emit('search', '')
}

function resetSearch() {
	clearSearch()
	isOpen.value = false
}

function handleScroll(event: Event) {
	const target = event.target as HTMLElement
	if (
		target.scrollTop + target.clientHeight >= target.scrollHeight - 10 &&
		!props.isLoading &&
		props.hasMore
	) {
		emit('loadMore')
	}
}

function handleClickOutside(event: MouseEvent) {
	if (dropdown.value && !dropdown.value.contains(event.target as Node)) {
		isOpen.value = false
	}
}

onMounted(() => {
	document.addEventListener('click', handleClickOutside)
})
onUnmounted(() => {
	document.removeEventListener('click', handleClickOutside)
})

watch(dropdown, () => { })
</script>

<style scoped>
/* Add any additional styles here if needed */
</style>
