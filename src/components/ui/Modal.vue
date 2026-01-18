<template>
	<Teleport to="body">
		<div v-if="show" class="relative z-50" role="dialog" aria-modal="true" aria-labelledby="dialog-title">
			<!-- Backdrop -->
			<div class="fixed inset-0 bg-gray-500/20 transition-opacity duration-300 ease-out" @click="close" aria-hidden="true"></div>

			<!-- Wrapper -->
			<div class="fixed inset-0 z-50 w-screen overflow-y-auto">
				<div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
					<!-- Dialog panel -->
					<div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all ease-out duration-300
				opacity-100 translate-y-0 sm:scale-100 sm:translate-y-0 sm:my-8 sm:w-full sm:max-w-lg">
						<!-- Header slot -->
						<div v-if="$slots.header" class="bg-white px-4 pt-5 pb-2 sm:p-6 sm:pb-2">
							<slot name="header" />
						</div>

						<!-- Body slot -->
						<div v-if="$slots.body" class="bg-white px-4 pb-4 sm:px-6 sm:pb-4">
							<slot name="body" />
						</div>

						<!-- Footer slot -->
						<div v-if="$slots.footer" class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
							<slot name="footer" />
						</div>
					</div>
				</div>
			</div>
		</div>
	</Teleport>
</template>

<script setup lang="ts">
import { defineProps, defineEmits } from 'vue'

// Accept a `show` prop and support `v-model:show`
const props = defineProps<{ show: boolean }>()
const emit = defineEmits<{
	(e: 'update:show', value: boolean): void
}>()

function close() {
	emit('update:show', false)
}
</script>
