import { describe, it, expect } from 'vitest'
import { applyTemplateFilters } from './templateFilter'
import type { Template } from '../api/template'

const templates: Template[] = [
	{
		id: 1,
		name: 'Alpha',
		fileId: 1001,
		fileExt: 'DOCX',
		versionCode: 'v1.0',
		size: 1200,
		updatedAt: '2024-01-02T10:00:00Z',
		user: 'user-a',
		parentId: 2,
	},
	{
		id: 2,
		name: 'Beta',
		fileId: 1002,
		fileExt: 'XLSX',
		versionCode: 'v1.0',
		size: 800,
		updatedAt: '2024-01-03T10:00:00Z',
		user: 'user-b',
		parentId: 3,
	},
	{
		id: 3,
		name: 'Gamma',
		fileId: 1003,
		fileExt: 'PDF',
		versionCode: 'v1.0',
		size: 400,
		updatedAt: '2024-01-01T10:00:00Z',
		user: 'user-c',
		parentId: 0,
	},
]

describe('TemplateCenter template list filter', () => {
	it('shows all templates for root regardless of search query', () => {
		const result = applyTemplateFilters(templates, 0, 'zzz', 'name', false)
		expect(result.map(item => item.id)).toEqual([1, 2, 3])
	})

	it('keeps folder and search filters for non-root folders', () => {
		const result = applyTemplateFilters(templates, 2, 'alp', 'name', false)
		expect(result.map(item => item.id)).toEqual([1])
	})
})
