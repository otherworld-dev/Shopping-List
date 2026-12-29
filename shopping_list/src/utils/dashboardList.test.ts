import { describe, expect, it } from 'vitest'
import { amount, DASHBOARD_LIST_KEY, loadDashboardList, pickList, saveDashboardList, widgetItems } from './dashboardList'
import type { Item, ShopArea, ShoppingList } from '../types'

function fakeStorage(initial: Record<string, string> = {}) {
	const data = new Map(Object.entries(initial))
	return {
		getItem: (key: string) => data.get(key) ?? null,
		setItem: (key: string, value: string) => { data.set(key, value) },
		removeItem: (key: string) => { data.delete(key) },
	}
}

const blocked = {
	getItem: () => { throw new Error('blocked') },
	setItem: () => { throw new Error('blocked') },
	removeItem: () => { throw new Error('blocked') },
}

const list = (id: number) => ({ id, title: `List ${id}` }) as ShoppingList
const area = (id: number) => ({ id, name: `Area ${id}`, color: null }) as ShopArea
const item = (id: number, over: Partial<Item> = {}) =>
	({ id, name: `Item ${id}`, checked: false, shopAreaId: null, sortOrder: id, ...over }) as Item
const ids = (items: Item[]) => items.map(i => i.id)

describe('the remembered list', () => {
	it('comes back as saved', () => {
		const storage = fakeStorage()
		saveDashboardList(storage, 12)
		expect(loadDashboardList(storage)).toBe(12)
	})

	it.each(['', '0', '-3', '1.5', 'abc'])('ignores a stored %j', (raw) => {
		expect(loadDashboardList(fakeStorage({ [DASHBOARD_LIST_KEY]: raw }))).toBeNull()
	})

	it('copes with missing or blocked storage', () => {
		expect(loadDashboardList(null)).toBeNull()
		expect(loadDashboardList(blocked)).toBeNull()
		expect(() => saveDashboardList(blocked, 1)).not.toThrow()
	})
})

describe('pickList', () => {
	it('takes the one wanted', () => {
		expect(pickList([list(1), list(2)], 2)?.id).toBe(2)
	})

	it('falls back to the first when the one wanted has gone', () => {
		expect(pickList([list(1), list(2)], 9)?.id).toBe(1)
		expect(pickList([list(1)], null)?.id).toBe(1)
	})

	it('is null when there are no lists', () => {
		expect(pickList([], 1)).toBeNull()
	})
})

describe('widgetItems', () => {
	it('follows the area order, items with no area last', () => {
		const items = [item(1), item(2, { shopAreaId: 20 }), item(3, { shopAreaId: 10 })]
		expect(ids(widgetItems(items, [area(10), area(20)], 'area', 'en', new Set()))).toEqual([3, 2, 1])
	})

	it('leaves out ticked items, but keeps a just ticked one in its place', () => {
		const items = [item(1), item(3), item(2, { checked: true }), item(4, { checked: true })]
		expect(ids(widgetItems(items, [], 'area', 'en', new Set([2])))).toEqual([1, 2, 3])
	})

	it('follows the A to Z choice', () => {
		const items = [item(1, { name: 'Milk' }), item(2, { name: 'bread' })]
		expect(ids(widgetItems(items, [], 'alpha', 'en', new Set()))).toEqual([2, 1])
	})
})

describe('amount', () => {
	it.each([
		['12', null, '12'],
		['500', 'g', '500 g'],
		['1', 'kg', '1 kg'],
		['1', null, ''],
		[null, null, ''],
	])('of %j %j reads %j', (quantity, unit, expected) => {
		expect(amount({ quantity, unit })).toBe(expected)
	})
})
