import { reactive } from 'vue'

type ToastType = 'loading' | 'success' | 'error' | 'info'
type Toast = {
	id: number
	type: ToastType
	title: string
	message?: string
	duration: number | 0 // ms; 0 = persistent
	_timer?: number
}

const toasts = reactive<Toast[]>([])
let nextId = 1

export function useToasts() {
	function push(t: Partial<Toast> & { title: string; type?: ToastType }) {
		const toast: Toast = {
			id: nextId++,
			type: t.type ?? 'info',
			title: t.title,
			message: t.message,
			duration: t.duration ?? (t.type === 'loading' ? 0 : 4000),
		}
		toasts.push(toast)
		if (toast.duration > 0) {
			toast._timer = window.setTimeout(() => dismiss(toast.id), toast.duration)
		}
		return toast.id
	}

	function update(id: number, patch: Partial<Omit<Toast, 'id'>>) {
		const t = toasts.find(x => x.id === id)
		if (!t) return
		// clear previous timer if any
		if (t._timer) { clearTimeout(t._timer); t._timer = undefined }
		Object.assign(t, patch)
		// (re)arm timer unless persistent
		const dur = patch.duration ?? (t.type === 'loading' ? 0 : 4000)
		t.duration = dur
		if (dur > 0) t._timer = window.setTimeout(() => dismiss(t.id), dur)
	}

	function dismiss(id: number) {
		const idx = toasts.findIndex(x => x.id === id)
		if (idx !== -1) {
			const t = toasts[idx]
			if (t._timer) clearTimeout(t._timer)
			toasts.splice(idx, 1)
		}
	}

	return { toasts, push, update, dismiss }
}
