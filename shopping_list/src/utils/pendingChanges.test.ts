import { describe, expect, it } from 'vitest'
import type { Item } from '../types'
import { applyPending, reinsert } from './pendingChanges'

function item(id: number, checked = false): Item {
	return {
		id,
		listId: 1,
		name: `item ${id}`,
		quantity: null,
		unit: null,
		shopAreaId: null,
		checked,
		checkedBy: checked ? 'adam' : null,
		checkedByName: checked ? 'Adam' : null,
		checkedByGuest: false,
		addedBy: null,
		addedByName: null,
		addedByGuest: false,
		addedVia: null,
		checkedVia: checked ? 'Home Assistant' : null,
		sortOrder: id,
		imageKey: null,
		tags: [],
		createdAt: '',
		updatedAt: '',
	}
}

describe('applyPending', () => {
	it('keeps items waiting to be deleted off a refetched list', () => {
		const items = [item(1), item(2, true), item(3, true)]
		const result = applyPending(1, items, [{ listId: 1, hide: new Set([2, 3]) }])
		expect(result.map(i => i.id)).toEqual([1])
	})

	it('leaves other lists alone', () => {
		const items = [item(1), item(2, true)]
		expect(applyPending(1, items, [{ listId: 2, hide: new Set([2]) }])).toBe(items)
	})

	it('shows items waiting to be put back as unticked, with nobody ticking them', () => {
		const result = applyPending(1, [item(1, true), item(2, true)], [{ listId: 1, uncheck: new Set([1]) }])
		expect(result[0]).toMatchObject({ id: 1, checked: false, checkedBy: null, checkedByName: null, checkedVia: null })
		expect(result[1]).toMatchObject({ id: 2, checked: true })
	})

	it('lays several waiting changes over the same list', () => {
		const result = applyPending(1, [item(1, true), item(2, true), item(3)], [
			{ listId: 1, hide: new Set([2]) },
			{ listId: 1, uncheck: new Set([1]) },
		])
		expect(result.map(i => [i.id, i.checked])).toEqual([[1, false], [3, false]])
	})
})

describe('reinsert', () => {
	it('puts deleted items back where they were', () => {
		const result = reinsert([item(1), item(4)], [
			{ index: 2, item: item(3) },
			{ index: 1, item: item(2) },
		])
		expect(result.map(i => i.id)).toEqual([1, 2, 3, 4])
	})

	it('does not double up an item the list already has again', () => {
		const result = reinsert([item(1), item(2)], [{ index: 1, item: item(2) }])
		expect(result.map(i => i.id)).toEqual([1, 2])
	})

	it('adds to the end when the list has got shorter', () => {
		const result = reinsert([], [{ index: 5, item: item(9) }])
		expect(result.map(i => i.id)).toEqual([9])
	})
})
