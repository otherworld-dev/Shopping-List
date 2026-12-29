import type { Item } from '../types'
import { NO_TICK } from './tickFields'

/**
 * A change shown at once but not yet sent, while its Undo toast is up.
 * `hide` holds items being deleted, `uncheck` items being put back on the list.
 */
export interface PendingChange {
	listId: number
	hide?: ReadonlySet<number>
	uncheck?: ReadonlySet<number>
}

/**
 * The server's items with the changes still waiting on Undo laid over them,
 * so a refetch in the meantime does not bring deleted items back.
 */
export function applyPending(listId: number, items: Item[], pending: readonly PendingChange[]): Item[] {
	let result = items
	for (const change of pending) {
		if (change.listId !== listId) continue
		if (change.hide) {
			const hide = change.hide
			result = result.filter(i => !hide.has(i.id))
		}
		if (change.uncheck) {
			const uncheck = change.uncheck
			result = result.map(i => (uncheck.has(i.id) && i.checked ? { ...i, checked: false, ...NO_TICK } : i))
		}
	}
	return result
}

/**
 * Undo a delete: put the removed items back where they were, skipping any the
 * list already holds again.
 */
export function reinsert(items: Item[], removed: ReadonlyArray<{ index: number, item: Item }>): Item[] {
	const result = [...items]
	const sorted = [...removed].sort((a, b) => a.index - b.index)
	for (const { index, item } of sorted) {
		if (result.some(i => i.id === item.id)) continue
		result.splice(Math.min(index, result.length), 0, item)
	}
	return result
}
