import { describe, expect, it } from 'vitest'
import { detectArea } from './detectArea'
import enJson from '../../resources/keywords/en.json'
import type { ShopArea } from '../types'

// The English pack as a new list gets it, see ShopAreaService::readKeywordFile()
const areas: ShopArea[] = Object.entries(enJson).map(([name, joined], id) => ({
	id,
	listId: 1,
	name,
	sortOrder: id,
	color: null,
	keywords: joined.split(/[,\n]/).map(k => k.trim()).filter(k => k !== ''),
	nameKey: name,
}))
// The vegetable and the spice, the first area wins
const inTwoAreas = ['pepper']
const areaName = (item: string) => areas.find(a => a.id === detectArea(item, areas))?.name

describe('English keyword pack', () => {
	it('lists each keyword once, in lowercase', () => {
		const all = areas.flatMap(a => a.keywords)
		expect(all.filter((k, i) => all.indexOf(k) !== i)).toEqual(inTwoAreas)
		expect(all.filter(k => k !== k.toLowerCase())).toEqual([])
	})

	it('puts every keyword in the area it is listed under', () => {
		const strays = areas.flatMap(a => a.keywords.filter(k => areaName(k) !== a.name && !inTwoAreas.includes(k)))
		expect(strays).toEqual([])
	})

	it.each([
		['Apple juice', 'Beverages'],
		['Champagne', 'Beverages'],
		['Hand cream', 'Personal Care'],
		['Garlic bread', 'Bakery'],
		['Potato chips', 'Snacks'],
		['Toilet rolls', 'Household'],
		['Toilet roll', 'Household'],
		['Braising steak', 'Meat & Seafood'],
		['Sweet potatoes', 'Produce'],
		['On the menu', 'Frozen'],
		['Mac & Cheese', 'Frozen'],
		['Butter chicken', 'Frozen'],
		['Fish & chips', 'Frozen'],
		['Oat milk', 'Dairy'],
		['Chocolate milk', 'Dairy'],
		['Milk chocolate', 'Snacks'],
		['Passionfruit', 'Produce'],
		['Fruit cake', 'Bakery'],
		['Fruit juice', 'Beverages'],
		['Hot dog', 'Meat & Seafood'],
		['Hot dog rolls', 'Bakery'],
		['Dog biscuits', 'Pets'],
		['Dog bowl', 'Pets'],
	])('puts %s in %s', (item, area) => {
		expect(areaName(item)).toBe(area)
	})
})
