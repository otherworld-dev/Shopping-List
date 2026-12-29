/**
 * What the dashboard's "Shopping items" widget shows: which list, and
 * which of its items.
 */

import type { StorageLike } from './browserStorage'
import { groupOpenItems } from './itemSort'
import type { OpenSort } from './itemSort'
import type { Item, ShopArea, ShoppingList } from '../types'

/** Every Nextcloud app shares one localStorage, so the key starts with the app id. */
export const DASHBOARD_LIST_KEY = 'shopping_list.dashboardList'

/** The list last chosen in the widget, or null. Storage can be missing or blocked. */
export function loadDashboardList(storage: StorageLike | null): number | null {
	try {
		const raw = storage?.getItem(DASHBOARD_LIST_KEY) ?? ''
		return /^[1-9]\d*$/.test(raw) ? Number(raw) : null
	} catch {
		return null
	}
}

export function saveDashboardList(storage: StorageLike | null, listId: number): void {
	try {
		storage?.setItem(DASHBOARD_LIST_KEY, String(listId))
	} catch {
		// Nothing useful to do. The choice still holds for this page view.
	}
}

/**
 * The list to show: the one wanted while the user can still see it, or else
 * the first, which is the top one in the app's sidebar.
 */
export function pickList(lists: ShoppingList[], wanted: number | null): ShoppingList | null {
	return lists.find(list => list.id === wanted) ?? lists[0] ?? null
}

/**
 * The items to show, in the order the app shows them. Ticked items are left
 * out, except the ones in `keep`: those were ticked here a moment ago and
 * stay in place so a slip can be put right.
 */
export function widgetItems(items: Item[], areas: ShopArea[], sort: OpenSort, language: string, keep: ReadonlySet<number>): Item[] {
	const shown = items
		.filter(item => !item.checked || keep.has(item.id))
		// The server sends ticked items last, so put a kept one back in its place
		.sort((a, b) => a.sortOrder - b.sortOrder)
	return groupOpenItems(shown, areas, sort, language).flatMap(group => group.items)
}

/** An item's amount. A plain 1 says nothing in this little room, so it is left out. */
export function amount(item: Pick<Item, 'quantity' | 'unit'>): string {
	if (!item.quantity || (item.quantity === '1' && !item.unit)) return ''
	return item.unit ? `${item.quantity} ${item.unit}` : item.quantity
}
