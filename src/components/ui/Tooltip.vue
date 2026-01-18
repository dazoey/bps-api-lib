<!-- src/components/ui/Tooltip.vue -->
<template>
	<teleport to="body">
		<div v-if="visible" :style="style"
			class="fixed z-50 max-w-xs p-2 text-sm text-white bg-gray-800 rounded-lg shadow-lg dark:bg-gray-700 whitespace-normal break-words">
			<slot />
		</div>
	</teleport>
</template>

<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
const props = defineProps<{
	triggerRef: HTMLElement | null
	text: string
	openOn: 'hover' | 'click'
}>()
const visible = ref(false)
const style = ref<Record<string, string>>({})

let enter: () => void
let leave: () => void
let clicker: () => void

onMounted(() => {
	if (!props.triggerRef) return
	const trigger = props.triggerRef

	// position the tooltip
	function updatePosition() {
		const r = trigger.getBoundingClientRect()
		nextTick(() => {
			style.value = {
				top: `${r.top - 8}px`,
				left: `${r.left + r.width / 2}px`,
				transform: 'translateX(-50%) translateY(-100%)'
			}
		})
	}

	if (props.openOn === 'hover') {
		enter = () => { updatePosition(); visible.value = true }
		leave = () => { visible.value = false }
		trigger.addEventListener('mouseenter', enter)
		trigger.addEventListener('mouseleave', leave)
	} else {
		clicker = () => { updatePosition(); visible.value = !visible.value }
		trigger.addEventListener('click', clicker)
	}
})

onBeforeUnmount(() => {
	if (!props.triggerRef) return
	const trigger = props.triggerRef
	if (props.openOn === 'hover') {
		trigger.removeEventListener('mouseenter', enter!)
		trigger.removeEventListener('mouseleave', leave!)
	} else {
		trigger.removeEventListener('click', clicker!)
	}
})
</script>
