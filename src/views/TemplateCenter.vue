<template>
	<NcContent app-name="filetemplates">
		<NcAppNavigation>
			<template #list>
				<NcAppNavigationItem
					name="模板库 (根目录)"
					:icon="selectedFolderId === 0 ? 'icon-folder' : 'icon-folder-sidebar'"
					:active="selectedFolderId === 0"
					@click="selectFolder(0)"
				>
					<template #actions>
						<NcActionButton icon="icon-add" @click.stop="initCreateFolder" title="新建文件夹" />
					</template>
				</NcAppNavigationItem>
				
				<div class="folder-tree-container">
					<FolderTreeItem 
						v-for="folder in folderTree" 
						:key="folder.id" 
						:folder="folder" 
						:selected-id="selectedFolderId" 
						@select="selectFolder"
						@rename="handleRenameFolder"
						@delete="handleDeleteFolder"
					/>
				</div>
			</template>
		</NcAppNavigation>

		<NcAppContent>
			<div class="main-layout">
				<div class="header-bar">
					<NcBreadcrumbs>
						<NcBreadcrumb :to="{}" @click="selectFolder(0)">
							<template #icon>
								<span class="icon-home"></span>
							</template>
							模板库
						</NcBreadcrumb>
						<NcBreadcrumb v-if="currentFolderName" :to="{}">
							{{ currentFolderName }}
						</NcBreadcrumb>
					</NcBreadcrumbs>
					
					<div class="header-actions">
						<NcButton v-if="canManageTemplates" type="primary" @click="showUpload = !showUpload" :disabled="selectedFolderId === null">
							<template #icon>
								<span class="icon-add-white"></span>
							</template>
							{{ showUpload ? '取消' : '模板上传' }}
						</NcButton>
					</div>
				</div>

				<div class="scroll-content">
					<!-- Upload Form -->
					<div v-if="showUpload && canManageTemplates" class="upload-section">
						<div class="upload-header">
							<h3>上传新模板</h3>
							<NcButton type="tertiary" @click="showUpload = false" aria-label="关闭">
								<template #icon>
									<span class="icon-close"></span>
								</template>
							</NcButton>
						</div>
						<div class="upload-content">
							<div class="form-group">
								<label class="form-label">模板名称</label>
								<input 
									v-model="uploadName" 
									type="text" 
									placeholder="请输入模板名称" 
									class="nc-input" 
								/>
							</div>
							<div class="form-group">
								<label class="form-label">模板文件</label>
								<div class="file-input-wrapper">
									<input ref="fileInput" type="file" @change="handleFileChange" class="hidden-file-input" />
									<NcButton @click="triggerFileSelect">
										<template #icon>
											<span class="icon-upload"></span>
										</template>
										{{ uploadFile ? '重新选择' : '选择文件' }}
									</NcButton>
									<span class="file-name" :class="{ 'placeholder': !uploadFile }">
										{{ uploadFile ? uploadFile.name : '未选择任何文件' }}
									</span>
								</div>
							</div>
							<div class="form-actions">
								<NcButton type="primary" @click="handleUpload" :disabled="!uploadFile || !uploadName">
									<template #icon>
										<span class="icon-upload-white"></span>
									</template>
									开始上传
								</NcButton>
							</div>
						</div>
					</div>

					<!-- Message -->
					<div v-if="message" class="message-banner" :class="message.type">
						{{ message.text }}
					</div>

					<!-- File List Table -->
					<table class="list-table">
						<thead>
							<tr>
								<th class="col-icon"></th>
								<th class="col-name" @click="sortBy('name')">名称</th>
								<th class="col-size" @click="sortBy('size')">大小</th>
								<th class="col-date" @click="sortBy('updatedAt')">修改日期</th>
								<th class="col-user" @click="sortBy('user')">用户</th>
								<th class="col-action">操作</th>
							</tr>
						</thead>
						<tbody>
							<tr v-if="loading">
								<td colspan="6" class="loading-state"><span class="icon-loading-small spin"></span> Loading...</td>
							</tr>
							<tr v-else-if="filteredTemplates.length === 0">
								<td colspan="6" class="empty-state">暂无模板</td>
							</tr>
							<tr v-else v-for="t in filteredTemplates" :key="t.id" class="list-row" @click="handlePreview(t)">
								<td class="col-icon">
									<img :src="getIcon(t.fileExt)" alt="" class="file-icon">
								</td>
								<td class="col-name">
									<span class="filename">{{ t.name }}.{{ t.fileExt.toLowerCase() }}</span>
								</td>
								<td class="col-size">{{ formatSize(t.size) }}</td>
								<td class="col-date">{{ formatTime(t.updatedAt) }}</td>
								<td class="col-user">
									{{ t.user }}
								</td>
								<td class="col-action" @click.stop>
								<NcActions>
									<NcActionText @click="handleUse(t)">使用模板</NcActionText>
									<NcActionText @click="handleRenameTemplate(t)">重命名</NcActionText>
									<NcActionText v-if="canManageTemplates" @click="handleDeleteTemplate(t)">删除</NcActionText>
								</NcActions>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</NcAppContent>
	</NcContent>

	<CreateFolderDialog
		v-model:open="isCreatingFolder"
		:loading="createLoading"
		:error="createError"
		:existing-names="existingFolderNames"
		@submit="onConfirmCreateFolder"
	/>
	
	<!-- Rename Dialog -->
	<RenameDialog
		v-model:open="isRenaming"
		:loading="renameLoading"
		:initial-name="renameName"
		:error="renameError"
		@submit="confirmRename"
	/>

	<!-- Delete Confirm Dialog -->
	<NcModal
		v-if="isDeleting"
		title=""
		@close="cancelDelete"
		size="small"
		:can-close="!deleteLoading"
		class="delete-modal"
	>
		<div class="delete-modal__body">
			<div class="delete-modal__header">
				<div class="delete-modal__icon-wrapper">
					<span class="icon-delete delete-modal__icon" aria-hidden="true" />
				</div>
				<div class="delete-modal__text">
					<div class="delete-modal__headline">确定要删除该模板吗？</div>
					<div class="delete-modal__desc">
						<span class="delete-modal__name">"{{ deleteItemName }}"</span>
						将会被永久删除，此操作无法撤销。
					</div>
				</div>
			</div>
		</div>
		<div class="delete-modal__actions">
			<NcButton @click="cancelDelete" :disabled="deleteLoading" type="tertiary">取消</NcButton>
			<NcButton type="error" @click="confirmDelete" :disabled="deleteLoading">
				<template #icon v-if="deleteLoading">
					<span class="icon-loading-small spin"></span>
				</template>
				{{ deleteLoading ? '删除中...' : '删除' }}
			</NcButton>
		</div>
	</NcModal>
</template>


<style scoped>
.main-layout {
	height: 100%;
	display: flex;
	flex-direction: column;
	overflow: hidden;
}

.header-bar {
	padding: 10px 20px;
	border-bottom: 1px solid var(--color-border);
	display: flex;
	justify-content: space-between;
	align-items: center;
	background-color: var(--color-main-background);
}

.header-actions {
	display: flex;
	gap: 10px;
}

.upload-section {
	padding: 20px;
	background-color: var(--color-main-background);
	border-bottom: 1px solid var(--color-border);
}

.list-table {
	width: 100%;
	border-collapse: collapse;
	table-layout: fixed;
}

.list-table thead {
	position: sticky;
	top: 0;
	background-color: var(--color-main-background);
	z-index: 10;
	box-shadow: 0 1px 0 var(--color-border);
}

.list-table th {
	text-align: left;
	padding: 10px;
	font-weight: normal;
	color: var(--color-text-maxcontrast);
	border-bottom: 1px solid var(--color-border);
	cursor: pointer;
}

.list-table th:hover {
	background-color: var(--color-background-hover);
}

.list-table td {
	padding: 10px;
	border-bottom: 1px solid var(--color-border);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.delete-modal__body {
	padding: 24px 24px 12px;
}

.delete-modal__header {
	display: flex;
	align-items: flex-start;
	gap: 16px;
}

.delete-modal__icon-wrapper {
	width: 48px;
	height: 48px;
	border-radius: 50%;
	display: flex;
	align-items: center;
	justify-content: center;
	background-color: var(--color-error-light);
	flex-shrink: 0;
}

.delete-modal__icon {
	color: var(--color-error);
	font-size: 24px;
	opacity: 1;
	/* Force icon font size/color if overridden by class */
	width: 24px;
	height: 24px;
	background-size: 24px;
}

.delete-modal__text {
	flex: 1;
	min-width: 0;
	padding-top: 2px;
}

.delete-modal__headline {
	font-size: 18px;
	font-weight: bold;
	line-height: 1.4;
	color: var(--color-main-text);
	margin-bottom: 8px;
}

.delete-modal__desc {
	font-size: 14px;
	color: var(--color-text-maxcontrast);
	line-height: 1.6;
}

.delete-modal__name {
	font-weight: 600;
	color: var(--color-main-text);
	word-break: break-all;
}

.delete-modal__actions {
	display: flex;
	justify-content: flex-end;
	gap: 12px;
	padding: 12px 24px 24px;
}

.list-row:hover {
	background-color: var(--color-background-hover);
}

.list-row {
	cursor: pointer;
}

.col-icon { width: 48px; text-align: center; }
.col-name { width: auto; }
.col-size { width: 100px; }
.col-date { width: 150px; }
.col-user { width: 120px; }
.col-action { width: 120px; text-align: right; }

.file-icon {
	width: 32px;
	height: 32px;
	vertical-align: middle;
}

.filename {
	font-weight: bold;
}

.message-banner {
	padding: 10px 20px;
	background-color: var(--color-success);
	color: var(--color-main-text);
}

.message-banner.error {
	background-color: var(--color-error);
	color: var(--color-text-light);
}

.empty-state, .loading-state {
	text-align: center;
	padding: 50px;
	color: var(--color-text-maxcontrast);
}

.folder-tree-container {
	flex: 1;
	overflow-y: auto;
}

.create-folder-input-wrapper {
	padding: 5px 15px;
}

.app-navigation-input {
	width: 100%;
	padding: 5px;
	border: 1px solid var(--color-border);
	border-radius: 3px;
}

.scroll-content {
	flex: 1;
	overflow-y: auto;
	position: relative;
}

/* Scrollbar styling for table container if needed */
.list-table tbody {
	overflow-y: auto;
}

.create-folder-inline {
	padding: 0 5px;
}

.create-folder-form {
	display: flex;
	align-items: center;
	height: 44px;
	padding: 0 10px;
}

.create-folder-input {
	width: 100%;
	height: 34px;
	padding: 0 10px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background-color: var(--color-main-background);
	color: var(--color-main-text);
}

.create-folder-input:focus {
	border-color: var(--color-primary-element);
	outline: none;
	box-shadow: 0 0 0 2px var(--color-primary-element-light);
}

.folder-tree-container {
	flex: 1;
	overflow-y: auto;
}
</style>

<script setup lang="ts">
import { ref, onMounted, computed, nextTick, defineComponent, h } from 'vue'
import { fetchTemplates, createFromTemplate, preparePreview, uploadTemplate, fetchFolders, createFolder, renameTemplate, deleteTemplate, renameFolder, deleteFolder, type Template, type Folder } from '../api/template'
import { applyTemplateFilters } from './templateFilter'
import { generateUrl, imagePath } from '@nextcloud/router'
import { NcContent, NcAppNavigation, NcAppNavigationItem, NcAppContent, NcButton, NcBreadcrumbs, NcBreadcrumb, NcActionButton, NcActions, NcActionCheckbox, NcActionInput, NcActionLink, NcActionRouter, NcActionSeparator, NcActionText, NcActionTextEditable, NcModal, NcTextField } from '@nextcloud/vue'
import CreateFolderDialog from '../components/CreateFolderDialog.vue'
import RenameDialog from '../components/RenameDialog.vue'

// Recursive Folder Tree Component
const FolderTreeItem = defineComponent({
	props: ['folder', 'selectedId'],
	emits: ['select', 'rename', 'delete'],
	setup(props, { emit }) {
		return () => [
			h(NcAppNavigationItem, {
				name: props.folder.label,
				icon: 'icon-folder',
				active: props.selectedId === props.folder.id,
				class: 'folder-tree-item',
				onClick: () => emit('select', props.folder.id)
			}, {
				actions: () => [
					h(NcActionButton, {
						icon: 'icon-rename',
						title: '重命名',
						onClick: (e: Event) => {
							e.stopPropagation()
							emit('rename', props.folder)
						}
					}),
					canManageTemplates.value
						? h(NcActionButton, {
							icon: 'icon-delete',
							title: '删除',
							onClick: (e: Event) => {
								e.stopPropagation()
								emit('delete', props.folder)
							}
						})
						: null
				].filter(Boolean)
			}),
			props.folder.children && props.folder.children.length > 0
				? h('div', { class: 'sub-tree', style: 'padding-left: 15px' }, 
					props.folder.children.map((child: any) => h(FolderTreeItem, {
						folder: child,
						selectedId: props.selectedId,
						onSelect: (id: number) => emit('select', id),
						onRename: (folder: Folder) => emit('rename', folder),
						onDelete: (folder: Folder) => emit('delete', folder)
					}))
				)
				: null
		]
	}
})

const templates = ref<Template[]>([])
const folderTree = ref<Folder[]>([])
type MessageType = 'info' | 'success' | 'error'
const message = ref<{ type: MessageType, text: string } | null>(null)
const loading = ref(true)
const searchQuery = ref('')
const sortByField = ref('updatedAt')
const sortDesc = ref(true)

function setMessage(type: MessageType, text: string) {
	message.value = { type, text }
}

// Folder State
const selectedFolderId = ref<number | null>(0) // Default to root (0)
const currentFolderName = computed(() => {
	if (selectedFolderId.value === 0) return ''
	const findName = (id: number, nodes: Folder[]): string => {
		for (const node of nodes) {
			if (node.id === id) return node.label
			if (node.children) {
				const found = findName(id, node.children)
				if (found) return found
			}
		}
		return ''
	}
	return findName(selectedFolderId.value as number, folderTree.value)
})

// Create Folder State
const isCreatingFolder = ref(false)
const createLoading = ref(false)
const createError = ref('')

const existingFolderNames = computed(() => {
	let siblings: Folder[] = []
	if (selectedFolderId.value === 0) {
		siblings = folderTree.value
	} else {
		const findNode = (id: number, nodes: Folder[]): Folder | null => {
			for (const node of nodes) {
				if (node.id === id) return node
				if (node.children) {
					const found = findNode(id, node.children)
					if (found) return found
				}
			}
			return null
		}
		const parent = findNode(selectedFolderId.value!, folderTree.value)
		siblings = parent ? parent.children : []
	}
	return siblings.map(f => f.label)
})

// Upload state
const showUpload = ref(false)
const uploadName = ref('')
const uploadFile = ref<File | null>(null)
const canManageTemplates = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)

function triggerFileSelect() {
	fileInput.value?.click()
}

onMounted(async () => {
	await Promise.all([loadTemplates(), loadFolders()])
})

async function loadTemplates(options: { silent?: boolean } = {}) {
	let ok = true
	loading.value = true
	try {
		const res = await fetchTemplates()
		if (res.data && 'permissions' in res.data) {
			// New response format with permissions
			templates.value = res.data.templates
			canManageTemplates.value = res.data.permissions.isAdmin
		} else {
			// Fallback for old response format
			templates.value = res.data as Template[]
		}
	} catch (e) {
		ok = false
		const errorMessage = e?.response?.data?.error || 'Failed to load templates'
		console.error('Failed to load templates', e)
		if (!options.silent) {
			setMessage('error', errorMessage)
		}
	} finally {
		loading.value = false
	}
	return ok
}

async function loadFolders(options: { silent?: boolean } = {}) {
	let ok = true
	try {
		const res = await fetchFolders()
		folderTree.value = res.data
	} catch (e) {
		ok = false
		console.error(e)
		if (!options.silent) {
			setMessage('error', 'Failed to load folders')
		}
	}
	return ok
}

function selectFolder(id: number) {
	selectedFolderId.value = id
	showUpload.value = false
}

// Folder Creation Logic
async function initCreateFolder() {
	if (selectedFolderId.value === null) {
		setMessage('error', '请先选择一个父文件夹')
		return
	}
	isCreatingFolder.value = true
	createError.value = ''
}

async function onConfirmCreateFolder(name: string) {
	createLoading.value = true
	createError.value = ''
	
	try {
		await createFolder(selectedFolderId.value!, name)
		setMessage('success', '文件夹创建成功')
		isCreatingFolder.value = false
		await loadFolders()
	} catch (e: any) {
		console.error('Failed to create folder:', e)
		const errorMsg = e.response?.data?.error || '创建文件夹失败'
		createError.value = errorMsg
		// Don't close modal, show error inside
	} finally {
		createLoading.value = false
	}
}

// Icons
const iconByExtension: Record<string, string> = {
	doc: 'Word.svg',
	docx: 'Word.svg',
	xls: 'excel.svg',
	xlsx: 'excel.svg',
	csv: 'excel.svg',
	pdf: 'pdf.svg',
	ppt: 'ppt.svg',
	pptx: 'ppt.svg',
}

function getIcon(ext: string): string {
	const normalized = ext.trim().toLowerCase().replace(/^\./, '')
	const icon = iconByExtension[normalized]
	if (icon) return imagePath('filetemplates', icon)
	return imagePath('filetemplates', 'document.svg')
}

// Formatting
function formatSize(bytes: number): string {
	if (bytes === 0) return '0 B'
	const k = 1024
	const sizes = ['B', 'KB', 'MB', 'GB']
	const i = Math.floor(Math.log(bytes) / Math.log(k))
	return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i]
}

function formatTime(dateStr: string): string {
	if (!dateStr) return ''
	const date = new Date(dateStr)
	const now = new Date()
	const diff = (now.getTime() - date.getTime()) / 1000

	if (diff < 60) return '刚刚'
	if (diff < 3600) return Math.floor(diff / 60) + '分钟前'
	if (diff < 86400) return Math.floor(diff / 3600) + '小时前'
	if (diff < 604800) return Math.floor(diff / 86400) + '天前'
	
	return date.toLocaleDateString()
}

// Sorting & Filtering
function sortBy(field: string) {
	if (sortByField.value === field) {
		sortDesc.value = !sortDesc.value
	} else {
		sortByField.value = field
		sortDesc.value = true
	}
}

const filteredTemplates = computed(() => {
	return applyTemplateFilters(
		templates.value,
		selectedFolderId.value,
		searchQuery.value,
		sortByField.value,
		sortDesc.value
	)
})

// Rename State
const isRenaming = ref(false)
const renameName = ref('')
const renameTarget = ref<{ type: 'folder' | 'template', id: number } | null>(null)
const renameLoading = ref(false)
const renameError = ref('')

// Delete State
const isDeleting = ref(false)
const deleteTarget = ref<{ type: 'folder' | 'template', id: number } | null>(null)
const deleteItemName = ref('')
const deleteLoading = ref(false)

// Rename Handlers
function handleRenameFolder(folder: Folder) {
	renameTarget.value = { type: 'folder', id: folder.id }
	renameName.value = folder.label
	isRenaming.value = true
	renameError.value = ''
}

function handleRenameTemplate(template: Template) {
	renameTarget.value = { type: 'template', id: template.id }
	renameName.value = template.name
	isRenaming.value = true
	renameError.value = ''
}

function cancelRename() {
	isRenaming.value = false
	renameName.value = ''
	renameTarget.value = null
	renameError.value = ''
}

async function confirmRename(newName: string) {
	if (!renameTarget.value) return
	
	renameLoading.value = true
	renameError.value = ''
	try {
		if (renameTarget.value.type === 'folder') {
			await renameFolder(renameTarget.value.id, newName)
			await loadFolders()
		} else {
			await renameTemplate(renameTarget.value.id, newName)
			await loadTemplates()
		}
		isRenaming.value = false
		setMessage('success', '重命名成功')
	} catch (e: any) {
		console.error('Rename failed:', e)
		renameError.value = e.response?.data?.error || '重命名失败'
	} finally {
		renameLoading.value = false
	}
}

// Delete Handlers
function handleDeleteFolder(folder: Folder) {
	deleteTarget.value = { type: 'folder', id: folder.id }
	deleteItemName.value = folder.label
	isDeleting.value = true
}

function handleDeleteTemplate(template: Template) {
	deleteTarget.value = { type: 'template', id: template.id }
	deleteItemName.value = template.name
	isDeleting.value = true
}

function cancelDelete() {
	deleteLoading.value = false
	isDeleting.value = false
	deleteTarget.value = null
	deleteItemName.value = ''
}

async function confirmDelete() {
	if (!deleteTarget.value) return
	const target = deleteTarget.value
	
	deleteLoading.value = true
	try {
		if (target.type === 'folder') {
			await deleteFolder(target.id)
			// If deleted current folder or its parent, reset to root
			if (selectedFolderId.value === target.id) {
				selectedFolderId.value = 0
			}
			await loadFolders()
		} else {
			await deleteTemplate(target.id)
			await loadTemplates()
		}
		cancelDelete()
		setMessage('success', '删除成功')
	} catch (e: any) {
		console.error('Delete failed:', e)
		setMessage('error', e.response?.data?.error || '删除失败')
	} finally {
		deleteLoading.value = false
	}
}

async function handlePreview(template: Template) {
	if (!template.id) {
		setMessage('error', '无法预览：缺少模板ID')
		return
	}

	const previewWindow = window.open('about:blank', '_blank')
	try {
		setMessage('info', '正在准备预览文件...')
		const res = await preparePreview(template.id)
		const fileId = (res?.data as any)?.fileId
		if (!fileId) {
			throw new Error('预览文件准备失败')
		}
		const url = generateUrl(`/apps/onlyoffice/${fileId}`)
		if (previewWindow) {
			try {
				previewWindow.opener = null
			} catch (err) {
				console.error('Failed to detach opener:', err)
			}
			previewWindow.location.assign(url)
			setMessage('success', '已在新标签页打开预览')
			return
		}

		window.location.assign(url)
	} catch (e: any) {
		if (previewWindow && !previewWindow.closed) {
			previewWindow.close()
		}
		console.error('Preview failed:', e)
		setMessage('error', e.response?.data?.error || e.message || '预览失败')
	}
}

// Upload Handlers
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
	if (selectedFolderId.value === null) {
		setMessage('error', '请先选择目标文件夹')
		return
	}

	const startTimestamp = Date.now()
	const beforeIds = new Set(templates.value.map(t => t.id))
	const expectedExt = (() => {
		const dotIndex = uploadFile.value?.name.lastIndexOf('.') ?? -1
		if (dotIndex <= -1) return ''
		return uploadFile.value!.name.slice(dotIndex + 1).toUpperCase()
	})()

	setMessage('info', '正在上传...')
	try {
		const res = await uploadTemplate(uploadFile.value, uploadName.value, selectedFolderId.value)
		const maybeError = (res?.data as any)?.error
		const maybeId = (res?.data as any)?.id
		if (maybeError) {
			throw new Error(maybeError)
		}
		if (!maybeId) {
			throw new Error('Unexpected upload response')
		}

		const cached = (res?.data as any)?.cached
		const cacheError = (res?.data as any)?.cacheError
		if (cached === false) {
			const suffix = cacheError ? `：${cacheError}` : ''
			setMessage('success', `上传成功（缓存失败，已自动降级）${suffix}`)
		} else {
			setMessage('success', '上传成功')
		}
		showUpload.value = false
		uploadName.value = ''
		uploadFile.value = null

		const refreshed = await loadTemplates({ silent: true })
		if (!refreshed) {
			setMessage('success', '上传成功（列表刷新失败，可手动刷新页面）')
		}
	} catch (e: any) {
		const errorMessage = e?.response?.data?.error
			|| (typeof e?.message === 'string' ? e.message : '')
			|| '上传失败'

		console.error('[TemplateUpload] request failed', {
			error: e,
			code: e?.code,
			status: e?.response?.status,
			message: errorMessage,
		})

		setMessage('info', '网络异常，正在校验上传结果...')
		const reconciled = await reconcileUploadResult({
			expectedName: uploadName.value,
			expectedParentId: selectedFolderId.value,
			expectedExt,
			beforeIds,
			startTimestamp,
		})

		if (reconciled) {
			setMessage('success', '上传成功（网络异常后已校验）')
			showUpload.value = false
			uploadName.value = ''
			uploadFile.value = null
			return
		}

		setMessage('error', errorMessage)
	}
}

async function handleUse(t: Template) {
	setMessage('info', `正在从模板创建：${t.name}...`)
	try {
		const filename = `${t.name}.${t.fileExt.toLowerCase()}`
		await createFromTemplate(t.id, {
			targetDir: '/',
			filename: filename
		})
		setMessage('success', `创建成功：${filename}`)
	} catch (e: any) {
		console.error(e)
		setMessage('error', e.response?.data?.error || '创建失败')
	}
}

function wait(ms: number) {
	return new Promise<void>((resolve) => {
		window.setTimeout(() => resolve(), ms)
	})
}

async function reconcileUploadResult(payload: {
	expectedName: string
	expectedParentId: number
	expectedExt: string
	beforeIds: Set<number>
	startTimestamp: number
}): Promise<boolean> {
	const attempts = [0, 1000, 2000, 4000, 6000, 8000]

	for (const delayMs of attempts) {
		if (delayMs > 0) {
			await wait(delayMs)
		}

		try {
			const res = await fetchTemplates()
			const list = res.data
			const matched = list.find((t) => {
				const createdMs = parseMaybeTimestampMs(t.updatedAt)
				const timeOk = createdMs === null || createdMs >= payload.startTimestamp - 5000
				const parentId = t.parentId ?? 0
				const extOk = payload.expectedExt === '' || t.fileExt === payload.expectedExt
				return !payload.beforeIds.has(t.id)
					&& t.name === payload.expectedName
					&& parentId === payload.expectedParentId
					&& timeOk
					&& extOk
			})

			if (matched) {
				templates.value = list
				return true
			}
		} catch (err) {
			console.error('[TemplateUpload] reconcile fetch failed', err)
		}
	}

	return false
}

function parseMaybeTimestampMs(value: string) {
	const firstTry = Date.parse(value)
	if (!Number.isNaN(firstTry)) return firstTry
	const normalized = value.includes(' ') ? value.replace(' ', 'T') : value
	const secondTry = Date.parse(normalized)
	if (!Number.isNaN(secondTry)) return secondTry
	return null
}
</script>

<style scoped>
/* Use Nextcloud variables and native styles where possible */
.main-layout {
	padding: 20px;
	height: 100%;
	display: flex;
	flex-direction: column;
	box-sizing: border-box;
}

.header-bar {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 20px;
	padding-bottom: 10px;
}

.header-actions {
	display: flex;
	gap: 10px;
}

/* Upload Section */
.upload-section {
	padding: 24px;
	background-color: var(--color-main-background);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	margin-bottom: 24px;
	box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.upload-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 20px;
	border-bottom: 1px solid var(--color-border);
	padding-bottom: 10px;
}

.upload-header h3 {
	margin: 0;
	font-size: 18px;
	font-weight: bold;
	color: var(--color-main-text);
}

.upload-content {
	display: flex;
	flex-direction: column;
	gap: 20px;
}

.form-group {
	display: flex;
	flex-direction: column;
	gap: 8px;
}

.form-label {
	font-weight: 600;
	color: var(--color-text-maxcontrast);
}

.nc-input {
	padding: 10px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	width: 100%;
	max-width: 400px;
	background-color: var(--color-main-background);
	color: var(--color-main-text);
	transition: border-color 0.2s;
}

.nc-input:focus {
	border-color: var(--color-primary-element);
	outline: none;
	box-shadow: 0 0 0 2px var(--color-primary-element-light);
}

.file-input-wrapper {
	display: flex;
	align-items: center;
	gap: 12px;
}

.hidden-file-input {
	display: none;
}

.file-name {
	color: var(--color-main-text);
	font-size: 14px;
}

.file-name.placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
}

.form-actions {
	display: flex;
	justify-content: flex-end;
	margin-top: 10px;
}

/* Table Styles */
.list-table {
	width: 100%;
	border-collapse: collapse;
	table-layout: fixed;
}

.list-table thead {
	position: sticky;
	top: 0;
	background-color: var(--color-main-background);
	z-index: 10;
	box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.list-table th {
	text-align: left;
	padding: 12px;
	font-weight: 600;
	color: var(--color-text-maxcontrast);
	border-bottom: 1px solid var(--color-border);
	cursor: pointer;
	transition: background-color 0.2s;
}

.list-table th:hover {
	background-color: var(--color-background-hover);
	color: var(--color-main-text);
}

.list-table td {
	padding: 12px;
	border-bottom: 1px solid var(--color-border);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
	color: var(--color-main-text);
	vertical-align: middle;
}

.list-row {
	cursor: pointer;
	transition: background-color 0.1s;
}

.list-row:hover {
	background-color: var(--color-background-hover);
}

.list-row:hover td {
	background-color: var(--color-background-hover);
}

/* Columns */
.col-icon { width: 50px; text-align: center; }
.col-name { width: auto; }
.col-size { width: 120px; }
.col-date { width: 180px; }
.col-user { width: 150px; }
.col-action { width: 150px; text-align: right; }

.file-icon {
	width: 32px;
	height: 32px;
	vertical-align: middle;
}

.filename {
	font-weight: 600;
	font-size: 15px;
}

/* Delete Modal (Preserved) */
.delete-modal__body {
	padding: 24px 24px 12px;
}

.delete-modal__header {
	display: flex;
	align-items: flex-start;
	gap: 16px;
}

.delete-modal__icon-wrapper {
	width: 48px;
	height: 48px;
	border-radius: 50%;
	display: flex;
	align-items: center;
	justify-content: center;
	background-color: var(--color-error-light);
	flex-shrink: 0;
}

.delete-modal__icon {
	color: var(--color-error);
	font-size: 24px;
	opacity: 1;
	width: 24px;
	height: 24px;
	background-size: 24px;
}

.delete-modal__text {
	flex: 1;
	min-width: 0;
	padding-top: 2px;
}

.delete-modal__headline {
	font-size: 18px;
	font-weight: bold;
	line-height: 1.4;
	color: var(--color-main-text);
	margin-bottom: 8px;
}

.delete-modal__desc {
	font-size: 14px;
	color: var(--color-text-maxcontrast);
	line-height: 1.6;
}

.delete-modal__name {
	font-weight: 600;
	color: var(--color-main-text);
	word-break: break-all;
}

.delete-modal__actions {
	display: flex;
	justify-content: flex-end;
	gap: 12px;
	padding: 12px 24px 24px;
}

/* Message Banner */
.message-banner {
	padding: 12px 16px;
	margin-bottom: 20px;
	border-radius: var(--border-radius);
	font-weight: 500;
	color: var(--color-main-text);
}

.message-banner.success {
	background-color: var(--color-success);
	color: var(--color-main-background);
}

.message-banner.error {
	background-color: var(--color-error);
	color: var(--color-text-light);
}

.message-banner.info {
	background-color: var(--color-background-hover);
}

/* States */
.empty-state, .loading-state {
	text-align: center;
	padding: 60px;
	color: var(--color-text-maxcontrast);
	font-size: 16px;
}

.spin {
	animation: spin 1s infinite linear;
}

@keyframes spin {
	from { transform: rotate(0deg); }
	to { transform: rotate(360deg); }
}

/* Layout Helpers */
.folder-tree-container {
	flex: 1;
	overflow-y: auto;
}

.create-folder-input-wrapper {
	padding: 5px 15px;
}

.app-navigation-input {
	width: 100%;
	padding: 5px;
	border: 1px solid var(--color-border);
	border-radius: 3px;
}

.scroll-content {
	flex: 1;
	overflow-y: auto;
	position: relative;
}

.list-table tbody {
	overflow-y: auto;
}

.create-folder-inline {
	padding: 0 5px;
}

.create-folder-form {
	display: flex;
	align-items: center;
	height: 44px;
	padding: 0 10px;
}

.create-folder-input {
	width: 100%;
	height: 34px;
	padding: 0 10px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background-color: var(--color-main-background);
	color: var(--color-main-text);
}

.create-folder-input:focus {
	border-color: var(--color-primary-element);
	outline: none;
	box-shadow: 0 0 0 2px var(--color-primary-element-light);
}

.new-folder-modal {
	padding: 10px;
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.modal-label {
	font-weight: bold;
	color: var(--color-text-maxcontrast);
}

.modal-input {
	width: 100%;
	padding: 10px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	font-size: 16px;
}

.modal-input:focus {
	border-color: var(--color-primary-element);
	box-shadow: 0 0 0 2px var(--color-primary-element-light);
}
</style>
