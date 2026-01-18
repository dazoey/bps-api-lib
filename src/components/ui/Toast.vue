<template>
	<div class="pointer-events-none fixed right-4 top-4 z-[9999999] space-y-2">
		<div v-for="t in toasts" :key="t.id"
			class="pointer-events-auto w-80 rounded-lg border bg-white p-3 shadow-lg ring-1 ring-black/5">
			<div class="flex items-start gap-3">
				<div class="mt-0.5">
					<svg v-if="t.type === 'loading'" class="h-5 w-5 animate-spin text-brand-500" viewBox="0 0 24 24" fill="none">
						<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
						<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
					</svg>
					<svg v-else-if="t.type === 'success'" class="h-5 w-5 text-green-600" viewBox="0 0 20 20"
						fill="currentColor">
						<path fill-rule="evenodd"
							d="M16.707 5.293a1 1 0 00-1.414 0L8 12.586 4.707 9.293A1 1 0 003.293 10.707l4 4a1 1 0 001.414 0l8-8a1 1 0 000-1.414z"
							clip-rule="evenodd" />
					</svg>
					<svg v-else-if="t.type === 'error'" class="h-5 w-5 text-red-600" viewBox="0 0 20 20"
						fill="currentColor">
						<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-5h2v2H9v-2zm0-8h2v6H9V5z"
							clip-rule="evenodd" />
					</svg>
					<svg v-else class="h-5 w-5 text-blue-600" viewBox="0 0 20 20" fill="currentColor">
						<path d="M2 10a8 8 0 1116 0A8 8 0 012 10zm9-4H9v2h2V6zm0 3H9v5h2V9z" />
					</svg>
				</div>
				<div class="flex-1">
					<p class="font-medium text-gray-900">{{ t.title }}</p>
					<p v-if="t.message" class="mt-0.5 text-sm text-gray-600">{{ t.message }}</p>
				</div>
				<button class="ml-2 rounded p-1 text-gray-400 hover:text-gray-600" @click="dismiss(t.id)">✕</button>
			</div>
		</div>
	</div>
</template>

<script setup lang="ts">
import { useToasts } from '@/composables/useToasts'
const { toasts, dismiss } = useToasts()
</script>
