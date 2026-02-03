import type { Template } from '../api/template'

export function applyTemplateFilters(
	source: Template[],
	selectedId: number | null,
	query: string,
	orderField: string,
	desc: boolean
): Template[] {
	let res = [...source]
	if (selectedId !== 0) {
		if (selectedId !== null) {
			res = res.filter(t => (t.parentId || 0) === selectedId)
		}
		if (query) {
			const q = query.toLowerCase()
			res = res.filter(t => t.name.toLowerCase().includes(q))
		}
	}
	const orderKey = orderField as keyof Template
	res.sort((a, b) => {
		let valA = a[orderKey]
		let valB = b[orderKey]
		if (orderField === 'updatedAt') {
			valA = new Date(String(valA)).getTime()
			valB = new Date(String(valB)).getTime()
		}
		const compareA = valA as number | string
		const compareB = valB as number | string
		if (compareA < compareB) return desc ? 1 : -1
		if (compareA > compareB) return desc ? -1 : 1
		return 0
	})
	return res
}
