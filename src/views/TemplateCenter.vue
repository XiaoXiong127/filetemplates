<template>
	<div class="template-center">
		<h2>File Template Center</h2>
		
		<div class="actions">
			<button @click="showUpload = !showUpload">{{ showUpload ? 'Cancel' : 'Upload New Template' }}</button>
		</div>

		<div v-if="showUpload" class="upload-form">
			<h3>Upload Template</h3>
			<div class="form-group">
				<label>Name: </label>
				<input v-model="uploadName" type="text" placeholder="Template Name" />
			</div>
			<div class="form-group">
				<label>File: </label>
				<input type="file" @change="handleFileChange" />
			</div>
			<button @click="handleUpload" :disabled="!uploadFile || !uploadName">Upload</button>
		</div>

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
import { fetchTemplates, createFromTemplate, uploadTemplate, type Template } from '../api/template'

const templates = ref<Template[]>([])
const message = ref('')

const showUpload = ref(false)
const uploadName = ref('')
const uploadFile = ref<File | null>(null)

onMounted(async () => {
	try {
		const res = await fetchTemplates()
		templates.value = res.data
	} catch (e) {
		console.error(e)
		message.value = 'Failed to load templates'
	}
})

function handleFileChange(event: Event) {
	const target = event.target as HTMLInputElement
	if (target.files && target.files[0]) {
		uploadFile.value = target.files[0]
		if (!uploadName.value) {
			const name = target.files[0].name
			uploadName.value = name.substring(0, name.lastIndexOf('.')) || name
		}
	}
}

async function handleUpload() {
	if (!uploadFile.value || !uploadName.value) return
	
	message.value = 'Uploading...'
	try {
		await uploadTemplate(uploadFile.value, uploadName.value)
		message.value = 'Template uploaded successfully!'
		showUpload.value = false
		uploadName.value = ''
		uploadFile.value = null
		
		// Refresh list
		const res = await fetchTemplates()
		templates.value = res.data
	} catch (e: any) {
		console.error(e)
		message.value = e.response?.data?.error || 'Error uploading template.'
	}
}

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
.actions {
	margin-bottom: 20px;
}
.upload-form {
	border: 1px solid #ddd;
	padding: 15px;
	margin-bottom: 20px;
	border-radius: 5px;
	background-color: #f9f9f9;
}
.form-group {
	margin-bottom: 10px;
}
.form-group label {
	display: block;
	margin-bottom: 5px;
}
</style>
