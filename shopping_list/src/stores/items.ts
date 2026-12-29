import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '../composables/useApi'
import type { Item } from '../types'
import { useListsStore } from './lists'
import { useShopAreasStore } from './shopAreas'
import { showError, showSuccess, showUndo } from '@nextcloud/dialogs'
import { n, t } from '@nextcloud/l10n'
import { findCheckedMatch, findMatchingItem, mergeQuantities, pluralizeName } from '../utils/itemMerge'
import { enqueue } from '../offline/mutationQueue'
import { useNetworkStatus, isNetworkError } from '../offline/networkStatus'
import { markServerFetched } from '../offline/piniaPlugin'
import { shrinkImage } from '../utils/shrinkImage'
import { clearImageKeys, spreadImageKey } from '../utils/imageSpread'
import { NO_TICK, tickFrom, type Tick } from '../utils/tickFields'
import { applyPending, reinsert, type PendingChange } from '../utils/pendingChanges'

// Ids of items whose photo is being uploaded. Deliberately outside the store's
// state: the offline plugin snapshots state to IndexedDB as JSON, and a stale
// "uploading" flag must never come back after a reload.
const imageUploads = ref<Record<number, true>>({})

// Deletes and "Restore all" wait for their Undo toast to go before they reach
// the server, so Undo only has to put things back on screen. Outside the
// store's state for the same reason as imageUploads: nothing here may come
// back from IndexedDB after a reload.
const pendingChanges: PendingChange[] = []
const pendingFinishes = new Map<() => Promise<void>, number>()

// Leaving the page before a toast has gone sends what is waiting at once.
if (typeof window !== 'undefined') {
	window.addEventListener('pagehide', () => {
		for (const finish of [...pendingFinishes.keys()]) finish()
	})
}

/**
 * Send what is waiting on a list before a newer change to it, so a late
 * "Restore all" never unticks an item ticked after it.
 */
async function flushPending(listId: number) {
	const finishes = [...pendingFinishes].filter(([, id]) => id === listId).map(([finish]) => finish)
	await Promise.all(finishes.map(finish => finish()))
}

/**
 * Show a change with an Undo toast. When the toast goes without Undo, `send`
 * runs; it returns false when the server refused, and the change is undone.
 */
function holdForUndo(change: PendingChange, text: string, send: () => Promise<boolean>, undo: () => void) {
	pendingChanges.push(change)
	let undone = false
	let finished = false
	const drop = () => {
		const index = pendingChanges.indexOf(change)
		if (index !== -1) pendingChanges.splice(index, 1)
	}
	let toast: ReturnType<typeof showUndo> | null = null
	const finish = async () => {
		if (finished) return
		finished = true
		pendingFinishes.delete(finish)
		// Sent early: an Undo left on screen would do nothing
		toast?.hideToast()
		if (undone) {
			drop()
			undo()
			return
		}
		// Keep laying the change over refetches until the server has it
		const sent = await send()
		drop()
		if (!sent) undo()
	}
	pendingFinishes.set(finish, change.listId)
	toast = showUndo(text, () => { undone = true; finish() }, { onRemove: () => { finish() } })
}

export const useItemsStore = defineStore('items', () => {
	const itemsByList = ref<Record<number, Item[]>>({})
	const loading = ref(false)

	const listsStore = useListsStore()
	const { isOnline } = useNetworkStatus()

	const currentItems = computed(() => {
		if (!listsStore.currentListId) return []
		return itemsByList.value[listsStore.currentListId] ?? []
	})

	const uncheckedItems = computed(() =>
		currentItems.value.filter(i => !i.checked),
	)

	const checkedItems = computed(() =>
		currentItems.value.filter(i => i.checked),
	)

	const itemsByArea = computed(() => {
		const grouped: Record<number | 'none', Item[]> = { none: [] }
		for (const item of uncheckedItems.value) {
			const key = item.shopAreaId ?? 'none'
			if (!grouped[key]) grouped[key] = []
			grouped[key].push(item)
		}
		return grouped
	})

	async function fetchByList(listId: number) {
		const isInitialLoad = !(listId in itemsByList.value)
		if (isInitialLoad) {
			loading.value = true
		}
		try {
			const response = await api.items.getAll(listId)
			itemsByList.value[listId] = applyPending(listId, response.data.ocs.data, pendingChanges)
			markServerFetched('items')
		} catch (e) {
			// Only show error if we have no cached data
			if (isInitialLoad) {
				showError(t('shopping_list', 'Failed to load items'))
			}
			console.error(e)
		} finally {
			if (isInitialLoad) {
				loading.value = false
			}
		}
	}

	async function create(listId: number, data: Record<string, unknown>) {
		try {
			const existingItems = itemsByList.value[listId] ?? []
			// A line pasted as already checked off ("[x] Milk") records something
			// bought, not more of something outstanding, so it never merges its
			// quantity into an open item. It becomes its own checked-off entry.
			const match = data.checked ? undefined : findMatchingItem(existingItems, data.name as string)

			if (match) {
				// A bare name counts as one more. The merged total is not sent as a
				// typed amount, so it never becomes the name's remembered amount.
				const merged = mergeQuantities(match.quantity, (data.quantity as string | null) ?? '1')
				const updateData: Record<string, unknown> = { quantity: merged }

				const oldQty = parseFloat(match.quantity ?? '')
				const newQty = parseFloat(merged)
				if (oldQty <= 1 && newQty > 1) {
					updateData.name = pluralizeName(match.name)
				}

				// Optimistic update
				const items = itemsByList.value[listId] ?? []
				const idx = items.findIndex(i => i.id === match.id)
				if (idx !== -1) {
					items[idx] = { ...items[idx], ...updateData }
				}

				if (!isOnline.value) {
					await enqueue({ type: 'item.update', listId, itemId: match.id, payload: updateData })
					showSuccess(t('shopping_list', '"{name}" updated — quantity merged', { name: (updateData.name ?? match.name) as string }))
					return
				}

				try {
					await api.items.update(listId, match.id, updateData)
					await fetchByList(listId)
				} catch (e) {
					if (isNetworkError(e)) {
						await enqueue({ type: 'item.update', listId, itemId: match.id, payload: updateData })
					} else {
						// Revert optimistic update
						if (idx !== -1) items[idx] = match
						throw e
					}
				}
				showSuccess(t('shopping_list', '"{name}" updated — quantity merged', { name: (updateData.name ?? match.name) as string }))
				return
			}

			// Ticked off already: bring that one back rather than add another
			// beside it. A typed amount replaces its old one; a bare name keeps it.
			const ticked = data.checked ? undefined : findCheckedMatch(existingItems, data.name as string)
			if (ticked) {
				if (data.quantity) {
					await update(listId, ticked.id, { quantity: data.quantity, quantityExplicit: true })
				}
				await toggleCheck(listId, ticked.id)
				showSuccess(t('shopping_list', '"{name}" moved back to the list', { name: ticked.name }))
				return
			}

			// New item — create with temp ID for optimistic insert
			const tempId = -(Date.now())
			const tempItem: Item = {
				id: tempId,
				listId,
				name: data.name as string,
				// Without a typed amount the server picks the remembered one, so show
				// none until it answers rather than a "1" that then changes.
				quantity: (data.quantity as string | null) ?? null,
				unit: (data.unit as string) ?? null,
				shopAreaId: (data.shopAreaId as number) ?? null,
				checked: Boolean(data.checked),
				checkedBy: null,
				checkedByName: null,
				checkedByGuest: false,
				addedBy: null,
				addedByName: null,
				addedByGuest: false,
				addedVia: null,
				checkedVia: null,
				sortOrder: existingItems.length,
				imageKey: null,
				tags: [],
				createdAt: new Date().toISOString(),
				updatedAt: new Date().toISOString(),
			}

			if (!itemsByList.value[listId]) itemsByList.value[listId] = []
			itemsByList.value[listId].push(tempItem)

			if (!isOnline.value) {
				await enqueue({ type: 'item.create', listId, payload: data, tempId: String(tempId) })
				return
			}

			try {
				await api.items.create(listId, data)
				await fetchByList(listId)

				if (data.areaExplicit) {
					const shopAreasStore = useShopAreasStore()
					await shopAreasStore.fetchByList(listId)
				}
			} catch (e) {
				if (isNetworkError(e)) {
					await enqueue({ type: 'item.create', listId, payload: data, tempId: String(tempId) })
				} else {
					// Revert — remove temp item
					const items = itemsByList.value[listId]
					const tidx = items.findIndex(i => i.id === tempId)
					if (tidx !== -1) items.splice(tidx, 1)
					throw e
				}
			}
		} catch (e) {
			showError(t('shopping_list', 'Failed to add item'))
			console.error(e)
		}
	}

	async function update(listId: number, id: number, data: Record<string, unknown>) {
		const items = itemsByList.value[listId] ?? []
		const index = items.findIndex(i => i.id === id)
		const previous = index !== -1 ? { ...items[index] } : null

		// Optimistic update
		if (index !== -1) {
			items[index] = { ...items[index], ...data } as Item
		}

		if (!isOnline.value) {
			await enqueue({ type: 'item.update', listId, itemId: id, payload: data })
			return items[index]
		}

		try {
			const response = await api.items.update(listId, id, data)
			const updated: Item = response.data.ocs.data
			if (index !== -1) {
				items[index] = updated
			}

			if (data.areaExplicit) {
				const shopAreasStore = useShopAreasStore()
				await shopAreasStore.fetchByList(listId)
			}

			return updated
		} catch (e) {
			if (isNetworkError(e)) {
				await enqueue({ type: 'item.update', listId, itemId: id, payload: data })
				return items[index]
			}
			// Revert on non-network error
			if (previous && index !== -1) {
				items[index] = previous as Item
			}
			showError(t('shopping_list', 'Failed to update item'))
			console.error(e)
		}
	}

	async function toggleCheck(listId: number, id: number) {
		const items = itemsByList.value[listId] ?? []
		const item = items.find(i => i.id === id)
		if (!item) return

		// Optimistic update. The server stamps updatedAt on a check too; doing
		// it here as well lets "Recently bought" put the item on top at once.
		const previousState = item.checked
		const previousUpdatedAt = item.updatedAt
		const previousCheckedBy = item.checkedBy
		const previousCheckedByName = item.checkedByName
		const previousCheckedVia = item.checkedVia
		item.checked = !item.checked
		item.updatedAt = new Date().toISOString()
		if (!item.checked) {
			Object.assign(item, NO_TICK)
		}

		await flushPending(listId)

		if (!isOnline.value) {
			await enqueue({ type: 'item.check', listId, itemId: id, payload: { checked: item.checked } })
			return
		}

		try {
			const response = await api.items.check(listId, id, item.checked)
			// Who ticked it comes from the server, with the name as it is now
			Object.assign(item, tickFrom(response.data.ocs.data as Item))
		} catch (e) {
			if (isNetworkError(e)) {
				await enqueue({ type: 'item.check', listId, itemId: id, payload: { checked: item.checked } })
			} else {
				item.checked = previousState
				item.updatedAt = previousUpdatedAt
				item.checkedBy = previousCheckedBy
				item.checkedByName = previousCheckedByName
				item.checkedVia = previousCheckedVia
				showError(t('shopping_list', 'Failed to update item'))
				console.error(e)
			}
		}
	}

	async function remove(listId: number, id: number) {
		const items = itemsByList.value[listId] ?? []
		const index = items.findIndex(i => i.id === id)
		if (index === -1) return

		// Optimistic delete; the server hears of it once the Undo toast goes
		const removed = items.splice(index, 1)[0]

		holdForUndo(
			{ listId, hide: new Set([id]) },
			t('shopping_list', '"{name}" deleted', { name: removed.name }),
			() => sendDelete(listId, id),
			() => putBack(listId, [{ index, item: removed }]),
		)
	}

	async function sendDelete(listId: number, id: number): Promise<boolean> {
		// Don't queue deletes for temp items that haven't been synced yet
		if (!isOnline.value) {
			if (id > 0) {
				await enqueue({ type: 'item.delete', listId, itemId: id, payload: {} })
			}
			return true
		}

		try {
			await api.items.delete(listId, id)
		} catch (e) {
			if (!isNetworkError(e)) {
				showError(t('shopping_list', 'Failed to delete item'))
				console.error(e)
				return false
			}
			if (id > 0) {
				await enqueue({ type: 'item.delete', listId, itemId: id, payload: {} })
			}
		}
		return true
	}

	/** Undo a delete. A refetch may have replaced the array in the meantime. */
	function putBack(listId: number, removed: Array<{ index: number, item: Item }>) {
		itemsByList.value[listId] = reinsert(itemsByList.value[listId] ?? [], removed)
	}

	async function move(listId: number, id: number, targetListId: number) {
		const items = itemsByList.value[listId] ?? []
		const index = items.findIndex(i => i.id === id)
		if (index === -1) return

		// Optimistic: remove from the source list
		const removed = items.splice(index, 1)[0]

		// Re-resolve the live array on revert (a poll/push refetch may have
		// replaced it mid-await) and avoid double-inserting if already restored.
		const revert = () => {
			const live = itemsByList.value[listId]
			if (live && !live.some(i => i.id === id)) {
				live.splice(Math.min(index, live.length), 0, removed)
			}
		}

		// Moving requires connectivity (no offline queue for cross-list moves)
		if (!isOnline.value) {
			revert()
			showError(t('shopping_list', 'You\'re offline — moving items requires a connection'))
			return
		}

		try {
			await api.items.move(listId, id, targetListId)
			// Refresh the target list if it's already loaded so the item appears there
			if (targetListId in itemsByList.value) {
				await fetchByList(targetListId)
			}
			const targetTitle = listsStore.lists.find(l => l.id === targetListId)?.title ?? ''
			showSuccess(t('shopping_list', 'Moved "{name}" to {list}', { name: removed.name, list: targetTitle }))
		} catch (e) {
			revert()
			showError(t('shopping_list', 'Failed to move item'))
			console.error(e)
		}
	}

	async function copy(listId: number, id: number, targetListId: number) {
		const item = (itemsByList.value[listId] ?? []).find(i => i.id === id)
		if (!item) return

		// The server decides whether the copy merges into an item already there,
		// so there is nothing to show until it answers
		if (!isOnline.value) {
			showError(t('shopping_list', 'You\'re offline — copying items requires a connection'))
			return
		}

		try {
			await api.items.copy(listId, id, targetListId)
			if (targetListId in itemsByList.value) {
				await fetchByList(targetListId)
			}
			const targetTitle = listsStore.lists.find(l => l.id === targetListId)?.title ?? ''
			showSuccess(t('shopping_list', 'Copied "{name}" to {list}', { name: item.name, list: targetTitle }))
		} catch (e) {
			showError(t('shopping_list', 'Failed to copy item'))
			console.error(e)
		}
	}

	async function reorder(listId: number, sortedIds: number[]) {
		// Optimistic: update local sort orders
		const items = itemsByList.value[listId] ?? []
		sortedIds.forEach((id, i) => {
			const item = items.find(it => it.id === id)
			if (item) item.sortOrder = i
		})

		if (!isOnline.value) {
			await enqueue({ type: 'item.reorder', listId, payload: { sortedIds } })
			return
		}

		try {
			await api.items.reorder(listId, sortedIds)
		} catch (e) {
			if (isNetworkError(e)) {
				await enqueue({ type: 'item.reorder', listId, payload: { sortedIds } })
			} else {
				showError(t('shopping_list', 'Failed to reorder items'))
				console.error(e)
			}
		}
	}

	async function clearChecked(listId: number) {
		await flushPending(listId)
		const items = itemsByList.value[listId] ?? []
		const removed = items
			.map((item, index) => ({ index, item }))
			.filter(r => r.item.checked)
		if (removed.length === 0) return

		// Optimistic; the server hears of it once the Undo toast goes
		itemsByList.value[listId] = items.filter(i => !i.checked)

		holdForUndo(
			{ listId, hide: new Set(removed.map(r => r.item.id)) },
			n('shopping_list', '%n checked-off item deleted', '%n checked-off items deleted', removed.length),
			() => sendClearChecked(listId),
			() => putBack(listId, removed),
		)
	}

	async function sendClearChecked(listId: number): Promise<boolean> {
		if (!isOnline.value) {
			await enqueue({ type: 'item.clearChecked', listId, payload: {} })
			return true
		}

		try {
			await api.items.clearChecked(listId)
		} catch (e) {
			if (!isNetworkError(e)) {
				showError(t('shopping_list', 'Failed to clear checked items'))
				console.error(e)
				return false
			}
			await enqueue({ type: 'item.clearChecked', listId, payload: {} })
		}
		return true
	}

	async function uncheckAll(listId: number) {
		await flushPending(listId)
		const items = itemsByList.value[listId] ?? []
		const ticked = new Map<number, Tick & { updatedAt: string }>()
		for (const item of items) {
			if (item.checked) ticked.set(item.id, { ...tickFrom(item), updatedAt: item.updatedAt })
		}
		if (ticked.size === 0) return

		// Optimistic; the server hears of it once the Undo toast goes
		for (const item of items) {
			if (item.checked) {
				item.checked = false
				Object.assign(item, NO_TICK)
			}
		}

		holdForUndo(
			{ listId, uncheck: new Set(ticked.keys()) },
			n('shopping_list', '%n item put back on the list', '%n items put back on the list', ticked.size),
			() => sendUncheckAll(listId),
			() => {
				// Tick them again as they were, who ticked them included
				for (const item of itemsByList.value[listId] ?? []) {
					const before = ticked.get(item.id)
					if (before && !item.checked) Object.assign(item, { checked: true, ...before })
				}
			},
		)
	}

	async function sendUncheckAll(listId: number): Promise<boolean> {
		if (!isOnline.value) {
			await enqueue({ type: 'item.uncheckAll', listId, payload: {} })
			return true
		}

		try {
			await api.items.uncheckAll(listId)
		} catch (e) {
			if (!isNetworkError(e)) {
				showError(t('shopping_list', 'Failed to uncheck items'))
				console.error(e)
				return false
			}
			await enqueue({ type: 'item.uncheckAll', listId, payload: {} })
		}
		return true
	}

	/** Replace a temp ID with the real server ID after sync */
	function replaceTempId(listId: number, tempId: number, realItem: Item) {
		const items = itemsByList.value[listId]
		if (!items) return
		const idx = items.findIndex(i => i.id === tempId)
		if (idx !== -1) {
			items[idx] = realItem
		}
	}

	function isImageUploading(id: number): boolean {
		return id in imageUploads.value
	}

	/** Swap in the server's copy of an item by id. A push refetch may have replaced the array mid-await. */
	function replaceItem(listId: number, updated: Item) {
		const live = itemsByList.value[listId]
		const index = live?.findIndex(i => i.id === updated.id) ?? -1
		if (live && index !== -1) {
			live[index] = updated
		}
	}

	async function attachImage(listId: number, id: number, file: File) {
		// Photos need a connection: the offline queue is JSON and cannot hold one.
		if (!isOnline.value) {
			showError(t('shopping_list', 'You\'re offline — adding images requires a connection'))
			return
		}
		// A temp item is not on the server yet, and one upload at a time per item.
		if (id < 0 || isImageUploading(id)) return

		imageUploads.value = { ...imageUploads.value, [id]: true }
		try {
			const blob = await shrinkImage(file)
			const filename = blob === file ? file.name : 'image.jpg'
			const response = await api.items.uploadImage(listId, id, blob, filename)
			const updated = response.data.ocs.data
			replaceItem(listId, updated)
			// The server gave the photo to every item with this name.
			if (updated.imageKey) {
				spreadImageKey(itemsByList.value[listId] ?? [], updated.name, updated.imageKey)
			}
		} catch (e) {
			const status = (e as { response?: { status?: number } }).response?.status
			if (status === 413) {
				showError(t('shopping_list', 'Image is too large'))
			} else if (status === 415) {
				showError(t('shopping_list', 'This file is not a supported image'))
			} else if (status === 404) {
				await fetchByList(listId)
			} else {
				showError(t('shopping_list', 'Failed to upload image'))
			}
			console.error(e)
		} finally {
			const rest = { ...imageUploads.value }
			delete rest[id]
			imageUploads.value = rest
		}
	}

	async function removeImage(listId: number, id: number) {
		const item = (itemsByList.value[listId] ?? []).find(i => i.id === id)
		if (!item?.imageKey) return
		if (!isOnline.value) {
			showError(t('shopping_list', 'You\'re offline — removing images requires a connection'))
			return
		}

		// Optimistic: the server takes the photo off every item with this name.
		const before = new Map((itemsByList.value[listId] ?? []).map(i => [i.id, i.imageKey]))
		clearImageKeys(itemsByList.value[listId] ?? [], item.imageKey, item.name)
		try {
			const response = await api.items.deleteImage(listId, id)
			replaceItem(listId, response.data.ocs.data)
		} catch (e) {
			for (const live of itemsByList.value[listId] ?? []) {
				if (before.has(live.id) && live.imageKey === null) {
					live.imageKey = before.get(live.id) ?? null
				}
			}
			showError(t('shopping_list', 'Failed to remove image'))
			console.error(e)
		}
	}

	return {
		itemsByList,
		loading,
		currentItems,
		uncheckedItems,
		checkedItems,
		itemsByArea,
		fetchByList,
		create,
		update,
		toggleCheck,
		remove,
		move,
		copy,
		reorder,
		clearChecked,
		uncheckAll,
		replaceTempId,
		attachImage,
		removeImage,
		isImageUploading,
	}
})
