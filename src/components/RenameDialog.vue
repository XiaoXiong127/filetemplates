<template>
	<NcModal
		v-if="open"
		title="重命名"
		@close="handleClose"
		size="small"
		:can-close="!loading"
	>
		<div class="modal-content">
			<form @submit.prevent="handleSubmit">
				<div class="form-group">
					<label for="rename-input" class="modal-label">名称</label>
					<NcTextField
						v-model="localName"
						label="名称"
						:error="!!errorMessage"
						:helper-text="errorMessage || ' '"
						ref="inputRef"
						class="rename-input"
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
				{{ loading ? '保存中...' : '保存' }}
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
	initialName: string
	error?: string
}>()

const emit = defineEmits<{
	(e: 'update:open', value: boolean): void
	(e: 'submit', name: string): void
}>()

const localName = ref('')
const inputRef = ref<any>(null)
const internalError = ref('')

watch(() => props.open, async (val) => {
	if (val) {
		localName.value = props.initialName
		internalError.value = ''
		await nextTick()
		const inputEl = inputRef.value?.$el?.querySelector('input')
		if (inputEl) {
			inputEl.focus()
			inputEl.select()
		}
	}
})

watch(() => props.error, (val) => {
	if (val) internalError.value = val
})

watch(localName, () => {
	internalError.value = ''
})

const errorMessage = computed(() => {
	if (internalError.value) return internalError.value
	if (!localName.value.trim()) return '名称不能为空'
	// Add illegal char check if needed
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

.rename-input {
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
