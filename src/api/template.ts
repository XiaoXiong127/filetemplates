import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'

export interface Template {
    id: number
    name: string
    fileExt: string
    versionCode: string
}

export function fetchTemplates() {
    return axios.get<Template[]>(generateUrl('/apps/filetemplates/api/templates'))
}

export function createFromTemplate(id: number, payload: { targetDir: string, filename: string }) {
    return axios.post(
        generateUrl(`/apps/filetemplates/api/templates/${id}/create`),
        payload
    )
}

export function uploadTemplate(file: File, name: string) {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('name', name)
    
    return axios.post(
        generateUrl('/apps/filetemplates/api/templates/upload'),
        formData,
        {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        }
    )
}
