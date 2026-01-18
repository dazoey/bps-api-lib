<template>
	<router-link to="/" class="lg:hidden">
		<div class="flex gap-2">
			<img class="dark:hidden h-12" src="/images/lemhannas.png" alt="Logo" />
			<img class="hidden dark:block h-12" src="/images/lemhannas.png" alt="Logo" />
			<div class="flex items-center">
				<span class="font-semibold text-xl text-gray-800">
					BPS API
				</span>
			</div>
		</div>
	</router-link>
</template>

<script setup>
import { RouterLink } from 'vue-router'
</script>
