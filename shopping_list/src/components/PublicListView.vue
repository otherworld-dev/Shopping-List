<template>
	<div class="public-list">
		<h2>{{ title }}</h2>

		<input v-if="canEdit"
			ref="guestNameRef"
			v-model="guestName"
			type="text"
			maxlength="40"
			autocomplete="nickname"
			:required="nameRequired"
			:aria-invalid="nameMissing"
			:aria-describedby="nameMissing ? 'public-list-name-needed' : undefined"
			:placeholder="yourNameText"
			:aria-label="yourNameText"
			class="public-list__guest-name"
			:class="{ 'public-list__guest-name--missing': nameMissing }"
			@change="writeGuestName(guestName)">
		<p v-if="nameMissing"
			id="public-list-name-needed"
			role="alert"
			class="public-list__name-needed">
			{{ nameNeededText }}
		</p>

		<div class="public-list__card">
			<div v-if="canEdit" class="public-list__editor">
				<span class="public-list__editor-plus">+</span>
				<input ref="editorRef"
					v-model="newItemName"
					type="text"
					enterkeyhint="send"
					:placeholder="addItemText"
					class="public-list__editor-input"
					@keydown.enter.prevent="onAddItem">
			</div>

			<div v-if="loading" class="public-list__loading">
				<NcLoadingIcon />
			</div>

			<template v-else>
				<div v-if="uncheckedItems.length === 0 && checkedItems.length === 0"
					class="public-list__empty">
					{{ emptyText }}
				</div>

				<div v-for="group in areaGroups" :key="group.areaId ?? 'none'" class="public-list__area-group">
					<button v-if="hasHeader(group)"
						type="button"
						class="public-list__area-header"
						:style="group.areaColor ? { borderInlineStartColor: group.areaColor } : {}"
						:aria-expanded="!isGroupCollapsed(group)"
						:aria-controls="groupElementId(group)"
						@click="toggleArea(group.areaId)">
						<NcIconSvgWrapper :path="mdiChevronDown"
							:size="18"
							class="public-list__area-chevron"
							:class="{ 'public-list__area-chevron--collapsed': isGroupCollapsed(group) }" />
						<span class="public-list__area-name" :class="{ 'public-list__area-name--muted': !group.areaName }">
							{{ group.areaName || uncategorizedText }}
						</span>
						<span class="public-list__area-count">{{ group.items.length }}</span>
					</button>

					<div v-show="!isGroupCollapsed(group)"
						:id="groupElementId(group)"
						class="public-list__items">
						<div v-for="item in group.items"
							:key="item.id"
							class="public-list__item"
							:class="{ 'public-list__item--checked': item.checked, 'public-list__item--with-by': byline(item) }">
							<label class="public-list__check">
								<input type="checkbox"
									:checked="item.checked"
									:disabled="!canEdit"
									@change="onToggleCheck(item)">
							</label>
							<button v-if="thumbUrl(item)"
								type="button"
								class="public-list__thumb"
								:aria-label="viewImageLabel"
								@click="viewerItem = item">
								<img :src="thumbUrl(item)!"
									alt=""
									draggable="false"
									loading="lazy"
									decoding="async"
									@error="brokenThumbs.add(item.id)">
							</button>
							<span v-if="item.quantity" class="public-list__quantity">
								{{ item.quantity }}{{ item.unit ? ' ' + item.unit : '' }}
							</span>
							<span class="public-list__name" :class="{ 'public-list__name--checked': item.checked }">
								{{ item.name }}
							</span>
							<span v-if="byline(item)" class="public-list__by" :title="bylineTitle(item)">
								<span class="public-list__by-name">{{ byline(item)!.name }}</span>
								<span v-if="byline(item)!.guest" class="public-list__by-guest">{{ guestText }}</span>
								<span v-else-if="byline(item)!.app" class="public-list__by-guest public-list__by-app">{{ appText }}</span>
							</span>
							<span v-if="getAreaName(item.shopAreaId)" class="public-list__area">
								<span v-if="getAreaColor(item.shopAreaId)"
									class="public-list__area-dot"
									:style="{ backgroundColor: getAreaColor(item.shopAreaId)! }" />
								{{ getAreaName(item.shopAreaId) }}
							</span>
						</div>
					</div>
				</div>
			</template>
		</div>

		<div v-if="!loading && checkedItems.length > 0" class="public-list__bought">
			<h3 @click="showChecked = !showChecked">
				{{ boughtText }} ({{ checkedItems.length }})
				<span class="public-list__toggle">{{ showChecked ? '▾' : '▸' }}</span>
			</h3>
			<div v-if="showChecked" class="public-list__bought-card">
				<div v-for="item in checkedItems"
					:key="item.id"
					class="public-list__item public-list__item--checked"
					:class="{ 'public-list__item--with-by': byline(item) }">
					<label class="public-list__check">
						<input type="checkbox"
							:checked="true"
							:disabled="!canEdit"
							@change="onToggleCheck(item)">
					</label>
					<button v-if="thumbUrl(item)"
						type="button"
						class="public-list__thumb"
						:aria-label="viewImageLabel"
						@click="viewerItem = item">
						<img :src="thumbUrl(item)!"
							alt=""
							draggable="false"
							loading="lazy"
							decoding="async"
							@error="brokenThumbs.add(item.id)">
					</button>
					<span v-if="item.quantity" class="public-list__quantity">
						{{ item.quantity }}{{ item.unit ? ' ' + item.unit : '' }}
					</span>
					<span class="public-list__name public-list__name--checked">{{ item.name }}</span>
					<span v-if="byline(item)" class="public-list__by" :title="bylineTitle(item)">
						<span class="public-list__by-name">{{ byline(item)!.name }}</span>
						<span v-if="byline(item)!.guest" class="public-list__by-guest">{{ guestText }}</span>
						<span v-else-if="byline(item)!.app" class="public-list__by-guest public-list__by-app">{{ appText }}</span>
					</span>
					<span v-if="getAreaName(item.shopAreaId)" class="public-list__area">
						<span v-if="getAreaColor(item.shopAreaId)"
							class="public-list__area-dot"
							:style="{ backgroundColor: getAreaColor(item.shopAreaId)! }" />
						{{ getAreaName(item.shopAreaId) }}
					</span>
				</div>
			</div>
		</div>

		<ImageViewer v-if="viewerItem && viewerUrl"
			:src="viewerUrl"
			:name="viewerItem.name"
			@close="viewerItem = null" />
	</div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { NcIconSvgWrapper, NcLoadingIcon } from '@nextcloud/vue'
import { mdiChevronDown } from '@mdi/js'
import { getLanguage, t } from '@nextcloud/l10n'
import { publicApi } from '../composables/useApi'
import type { Item, ShopArea } from '../types'
import { Permission } from '../types'
import { useCollapsedAreas } from '../composables/useCollapsedAreas'
import ImageViewer from './ImageViewer.vue'
import { publicItemImageUrl } from '../utils/imageUrls'
import { attribution } from '../utils/attribution'
import type { Byline } from '../utils/attribution'
import { readGuestName, writeGuestName } from '../utils/guestName'
import { createIngredientParser } from '../utils/parseIngredient'
import { getParsingPack } from '../utils/localePacks'
import { NO_TICK, tickFrom } from '../utils/tickFields'
import { sortBought } from '../utils/itemSort'

const props = defineProps<{
	token: string
	title: string
	permission: number
	requireGuestName?: boolean
}>()

const items = ref<Item[]>([])
const areas = ref<ShopArea[]>([])
const loading = ref(true)
const showChecked = ref(true)

const emptyText = t('shopping_list', 'No items yet')
const uncategorizedText = t('shopping_list', 'Uncategorized')
const boughtText = t('shopping_list', 'Checked off')
const addItemText = t('shopping_list', 'Add an item to list...')
const viewImageLabel = t('shopping_list', 'View image')

const editorRef = ref<HTMLInputElement | null>(null)
const newItemName = ref('')

const canEdit = computed(() => props.permission >= Permission.WRITE)

// Photos show whenever an item has one. There is no switch here: nobody is
// signed in to remember one for, and a link cannot add or remove photos.
const brokenThumbs = ref(new Set<number>())
const viewerItem = ref<Item | null>(null)
const viewerUrl = computed(() => (viewerItem.value ? publicItemImageUrl(props.token, viewerItem.value, 'full') : null))

function thumbUrl(item: Item): string | null {
	if (brokenThumbs.value.has(item.id)) return null
	return publicItemImageUrl(props.token, item, 'thumbnail')
}

const uncheckedItems = computed(() => items.value.filter(i => !i.checked))
// Checked-off items follow the list's area order, the app's default for this
// section, so a link shows them the way the owner sees them.
const checkedItems = computed(() => sortBought(items.value.filter(i => i.checked), 'area', areas.value, getLanguage()))

interface AreaGroup {
	areaId: number | null
	areaName: string | null
	areaColor: string | null
	items: Item[]
}

const areaGroups = computed((): AreaGroup[] => {
	const unchecked = uncheckedItems.value
	if (unchecked.length === 0) return []

	const grouped = new Map<number | null, Item[]>()
	for (const item of unchecked) {
		const key = item.shopAreaId
		if (!grouped.has(key)) grouped.set(key, [])
		grouped.get(key)!.push(item)
	}

	const result: AreaGroup[] = []
	for (const area of areas.value) {
		const areaItems = grouped.get(area.id)
		if (areaItems && areaItems.length > 0) {
			result.push({ areaId: area.id, areaName: area.name, areaColor: area.color, items: areaItems })
			grouped.delete(area.id)
		}
	}

	const uncategorized: Item[] = []
	for (const [, groupItems] of grouped) {
		uncategorized.push(...groupItems)
	}
	if (uncategorized.length > 0) {
		result.push({ areaId: null, areaName: null, areaColor: null, items: uncategorized })
	}

	return result
})

// Keyed by list id, the same as the logged-in view, so opening your own
// share link in the same browser shows the areas folded the same way. The id
// is only known once the areas or items have loaded; before that there are
// no headers to click anyway.
const { isCollapsed, toggle: toggleArea } = useCollapsedAreas(
	() => areas.value[0]?.listId ?? items.value[0]?.listId ?? null,
)

// A lone "Uncategorized" group gets no header, so it has nothing to click
// and must never be hidden, even if it was collapsed earlier.
function hasHeader(group: AreaGroup): boolean {
	return !!group.areaName || areaGroups.value.length > 1
}

function isGroupCollapsed(group: AreaGroup): boolean {
	return hasHeader(group) && isCollapsed(group.areaId)
}

function groupElementId(group: AreaGroup): string {
	return `public-list-area-${group.areaId ?? 'none'}`
}

function getAreaName(areaId: number | null): string | null {
	if (areaId === null) return null
	return areas.value.find(a => a.id === areaId)?.name ?? null
}

function getAreaColor(areaId: number | null): string | null {
	if (areaId === null) return null
	return areas.value.find(a => a.id === areaId)?.color ?? null
}

onMounted(async () => {
	try {
		const [itemsRes, areasRes] = await Promise.all([
			publicApi.getItems(props.token),
			publicApi.getAreas(props.token),
		])
		items.value = itemsRes.data.ocs.data
		areas.value = areasRes.data.ocs.data
	} catch (e) {
		console.error('Failed to load public list', e)
	} finally {
		loading.value = false
	}
})

// The name this guest goes by, remembered in this browser. Optional unless
// the owner set the link to require one; the server holds to that as well,
// so a link switched over while this page was open is caught on the next try.
const guestName = ref(readGuestName())
const guestNameRef = ref<HTMLInputElement | null>(null)
const nameRequired = ref(props.requireGuestName === true)
const nameMissing = ref(false)
const yourNameText = computed(() => nameRequired.value
	? t('shopping_list', 'Your name')
	: t('shopping_list', 'Your name (optional)'))
const nameNeededText = t('shopping_list', 'Enter your name to add or check off items')

watch(guestName, (name) => {
	if (name.trim()) nameMissing.value = false
})

/** The name to send, or null after asking for it when the link requires one */
function nameToSend(): string | undefined | null {
	const name = guestName.value.trim()
	if (name) return name
	if (!nameRequired.value) return undefined
	nameMissing.value = true
	guestNameRef.value?.focus()
	return null
}

/** True when the server turned the change down for want of a name */
function refusedForName(e: unknown): boolean {
	const err = e as { response?: { status?: number, data?: { ocs?: { data?: { message?: string } } } } }
	if (err.response?.status !== 400 || err.response.data?.ocs?.data?.message !== 'Name required') return false
	nameRequired.value = true
	nameMissing.value = true
	guestNameRef.value?.focus()
	return true
}
const guestText = t('shopping_list', 'guest')
const appText = t('shopping_list', 'app')

/** Who ticked it once it's ticked, otherwise who added it. Nobody is signed in here, so every name shows. */
function byline(item: Item): Byline | null {
	const names = attribution(item, null, true)
	return item.checked ? names.checked : names.added
}

/** An app's label names the person behind it on hover */
function bylineTitle(item: Item): string | undefined {
	const by = byline(item)
	if (!by?.app || !by.account) return by?.name
	return t('shopping_list', '{account}, through {label}', { account: by.account, label: by.name })
}

// Guests type "500 g Rice" the same way members do. A name on its own goes
// without an amount, so the server can give it the one it had last time.
const { parseIngredient } = createIngredientParser(getParsingPack())

async function onAddItem() {
	const line = newItemName.value.trim()
	if (!line) return
	const { name, quantity } = parseIngredient(line)
	if (!name) return
	const who = nameToSend()
	if (who === null) return

	newItemName.value = ''
	try {
		const amount = quantity ? { quantity, quantityExplicit: true } : {}
		const response = await publicApi.createItem(props.token, { name, ...amount, guestName: who })
		items.value.push(response.data.ocs.data)
	} catch (e) {
		if (refusedForName(e)) {
			// Keep what they typed so it goes in once they've given a name
			newItemName.value = line
			return
		}
		console.error('Failed to add item', e)
	}
	editorRef.value?.focus()
}

async function onToggleCheck(item: Item) {
	const newChecked = !item.checked
	// Unticking clears who ticked it, so it needs no name
	const who = newChecked ? nameToSend() : undefined
	if (who === null) return
	const previousTick = tickFrom(item)
	item.checked = newChecked // optimistic
	if (!newChecked) {
		Object.assign(item, NO_TICK)
	}
	try {
		const response = await publicApi.checkItem(props.token, item.id, newChecked, who)
		Object.assign(item, tickFrom(response.data.ocs.data as Item))
	} catch (e) {
		refusedForName(e)
		item.checked = !newChecked // revert
		Object.assign(item, previousTick)
	}
}
</script>

<style scoped>
.public-list h2 {
	margin: 0 0 16px;
	font-size: 1.5em;
	font-weight: 700;
	color: var(--color-main-text, #fff);
}

.public-list__guest-name {
	width: 100%;
	height: 32px;
	margin: 0 0 8px;
	padding: 0 10px;
	border: 1px solid var(--color-border, rgba(255, 255, 255, 0.15));
	border-radius: var(--border-radius-large, 10px);
	background-color: var(--color-main-background, rgba(0, 0, 0, 0.35));
	color: var(--color-main-text, #fff);
	font-size: 0.9em;
	box-sizing: border-box;
}

.public-list__guest-name--missing {
	border-color: var(--color-error, #e9322d);
}

.public-list__name-needed {
	margin: -4px 0 8px;
	color: var(--color-error-text, var(--color-error, #e9322d));
	font-size: 0.9em;
}

.public-list__by {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	flex: 0 1 auto;
	min-width: 0;
	max-width: 35%;
	color: var(--color-text-maxcontrast, rgba(255, 255, 255, 0.7));
	font-size: 0.8em;
	padding-inline-end: 8px;
}

/* Only the name gets cut short; the guest mark always stays in view */
.public-list__by-name {
	min-width: 0;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.public-list__by-guest {
	flex: 0 0 auto;
	padding: 0 5px;
	border: 1px solid var(--color-border-dark, rgba(255, 255, 255, 0.3));
	border-radius: var(--border-radius-pill, 10px);
	line-height: 1.4;
}

/* An app's mark, kept apart from a guest's at a glance */
.public-list__by-app {
	border-style: dashed;
}

/* On a phone the person's name goes on its own line under the item, so the
   item's own name keeps its room next to the quantity, area and menu */
@media (max-width: 600px) {
	.public-list__item.public-list__item--with-by {
		flex-wrap: wrap;
	}

	.public-list__item--with-by .public-list__by {
		order: 1;
		flex: 0 0 100%;
		max-width: none;
		margin-top: -8px;
		padding: 0 0 6px;
		padding-inline-start: 32px;
	}
}

.public-list__card {
	border: 1px solid var(--color-border, rgba(255, 255, 255, 0.15));
	border-radius: var(--border-radius-large, 10px);
	background-color: var(--color-main-background, rgba(0, 0, 0, 0.35));
	backdrop-filter: blur(10px);
	overflow: hidden;
}

.public-list__editor {
	display: flex;
	align-items: center;
	height: 42px;
	gap: 8px;
	background: var(--color-background-dark, rgba(0, 0, 0, 0.2));
	border-bottom: 1px solid var(--color-border, rgba(255, 255, 255, 0.1));
	padding: 0 4px 0 0;
}

.public-list__editor-plus {
	flex: 0 0 auto;
	font-size: 1.2em;
	color: var(--color-primary-element);
	padding: 0 8px 0 12px;
	user-select: none;
	font-weight: 700;
}

.public-list__editor-input {
	flex: 1 1 0%;
	min-width: 0;
	height: 100%;
	border: none;
	background: transparent;
	color: var(--color-main-text, #fff);
	font-size: 0.95em;
	outline: none;
	padding: 0;
}

.public-list__editor-input::placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
}

.public-list__loading {
	display: flex;
	justify-content: center;
	padding: 40px;
}

.public-list__empty {
	padding: 40px;
	text-align: center;
	color: var(--color-text-maxcontrast);
}

.public-list__area-group {
	border-top: 1px solid var(--color-border);
}

/* A native button, so it is keyboard reachable and announces its state.
   Nextcloud styles every button globally, and its :hover, :focus and :active
   rules are specific enough to beat a single class: they would paint the
   left border near-black and flash the background white on press. The card
   and group classes in front keep these rules ahead without !important. */
.public-list__card .public-list__area-group > button.public-list__area-header {
	display: flex;
	align-items: center;
	gap: 6px;
	width: 100%;
	min-width: 0;
	min-height: 0;
	margin: 0;
	padding-block: 6px;
	padding-inline: 10px 16px;
	border: none;
	border-inline-start: 3px solid var(--color-border-dark, rgba(255, 255, 255, 0.2));
	border-radius: 0;
	background-color: var(--color-background-dark, rgba(0, 0, 0, 0.2));
	color: inherit;
	font: inherit;
	text-align: start;
	cursor: pointer;
}

.public-list__card .public-list__area-group > button.public-list__area-header:is(:hover, :focus, :active) {
	border-inline-start-color: var(--color-border-dark, rgba(255, 255, 255, 0.2));
	color: inherit;
}

.public-list__card .public-list__area-group > button.public-list__area-header:is(:hover, :active) {
	background-color: var(--color-background-darker, rgba(0, 0, 0, 0.3));
}

.public-list__card .public-list__area-group > button.public-list__area-header:focus-visible {
	outline: 2px solid var(--color-main-text, #fff);
	outline-offset: -2px;
}

/* The icon wrapper is a 34px box by default, sized for a clickable icon on
   its own. Here it sits inside the header button, so it shrinks to the
   glyph. The header class in front outranks the wrapper's own rule. */
.public-list__area-header .public-list__area-chevron {
	display: flex;
	flex: 0 0 auto;
	align-items: center;
	justify-content: center;
	width: 18px;
	height: 18px;
	min-width: 0;
	min-height: 0;
	color: var(--color-text-maxcontrast);
	transition: transform 0.15s ease;
}

.public-list__area-chevron--collapsed {
	transform: rotate(-90deg);
}

.public-list__area-chevron--collapsed:dir(rtl) {
	transform: rotate(90deg);
}

@media (prefers-reduced-motion: reduce) {
	.public-list__area-header .public-list__area-chevron {
		transition: none;
	}
}

.public-list__area-name {
	min-width: 0;
	overflow-wrap: anywhere;
	font-size: 0.8em;
	font-weight: 600;
	text-transform: uppercase;
	letter-spacing: 0.5px;
	color: var(--color-text-maxcontrast);
}

.public-list__area-name--muted {
	font-weight: 500;
}

.public-list__area-count {
	flex: 0 0 auto;
	color: var(--color-text-maxcontrast);
	font-size: 0.75em;
	opacity: 0.7;
}

.public-list__items {
	display: flex;
	flex-direction: column;
	min-width: 0;
}

.public-list__item {
	display: flex;
	align-items: center;
	min-width: 0;
	min-height: 44px;
	padding: 0 12px;
	border-bottom: 1px solid var(--color-border, rgba(255, 255, 255, 0.1));
	gap: 0;
	color: var(--color-main-text, #fff);
}

.public-list__item:last-child {
	border-bottom: none;
}

.public-list__check {
	flex: 0 0 auto;
	display: flex;
	align-items: center;
	padding: 0 10px 0 4px;
	cursor: pointer;
}

.public-list__check input[type="checkbox"] {
	width: 18px;
	height: 18px;
	cursor: pointer;
	accent-color: var(--color-primary-element);
	margin: 0;
}

/* Thumbnail. The card and item classes in front keep these rules ahead of
   Nextcloud's global button styling without !important. */
.public-list .public-list__item > button.public-list__thumb {
	flex: 0 0 auto;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 32px;
	height: 32px;
	min-height: 0;
	margin: 0 8px 0 0;
	padding: 0;
	border: none;
	border-radius: var(--border-radius, 3px);
	background-color: var(--color-background-dark, rgba(0, 0, 0, 0.2));
	overflow: hidden;
	cursor: zoom-in;
}

.public-list .public-list__item > button.public-list__thumb:is(:hover, :focus, :active) {
	background-color: var(--color-background-dark, rgba(0, 0, 0, 0.2));
}

.public-list .public-list__item > button.public-list__thumb:focus-visible {
	outline: 2px solid var(--color-main-text, #fff);
	outline-offset: 1px;
}

.public-list__thumb img {
	display: block;
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.public-list__quantity {
	flex: 0 0 auto;
	color: var(--color-text-maxcontrast);
	font-size: 0.85em;
	white-space: nowrap;
	padding-inline-end: 8px;
}

.public-list__name {
	flex: 1 1 0%;
	min-width: 0;
	font-size: 0.95em;
	padding-inline-end: 8px;
	overflow-wrap: anywhere;
}

.public-list__name--checked {
	text-decoration: line-through;
	color: var(--color-text-maxcontrast);
}

.public-list__area {
	display: inline-flex;
	align-items: center;
	gap: 5px;
	flex: 0 1 auto;
	min-width: 0;
	max-width: 40%;
	overflow: hidden;
	font-size: 0.8em;
	color: var(--color-text-maxcontrast);
	white-space: nowrap;
	padding: 0 8px;
}

.public-list__area-dot {
	width: 6px;
	height: 6px;
	border-radius: 50%;
	flex-shrink: 0;
}

.public-list__bought {
	margin-top: 20px;
}

.public-list__bought h3 {
	margin: 0 0 8px;
	font-size: 0.9em;
	color: var(--color-text-maxcontrast);
	font-weight: 500;
	cursor: pointer;
	user-select: none;
}

.public-list__toggle {
	margin-inline-start: 4px;
}

.public-list__bought-card {
	border: 1px solid var(--color-border, rgba(255, 255, 255, 0.15));
	border-radius: var(--border-radius-large, 10px);
	background-color: var(--color-main-background, rgba(0, 0, 0, 0.35));
	backdrop-filter: blur(10px);
	overflow: hidden;
	opacity: 0.65;
}
</style>
