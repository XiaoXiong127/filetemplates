import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'

export interface Template {
    id: number
    name: string
    fileId: number
    fileExt: string
    versionCode: string
    size: number
    updatedAt: string
    user: string
    parentId?: number // Added for folder structure mapping
}

export interface TemplateListResponse {
    templates: Template[]
    permissions: {
        isAdmin: boolean
    }
}

export function renameTemplate(id: number, name: string) {
    return axios.put(
        generateUrl(`/apps/filetemplates/api/templates/${id}`),
        { name }
    )
}

export function deleteTemplate(id: number) {
    return axios.delete(
        generateUrl(`/apps/filetemplates/api/templates/${id}`)
    )
}

export function renameFolder(id: number, name: string) {
    return axios.put(
        generateUrl(`/apps/filetemplates/api/folders/${id}`),
        { name }
    )
}

export function deleteFolder(id: number) {
    return axios.delete(
        generateUrl(`/apps/filetemplates/api/folders/${id}`)
    )
}

export interface Folder {
    id: number
    label: string
    children: Folder[]
}

export function fetchTemplates() {
    return axios.get<Template[] | TemplateListResponse>(generateUrl('/apps/filetemplates/api/templates'))
}

export function fetchFolders() {
    return axios.get<Folder[]>(generateUrl('/apps/filetemplates/api/folders'))
}

export function fetchPermissions() {
    return axios.get<{ isAdmin: boolean }>(generateUrl('/apps/filetemplates/api/permissions'))
}

export function fetchCurrentUser() {
    return axios.get<{
        ocs: {
            data: {
                id: string
                groups?: string[]
            }
        }
    }>(generateUrl('/ocs/v2.php/cloud/user'), {
        params: { format: 'json' },
        headers: { 'OCS-APIRequest': 'true' },
    })
}

export function createFolder(parentId: number, name: string) {
    return axios.post(
        generateUrl('/apps/filetemplates/api/folders'),
        { parentId, name }
    )
}

export function createFromTemplate(id: number, payload: { targetDir: string, filename: string }) {
    return axios.post(
        generateUrl(`/apps/filetemplates/api/templates/${id}/create`),
        payload
    )
}

export function preparePreview(id: number) {
    return axios.get<{ fileId: number, path: string }>(
        generateUrl(`/apps/filetemplates/api/templates/${id}/preview`)
    )
}

export function uploadTemplate(file: File, name: string, parentId: number = 0) {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('name', name)
    formData.append('parentId', parentId.toString())
    
    return axios.post(
        generateUrl('/apps/filetemplates/api/templates/upload'),
        formData,
        {
            headers: {
                'Content-Type': 'multipart/form-data'
            },
            timeout: 120000,
        }
    )
}
