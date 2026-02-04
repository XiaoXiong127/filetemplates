<template>
	<NcModal
		v-if="open"
		title="创建新文件夹"
		@close="handleClose"
		size="small"
		:can-close="!loading"
	>
		<div class="modal-content">
			<form @submit.prevent="handleSubmit">
				<div class="form-group">
					<label for="folder-name" class="modal-label">文件夹名称</label>
					<NcTextField
						v-model="localName"
						label="名称"
						:error="!!errorMessage"
						:helper-text="errorMessage || ' '"
						ref="inputRef"
						class="folder-name-input"
						:disabled="loading"
						@keyup.enter="handleSubmit"
					/>
				</div>
				<button type="submit" style="display: none;" />
			</form>
		</div>
		<div class="modal-actions">
			<NcButton @click="handleClose" :disabled="loading" type="tertiary">取消</NcButton>
			<NcButton type="primary" @click="handleSubmit" :disabled="loading || !!errorMessage || !localName.trim()">
				<template #icon v-if="loading">
					<span class="icon-loading-small spin"></span>
				</template>
				{{ loading ? '创建中...' : '创建' }}
			</NcButton>
		</div>
	</NcModal>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { NcModal, NcButton, NcTextField } from '@nextcloud/vue'

const props = defineProps<{
	open: boolean
	loading: boolean
	error?: string
	existingNames?: string[]
}>()

const emit = defineEmits<{
	(e: 'update:open', value: boolean): void
	(e: 'submit', name: string): void
}>()

const localName = ref('新建文件夹')
const inputRef = ref<any>(null)
const internalError = ref('')

// Focus input when opened
watch(() => props.open, async (val) => {
	if (val) {
		// Generate default name
		let baseName = '新建文件夹'
		let name = baseName
		let counter = 1
		
		while (props.existingNames?.includes(name)) {
			counter++
			name = `${baseName} (${counter})`
		}
		
		localName.value = name
		internalError.value = ''
		
		await nextTick()
		// NcTextField might need a specific way to focus or we find the input inside
		const inputEl = inputRef.value?.$el?.querySelector('input')
		if (inputEl) {
			inputEl.focus()
			inputEl.select()
		}
	}
})

// Sync external error
watch(() => props.error, (val) => {
	if (val) internalError.value = val
})

// Clear error on input
watch(localName, () => {
	internalError.value = ''
})

const errorMessage = computed(() => {
	if (internalError.value) return internalError.value
	
	const name = localName.value.trim()
	if (!name && localName.value.length > 0) return '名称不能为空'
	
	if (name && props.existingNames?.includes(name)) return '该名称已存在'
	
	const illegalChars = ['/', '\\', ':', '*', '?', '"', '<', '>', '|']
	if (illegalChars.some(char => name.includes(char))) return '名称包含非法字符'
	
	return ''
})

function handleClose() {
	if (!props.loading) {
		emit('update:open', false)
	}
}

function handleSubmit() {
	if (props.loading) return
	
	const name = localName.value.trim()
	if (!name) {
		internalError.value = '名称不能为空'
		return
	}
	
	if (errorMessage.value) return
	
	emit('submit', name)
}
</script>

<style scoped>
.modal-content {
	padding: 24px 24px 12px;
}

.form-group {
	display: flex;
	flex-direction: column;
	gap: 15px;
}

.modal-label {
	font-weight: bold;
	color: var(--color-text-maxcontrast);
	margin-bottom: 5px;
	display: block;
}

.folder-name-input {
	width: 100%;
}

.modal-actions {
	display: flex;
	justify-content: flex-end;
	gap: 12px;
	padding: 12px 24px 24px;
}

.spin {
	animation: spin 1s infinite linear;
}

@keyframes spin {
	from { transform: rotate(0deg); }
	to { transform: rotate(360deg); }
}
</style>
