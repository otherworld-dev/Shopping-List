<template>
	<div ref="root" class="dashboard-list">
		<div v-if="loading" class="dashboard-list__loading icon-loading" />

		<div v-else-if="!list" class="dashboard-list__empty">
			<p>{{ error || noListsText }}</p>
			<a class="button" :href="appUrl">{{ openAppText }}</a>
		</div>

		<template v-else>
			<select class="dashboard-list__picker"
				:aria-label="pickerLabel"
				:value="list.id"
				@change="onPick">
				<option v-for="option in lists" :key="option.id" :value="option.id">
					{{ option.title }}
				</option>
			</select>

			<ul v-if="shown.length > 0" class="dashboard-list__items">
				<li v-for="item in shown" :key="item.id">
					<label class="dashboard-list__item" :class="{ 'dashboard-list__item--checked': item.checked }">
						<input type="checkbox"
							:checked="item.checked"
							:disabled="!canEdit"
							@change="onTick(item)">
						<span class="dashboard-list__name" :title="item.name">{{ item.name }}</span>
						<span v-if="amount(item)" class="dashboard-list__quantity">{{ amount(item) }}</span>
					</label>
				</li>
			</ul>
			<p v-else class="dashboard-list__empty">
				{{ nothingText }}
			</p>

			<p v-if="error" class="dashboard-list__error" role="alert">
				{{ error }}
			</p>

			<input v-if="canEdit"
				v-model="newItem"
				class="dashboard-list__add"
				type="text"
				enterkeyhint="send"
				:placeholder="addLabel"
				:aria-label="addLabel"
				@keydown.enter.prevent="onAdd">

			<a class="dashboard-list__open" :href="listUrl">{{ openListText }}</a>
		</template>
	</div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue'
import { getLanguage, t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { api } from '../composables/useApi'
import { browserStorage } from '../utils/browserStorage'
import { amount, loadDashboardList, pickList, saveDashboardList, widgetItems } from '../utils/dashboardList'
import { loadOpenSort } from '../utils/itemSort'
import { Permission } from '../types'
import type { Item, ShopArea, ShoppingList } from '../types'

const REFRESH_MS = 30000
/** How long an item ticked here stays in place, crossed out */
const KEEP_TICKED_MS = 5000

const noListsText = t('shopping_list', 'No shopping lists yet')
const nothingText = t('shopping_list', 'Nothing to buy')
const pickerLabel = t('shopping_list', 'Choose a list')
const addLabel = t('shopping_list', 'Add an item to list...')
const openAppText = t('shopping_list', 'Open Shopping List')
const openListText = t('shopping_list', 'Open list')

const root = ref<HTMLElement | null>(null)
const loading = ref(true)
const error = ref('')
const lists = shallowRef<ShoppingList[]>([])
const items = ref<Item[]>([])
const areas = shallowRef<ShopArea[]>([])
const listId = ref(loadDashboardList(browserStorage()))
const newItem = ref('')
const keep = ref(new Map<number, ReturnType<typeof setTimeout>>())

const appUrl = generateUrl('/apps/shopping_list/')
const list = computed(() => pickList(lists.value, listId.value))
const listUrl = computed(() => `${appUrl}?list=${list.value?.id}`)
const canEdit = computed(() => list.value?.permission === Permission.WRITE)
const shown = computed(() =>
	widgetItems(items.value, areas.value, loadOpenSort(browserStorage()), getLanguage(), new Set(keep.value.keys())),
)

// A refresh that overlaps a change made here may carry the list from before
// it, so it is dropped; the change fetches the list again once it is saved.
let changesUnderWay = 0
let loadNumber = 0

async function load() {
	if (changesUnderWay > 0) return
	const thisLoad = ++loadNumber
	const current = () => thisLoad === loadNumber
	try {
		const allLists: ShoppingList[] = (await api.lists.getAll()).data.ocs.data
		const target = pickList(allLists, listId.value)
		const [newItems, newAreas]: [Item[], ShopArea[]] = target === null
			? [[], []]
			: await Promise.all([
				api.items.getAll(target.id).then(response => response.data.ocs.data),
				api.areas.getForList(target.id).then(response => response.data.ocs.data),
			])
		if (!current()) return
		lists.value = allLists
		items.value = newItems
		areas.value = newAreas
		error.value = ''
	} catch (e) {
		if (!current()) return
		error.value = t('shopping_list', 'Failed to load shopping lists')
		console.error(e)
	}
	loading.value = false
}

async function change(send: () => Promise<unknown>, failed: () => void) {
	changesUnderWay++
	loadNumber++
	let message = ''
	try {
		await send()
	} catch (e) {
		message = t('shopping_list', 'Failed to update item')
		failed()
		console.error(e)
	}
	changesUnderWay--
	await load()
	if (message) error.value = message
}

function dropKept(id: number) {
	clearTimeout(keep.value.get(id))
	keep.value.delete(id)
}

function onTick(item: Item) {
	const checked = !item.checked
	item.checked = checked
	dropKept(item.id)
	if (checked) {
		keep.value.set(item.id, setTimeout(() => dropKept(item.id), KEEP_TICKED_MS))
	}
	change(() => api.items.check(item.listId, item.id, checked), () => {
		item.checked = !checked
		dropKept(item.id)
	})
}

function onAdd() {
	const text = newItem.value.trim()
	const target = list.value
	if (text === '' || target === null) return
	newItem.value = ''
	// The server reads the line, so amounts, areas and merging work as they do in the app
	change(() => api.items.create(target.id, { text }), () => {
		if (newItem.value === '') newItem.value = text
	})
}

function onPick(event: Event) {
	listId.value = Number((event.target as HTMLSelectElement).value)
	saveDashboardList(browserStorage(), listId.value)
	items.value = []
	loading.value = true
	loadNumber++
	load()
}

function refresh() {
	// The dashboard drops the element without a word when the widget is turned off
	if (!root.value?.isConnected) {
		stop()
		return
	}
	if (!document.hidden) load()
}

let timer: ReturnType<typeof setInterval> | undefined

function stop() {
	clearInterval(timer)
	document.removeEventListener('visibilitychange', refresh)
}

onMounted(() => {
	load()
	timer = setInterval(refresh, REFRESH_MS)
	document.addEventListener('visibilitychange', refresh)
	// With notify_push on the server, other people's changes show at once
	const oc = (window as unknown as { OC?: { config?: { notify_push?: unknown } } }).OC
	if (oc?.config?.notify_push) {
		import('@nextcloud/notify_push').then(({ listen }) => {
			listen('shopping_list_item_update', refresh)
			listen('shopping_list_list_update', refresh)
			listen('shopping_list_share_update', refresh)
		}).catch(() => { /* the timer still refreshes it */ })
	}
})

onBeforeUnmount(stop)
</script>

<style scoped>
/* The dashboard gives a widget 424px on a wide screen, and its element has no
   height of its own to fill. A longer list scrolls between the picker and the
   add box; on a phone a short one takes only the room it needs. */
.dashboard-list {
	display: flex;
	flex-direction: column;
	gap: 8px;
	min-height: 200px;
	max-height: 424px;
}

@media only screen and (min-width: 710px) {
	.dashboard-list {
		height: 424px;
	}
}

.dashboard-list__loading {
	flex: 1;
}

.dashboard-list .dashboard-list__picker,
.dashboard-list .dashboard-list__add {
	flex: none;
	width: 100%;
	margin: 0;
}

.dashboard-list__picker {
	font-weight: bold;
	text-overflow: ellipsis;
}

.dashboard-list__items {
	flex: 1;
	min-height: 0;
	overflow-y: auto;
}

.dashboard-list__item {
	display: flex;
	align-items: center;
	gap: 10px;
	min-height: 40px;
	padding-inline: 8px;
	border-radius: var(--border-radius-element, var(--border-radius-large));
	cursor: pointer;
}

.dashboard-list__item:hover {
	background-color: var(--color-background-hover);
}

.dashboard-list__item input[type="checkbox"] {
	flex: none;
	width: 18px;
	height: 18px;
	min-height: 0;
	margin: 0;
	accent-color: var(--color-primary-element);
	cursor: inherit;
}

.dashboard-list__item:has(input:disabled) {
	cursor: default;
}

.dashboard-list__name {
	flex: 1;
	min-width: 0;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.dashboard-list__quantity {
	flex: none;
	color: var(--color-text-maxcontrast);
}

.dashboard-list__item--checked .dashboard-list__name {
	color: var(--color-text-maxcontrast);
	text-decoration: line-through;
}

.dashboard-list__empty {
	flex: 1;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	gap: 12px;
	color: var(--color-text-maxcontrast);
	text-align: center;
}

.dashboard-list__error {
	color: var(--color-error-text);
}

.dashboard-list__open {
	flex: none;
	padding: 4px;
	color: var(--color-text-maxcontrast);
	text-align: center;
}

.dashboard-list__open:hover,
.dashboard-list__open:focus-visible {
	color: var(--color-main-text);
	text-decoration: underline;
}
</style>
