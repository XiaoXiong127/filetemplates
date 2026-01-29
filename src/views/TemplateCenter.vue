<template>
	<div class="template-center">
		<h2>File Template Center</h2>
		<ul v-if="templates.length">
			<li v-for="t in templates" :key="t.id" class="template-item">
				<span>{{ t.name }} ({{ t.fileExt }} / {{ t.versionCode }})</span>
				<button @click="handleUse(t)">Use Template</button>
			</li>
		</ul>
		<div v-else>
			No templates found.
		</div>
		
		<div v-if="message" class="message">
			{{ message }}
		</div>
	</div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { fetchTemplates, createFromTemplate, type Template } from '../api/template'

const templates = ref<Template[]>([])
const message = ref('')

onMounted(async () => {
	try {
		const res = await fetchTemplates()
		templates.value = res.data
	} catch (e) {
		console.error(e)
		message.value = 'Failed to load templates'
	}
})

async function handleUse(t: Template) {
	message.value = `Creating file from ${t.name}...`
	try {
		const filename = `${t.name}.${t.fileExt.toLowerCase()}`
		await createFromTemplate(t.id, {
			targetDir: '/', // Default to root for now
			filename: filename
		})
		message.value = `Success! Created ${filename} in root.`
	} catch (e: any) {
		console.error(e)
		message.value = e.response?.data?.error || 'Error creating file.'
	}
}
</script>

<style scoped>
.template-center {
	padding: 20px;
}
.template-item {
	margin: 10px 0;
	padding: 10px;
	border: 1px solid #ccc;
	border-radius: 5px;
	display: flex;
	justify-content: space-between;
	align-items: center;
}
.message {
	margin-top: 20px;
	font-weight: bold;
}
</style>
