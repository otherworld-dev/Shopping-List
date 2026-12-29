<template>
	<div class="area-settings">
		<div class="area-settings__header">
			<button class="area-settings__back" @click="$emit('back')">
				← {{ backText }}
			</button>
			<h2>
				{{ title }}
				<span v-if="listsStore.currentList" class="area-settings__list">{{ listsStore.currentList.title }}</span>
			</h2>
			<h3 class="area-settings__group-heading">
				{{ areasTitle }}
			</h3>
			<p class="area-settings__desc">
				{{ description }}
			</p>
		</div>

		<!-- Where a new item goes when no keyword places it -->
		<div v-if="areas.length > 0" class="area-settings__default">
			<label class="area-settings__default-label"
				for="area-settings-default">
				{{ defaultAreaText }}
			</label>
			<select id="area-settings-default"
				class="area-settings__default-select"
				:value="defaultAreaId ?? ''"
				:disabled="!canEdit || savingDefault"
				@change="onDefaultAreaChange">
				<option value="">
					{{ noDefaultAreaText }}
				</option>
				<option v-for="a in areas"
					:key="a.id"
					:value="a.id">
					{{ a.name }}
				</option>
			</select>
			<p class="area-settings__default-hint">
				{{ defaultAreaHint }}
			</p>
		</div>

		<!-- Add new area -->
		<div v-if="canEdit" class="area-settings__create">
			<input v-model="newAreaName"
				type="text"
				:placeholder="newAreaPlaceholder"
				class="area-settings__create-input"
				@keydown.enter.prevent="onCreateArea">
			<input v-model="newAreaColor"
				type="color"
				class="area-settings__create-color"
				:title="colorTitle">
			<button class="area-settings__create-btn"
				:disabled="!newAreaName.trim()"
				@click="onCreateArea">
				{{ addAreaText }}
			</button>
		</div>

		<!-- Copy categories from another list -->
		<div v-if="canEdit && otherLists.length > 0" class="area-settings__copy">
			<select v-model="copySourceId" class="area-settings__copy-select">
				<option :value="null">
					{{ copyFromPlaceholder }}
				</option>
				<option v-for="l in otherLists" :key="l.id" :value="l.id">
					{{ l.title }}
				</option>
			</select>
			<button class="area-settings__copy-btn"
				:disabled="copySourceId === null || copying"
				@click="onCopyFrom">
				{{ copyText }}
			</button>
		</div>

		<!-- Add the current language's keyword pack to the default areas -->
		<div v-if="canEdit" class="area-settings__loadlang">
			<button class="area-settings__loadlang-btn"
				:disabled="loadingLang"
				:title="loadLangHint"
				@click="onLoadLanguageKeywords">
				{{ loadLangText }}
			</button>
		</div>

		<!-- One collection of keywords used by all the owner's lists that opt in -->
		<div v-if="isOwner" class="area-settings__shared">
			<label class="area-settings__shared-toggle">
				<input type="checkbox"
					:checked="usesShared"
					:disabled="savingShared"
					@change="onToggleShared">
				{{ useSharedText }}
			</label>
			<p class="area-settings__default-hint">
				{{ useSharedHint }}
			</p>
			<button v-if="usesShared"
				class="area-settings__loadlang-btn"
				:disabled="movingToShared"
				@click="onMoveToShared">
				{{ moveAllToSharedText }}
			</button>
		</div>
		<p v-else-if="usesShared" class="area-settings__default-hint area-settings__shared">
			{{ sharedByOwnerHint }}
		</p>

		<div class="area-settings__search">
			<input v-model="search"
				type="text"
				:placeholder="searchPlaceholder"
				class="area-settings__search-input">
		</div>

		<div v-for="(area, index) in areas" :key="area.id" class="area-settings__section">
			<div class="area-settings__section-header" @click="toggleSection(area.id)">
				<span class="area-settings__section-toggle">{{ openSections[area.id] ? '▾' : '▸' }}</span>

				<!-- Color swatch -->
				<input v-if="canEdit"
					type="color"
					:value="area.color || '#9E9E9E'"
					class="area-settings__color-input"
					:title="colorTitle"
					@click.stop
					@input="onColorChange(area.id, ($event.target as HTMLInputElement).value)">
				<span v-else
					class="area-settings__color-swatch"
					:style="{ backgroundColor: area.color || '#9E9E9E' }" />

				<!-- Name: inline rename or display -->
				<template v-if="canEdit && renamingAreaId === area.id">
					<input ref="renameInputRef"
						v-model="renameValue"
						type="text"
						class="area-settings__rename-input"
						@click.stop
						@keydown.enter.prevent="saveRename(area.id)"
						@keydown.escape.prevent="cancelRename"
						@blur="saveRename(area.id)">
				</template>
				<template v-else>
					<span class="area-settings__section-name" @dblclick.stop="canEdit && startRename(area)">{{ area.name }}</span>
					<button v-if="canEdit"
						class="area-settings__action-btn area-settings__action-btn--rename"
						:title="renameText"
						@click.stop="startRename(area)">
						✎
					</button>
				</template>

				<!-- Keyword count -->
				<span class="area-settings__section-count">{{ filteredKeywords(area).length + filteredShared(area).length }}</span>

				<!-- Reorder buttons -->
				<template v-if="canEdit">
					<button class="area-settings__action-btn"
						:disabled="index === 0"
						:title="moveUpText"
						@click.stop="moveArea(index, -1)">
						▲
					</button>
					<button class="area-settings__action-btn"
						:disabled="index === areas.length - 1"
						:title="moveDownText"
						@click.stop="moveArea(index, 1)">
						▼
					</button>

					<!-- Delete -->
					<button class="area-settings__action-btn area-settings__action-btn--delete"
						:title="deleteText"
						@click.stop="onDeleteArea(area)">
						✕
					</button>
				</template>
			</div>

			<div v-if="openSections[area.id]" class="area-settings__section-body">
				<div v-if="canEdit" class="area-settings__add">
					<input v-model="newKeyword[area.id]"
						type="text"
						:placeholder="editsShared ? addSharedPlaceholder : addPlaceholder"
						class="area-settings__add-input"
						@keydown.enter.prevent="onAddKeyword(area)">
					<button class="area-settings__add-btn"
						:disabled="!newKeyword[area.id]?.trim()"
						@click="onAddKeyword(area)">
						+
					</button>
				</div>
				<div class="area-settings__keywords">
					<span v-for="word in filteredKeywords(area)"
						:key="'own-' + word"
						class="area-settings__keyword">
						{{ word }}
						<span v-if="usesShared" class="area-settings__keyword-tag">{{ thisListTag }}</span>
						<button v-if="editsShared"
							class="area-settings__keyword-move"
							:title="moveToSharedTitle"
							@click="onMoveKeywordToShared(area, word)">
							⇄
						</button>
						<button v-if="canEdit" class="area-settings__keyword-remove" @click="onRemoveKeyword(area, word)">✕</button>
					</span>
					<span v-for="word in filteredShared(area)"
						:key="'shared-' + word"
						class="area-settings__keyword area-settings__keyword--shared">
						{{ word }}
						<span class="area-settings__keyword-tag">{{ sharedTag }}</span>
						<template v-if="editsShared">
							<button class="area-settings__keyword-move"
								:title="moveToListTitle"
								@click="onMoveKeywordToList(area, word)">
								⇄
							</button>
							<button class="area-settings__keyword-remove" @click="onRemoveShared(area, word)">✕</button>
						</template>
					</span>
					<span v-if="filteredKeywords(area).length + filteredShared(area).length === 0" class="area-settings__empty">
						{{ noKeywordsText }}
					</span>
				</div>
			</div>
		</div>
	</div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted } from 'vue'
import { t } from '@nextcloud/l10n'
import { useShopAreasStore } from '../stores/shopAreas'
import type { ShopArea } from '../types'
import { Permission } from '../types'
import { useListsStore } from '../stores/lists'
import { planAreaMove } from '../utils/areaReorder'

const shopAreasStore = useShopAreasStore()
const listsStore = useListsStore()

defineEmits<{ back: [] }>()

const backText = t('shopping_list', 'Back to list')
const title = t('shopping_list', 'List settings')
const areasTitle = t('shopping_list', 'Shop areas')
const description = t('shopping_list', 'Manage shop areas, keywords, and display order. Keywords auto-detect which area an item belongs to when added or pasted.')
const searchPlaceholder = t('shopping_list', 'Search keywords...')
const addPlaceholder = t('shopping_list', 'Add keyword...')
const noKeywordsText = t('shopping_list', 'No keywords')
const renameText = t('shopping_list', 'Rename')
const deleteText = t('shopping_list', 'Delete area')
const moveUpText = t('shopping_list', 'Move up')
const moveDownText = t('shopping_list', 'Move down')
const colorTitle = t('shopping_list', 'Change color')
const newAreaPlaceholder = t('shopping_list', 'New area name...')
const addAreaText = t('shopping_list', 'Add area')
const copyFromPlaceholder = t('shopping_list', 'Copy categories from…')
const copyText = t('shopping_list', 'Copy')
const loadLangText = t('shopping_list', 'Load keywords for my language')
const loadLangHint = t('shopping_list', 'Adds your language\'s grocery keywords to the default areas, so items auto-sort correctly. Existing keywords are kept.')
const defaultAreaText = t('shopping_list', 'Default area')
const noDefaultAreaText = t('shopping_list', 'None')
const defaultAreaHint = t('shopping_list', 'Items that match no keyword go here.')
const useSharedText = t('shopping_list', 'Use my shared keywords')
const useSharedHint = t('shopping_list', 'Shared keywords work in every list of yours that uses them. Keywords marked "this list" only work here.')
const sharedByOwnerHint = t('shopping_list', 'This list also uses its owner\'s shared keywords. Only the owner can change them.')
const moveAllToSharedText = t('shopping_list', 'Move this list\'s keywords to shared')
const moveAllToSharedConfirm = t('shopping_list', 'Move this list\'s keywords to your shared keywords? Your other lists that use shared keywords will start using them too.')
const addSharedPlaceholder = t('shopping_list', 'Add shared keyword...')
const sharedTag = t('shopping_list', 'shared')
const thisListTag = t('shopping_list', 'this list')
const moveToSharedTitle = t('shopping_list', 'Move to shared keywords')
const moveToListTitle = t('shopping_list', 'Keep for this list only')

const search = ref('')
const newKeyword = ref<Record<number, string>>({})
const openSections = ref<Record<number, boolean>>({})
const renamingAreaId = ref<number | null>(null)
const renameValue = ref('')
const renameInputRef = ref<HTMLInputElement[] | null>(null)
const newAreaName = ref('')
const newAreaColor = ref('#9E9E9E')
const copySourceId = ref<number | null>(null)
const copying = ref(false)
const loadingLang = ref(false)

const saveTimeout: Record<number, ReturnType<typeof setTimeout>> = {}
const colorTimeout: Record<number, ReturnType<typeof setTimeout>> = {}

const listId = computed(() => listsStore.currentListId)
const canEdit = computed(() =>
	listsStore.currentList !== null && listsStore.currentList.permission >= Permission.WRITE,
)
const areas = computed(() =>
	listId.value !== null ? (shopAreasStore.areasByList[listId.value] ?? []) : [],
)

// The list's default area. One that is no longer among the areas reads as
// none: it was just deleted, and the server has cleared it too.
const savingDefault = ref(false)
const defaultAreaId = computed(() => {
	const id = listsStore.currentList?.defaultShopAreaId ?? null
	return id !== null && areas.value.some(a => a.id === id) ? id : null
})

// The store shows the choice at once and puts the old one back if the save
// fails, and the select follows the store, so there is nothing to reset here.
async function onDefaultAreaChange(event: Event) {
	const { value } = event.target as HTMLSelectElement
	if (listId.value === null || savingDefault.value) return
	savingDefault.value = true
	try {
		await listsStore.setDefaultArea(listId.value, value === '' ? null : Number(value))
	} finally {
		savingDefault.value = false
	}
}

// --- Shared keywords ---

const isOwner = computed(() => listsStore.currentList?.isOwner === true)
const usesShared = computed(() => listsStore.currentList?.useSharedKeywords === true)
// Only the owner changes shared keywords; they reach all of the owner's lists
const editsShared = computed(() => isOwner.value && usesShared.value)
const savingShared = ref(false)
const movingToShared = ref(false)

async function onToggleShared(event: Event) {
	const { checked } = event.target as HTMLInputElement
	if (listId.value === null || savingShared.value) return
	const lid = listId.value
	savingShared.value = true
	try {
		if (await listsStore.setUseSharedKeywords(lid, checked)) {
			await shopAreasStore.fetchByList(lid)
		}
	} finally {
		savingShared.value = false
	}
}

async function onMoveToShared() {
	if (listId.value === null || movingToShared.value) return
	if (!confirm(moveAllToSharedConfirm)) return
	movingToShared.value = true
	try {
		await shopAreasStore.moveToShared(listId.value)
	} finally {
		movingToShared.value = false
	}
}

function filteredShared(area: ShopArea): string[] {
	const words = area.sharedKeywords ?? []
	const q = search.value.toLowerCase().trim()
	if (!q) return [...words].sort()
	return words.filter(w => w.includes(q)).sort()
}

/** Save the list's own keywords straight away, dropping any pending debounced save. */
async function saveOwnNow(area: ShopArea, keywords: string[]) {
	if (listId.value === null) return
	if (saveTimeout[area.id]) clearTimeout(saveTimeout[area.id])
	area.keywords = keywords
	await shopAreasStore.update(listId.value, area.id, { keywords })
}

async function onMoveKeywordToShared(area: ShopArea, word: string) {
	if (listId.value === null) return
	const shared = area.sharedKeywords ?? []
	const lid = listId.value
	const own = area.keywords.filter(w => w !== word)
	if (await shopAreasStore.setShared(lid, area.id, shared.includes(word) ? shared : [...shared, word])) {
		const updated = areas.value.find(a => a.id === area.id)
		if (updated) await saveOwnNow(updated, own)
	}
}

async function onMoveKeywordToList(area: ShopArea, word: string) {
	if (listId.value === null) return
	const lid = listId.value
	const own = area.keywords.includes(word) ? area.keywords : [...area.keywords, word]
	if (await shopAreasStore.setShared(lid, area.id, (area.sharedKeywords ?? []).filter(w => w !== word))) {
		const updated = areas.value.find(a => a.id === area.id)
		if (updated) await saveOwnNow(updated, own)
	}
}

async function onRemoveShared(area: ShopArea, word: string) {
	if (listId.value === null) return
	await shopAreasStore.setShared(listId.value, area.id, (area.sharedKeywords ?? []).filter(w => w !== word))
}

// Other lists to copy categories from
const otherLists = computed(() =>
	listsStore.lists
		.filter(l => l.id !== listId.value)
		.slice()
		.sort((a, b) => a.title.localeCompare(b.title)),
)

async function onCopyFrom() {
	if (copySourceId.value === null || listId.value === null || copying.value) return
	copying.value = true
	try {
		await shopAreasStore.copyFrom(listId.value, copySourceId.value)
		copySourceId.value = null
	} finally {
		copying.value = false
	}
}

async function onLoadLanguageKeywords() {
	if (listId.value === null || loadingLang.value) return
	loadingLang.value = true
	try {
		await shopAreasStore.loadLanguageKeywords(listId.value)
	} finally {
		loadingLang.value = false
	}
}

onMounted(() => {
	if (listId.value !== null) {
		shopAreasStore.fetchByList(listId.value)
	}
})

function filteredKeywords(area: ShopArea): string[] {
	const words = area.keywords ?? []
	const q = search.value.toLowerCase().trim()
	if (!q) return [...words].sort()
	return words.filter(w => w.includes(q)).sort()
}

function toggleSection(areaId: number) {
	openSections.value[areaId] = !openSections.value[areaId]
}

// --- Keywords ---

function onAddKeyword(area: ShopArea) {
	const word = newKeyword.value[area.id]?.trim().toLowerCase()
	if (!word || listId.value === null) return
	if (editsShared.value) {
		const shared = area.sharedKeywords ?? []
		newKeyword.value[area.id] = ''
		if (!shared.includes(word)) {
			shopAreasStore.setShared(listId.value, area.id, [...shared, word])
		}
		return
	}
	if (area.keywords.includes(word)) {
		newKeyword.value[area.id] = ''
		return
	}

	const updated = [...area.keywords, word]
	area.keywords = updated
	newKeyword.value[area.id] = ''
	debounceSaveKeywords(area.id, updated)
}

function onRemoveKeyword(area: ShopArea, word: string) {
	if (listId.value === null) return
	const updated = area.keywords.filter(w => w !== word)
	area.keywords = updated
	debounceSaveKeywords(area.id, updated)
}

function debounceSaveKeywords(areaId: number, keywords: string[]) {
	if (saveTimeout[areaId]) clearTimeout(saveTimeout[areaId])
	const lid = listId.value
	saveTimeout[areaId] = setTimeout(() => {
		if (lid !== null) {
			shopAreasStore.update(lid, areaId, { keywords })
		}
	}, 1000)
}

// --- Rename ---

async function startRename(area: ShopArea) {
	renamingAreaId.value = area.id
	renameValue.value = area.name
	await nextTick()
	if (renameInputRef.value && renameInputRef.value.length > 0) {
		renameInputRef.value[0].focus()
		renameInputRef.value[0].select()
	}
}

async function saveRename(areaId: number) {
	const trimmed = renameValue.value.trim()
	if (!trimmed || renamingAreaId.value !== areaId || listId.value === null) {
		cancelRename()
		return
	}

	const area = areas.value.find(a => a.id === areaId)
	if (area && trimmed !== area.name) {
		await shopAreasStore.update(listId.value, areaId, { name: trimmed })
	}
	renamingAreaId.value = null
}

function cancelRename() {
	renamingAreaId.value = null
}

// --- Color ---

function onColorChange(areaId: number, color: string) {
	if (listId.value === null) return
	// Update locally immediately for responsiveness
	const area = areas.value.find(a => a.id === areaId)
	if (area) area.color = color

	// Debounce the API save
	if (colorTimeout[areaId]) clearTimeout(colorTimeout[areaId])
	const lid = listId.value
	colorTimeout[areaId] = setTimeout(() => {
		shopAreasStore.update(lid, areaId, { color })
	}, 500)
}

// --- Reorder ---

async function moveArea(index: number, direction: number) {
	if (listId.value === null) return
	const saves = planAreaMove(areas.value, index, direction)
	if (saves.length === 0) return

	const lid = listId.value
	await Promise.all(saves.map(save => shopAreasStore.update(lid, save.id, { sortOrder: save.sortOrder })))

	// Re-fetch to get correct order
	await shopAreasStore.fetchByList(lid)
}

// --- Create / Delete ---

async function onCreateArea() {
	const name = newAreaName.value.trim()
	if (!name || listId.value === null) return

	await shopAreasStore.create(listId.value, name, newAreaColor.value)
	newAreaName.value = ''
	newAreaColor.value = '#9E9E9E'
}

async function onDeleteArea(area: ShopArea) {
	if (listId.value === null) return
	if (!confirm(t('shopping_list', 'Delete "{name}"? Items in this area will become uncategorized.', { name: area.name }))) {
		return
	}
	await shopAreasStore.remove(listId.value, area.id)
}
</script>

<style scoped>
.area-settings {
	padding: 20px;
	max-width: 800px;
	margin: 0 auto;
}

.area-settings__back {
	background: none;
	border: none;
	color: var(--color-primary-element);
	cursor: pointer;
	padding: 0;
	font-size: 0.9em;
	margin-bottom: 8px;
}

.area-settings__back:hover {
	text-decoration: underline;
}

.area-settings__header {
	margin-bottom: 16px;
}

.area-settings__header h2 {
	margin: 0 0 4px;
	font-size: 1.4em;
	font-weight: 700;
}

/* The list this page belongs to, beside the title */
.area-settings__list {
	margin-inline-start: 8px;
	font-size: 0.7em;
	font-weight: 400;
	color: var(--color-text-maxcontrast);
}

/* Heading of a group of settings on this page (area-settings__section is the collapsible area card) */
.area-settings__group-heading {
	margin: 12px 0 4px;
	font-size: 1.1em;
	font-weight: 600;
}

.area-settings__desc {
	margin: 0;
	color: var(--color-text-maxcontrast);
	font-size: 0.9em;
}

/* Create new area */
.area-settings__create {
	display: flex;
	gap: 8px;
	margin-bottom: 16px;
	align-items: center;
}

.area-settings__create-input {
	flex: 1;
	height: 36px;
	padding: 0 12px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.9em;
	outline: none;
	box-sizing: border-box;
}

.area-settings__create-input:focus {
	border-color: var(--color-primary-element);
}

.area-settings__create-input::placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
}

.area-settings__create-color {
	width: 36px;
	height: 36px;
	padding: 2px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius);
	background: var(--color-main-background);
	cursor: pointer;
}

.area-settings__create-btn {
	height: 36px;
	padding: 0 16px;
	border: none;
	border-radius: var(--border-radius-large);
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
	font-size: 0.85em;
	font-weight: 600;
	cursor: pointer;
	white-space: nowrap;
}

.area-settings__create-btn:disabled {
	opacity: 0.4;
	cursor: not-allowed;
}

.area-settings__default {
	margin-bottom: 16px;
}

.area-settings__default-label {
	display: block;
	margin-bottom: 4px;
	font-size: 0.9em;
	font-weight: 600;
}

.area-settings__default-select {
	width: 100%;
	height: 36px;
	padding: 0 12px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.9em;
	outline: none;
	cursor: pointer;
	box-sizing: border-box;
}

.area-settings__default-select:disabled {
	opacity: 0.6;
	cursor: not-allowed;
}

.area-settings__default-hint {
	margin: 4px 0 0;
	color: var(--color-text-maxcontrast);
	font-size: 0.85em;
}

.area-settings__copy {
	display: flex;
	gap: 8px;
	margin-bottom: 16px;
	align-items: center;
}

.area-settings__copy-select {
	flex: 1;
	min-width: 0;
	height: 36px;
	padding: 0 12px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.9em;
	outline: none;
	cursor: pointer;
	box-sizing: border-box;
}

.area-settings__copy-btn {
	height: 36px;
	padding: 0 16px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.85em;
	font-weight: 600;
	cursor: pointer;
	white-space: nowrap;
}

.area-settings__copy-btn:disabled {
	opacity: 0.4;
	cursor: not-allowed;
}

.area-settings__loadlang {
	margin-bottom: 16px;
}

.area-settings__loadlang-btn {
	width: 100%;
	height: 36px;
	padding: 0 16px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.85em;
	font-weight: 600;
	cursor: pointer;
}

.area-settings__loadlang-btn:disabled {
	opacity: 0.4;
	cursor: not-allowed;
}

/* Search */
.area-settings__search {
	margin-bottom: 16px;
}

.area-settings__search-input {
	width: 100%;
	height: 36px;
	padding: 0 12px;
	border: 2px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.9em;
	outline: none;
	box-sizing: border-box;
}

.area-settings__search-input:focus {
	border-color: var(--color-primary-element);
}

.area-settings__search-input::placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
}

/* Section */
.area-settings__section {
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	margin-bottom: 8px;
	overflow: hidden;
}

.area-settings__section-header {
	display: flex;
	align-items: center;
	gap: 6px;
	padding: 8px 12px;
	cursor: pointer;
	user-select: none;
	background: var(--color-background-dark);
}

.area-settings__section-header:hover {
	background: var(--color-background-hover);
}

.area-settings__section-toggle {
	font-size: 0.85em;
	color: var(--color-text-maxcontrast);
	flex: 0 0 auto;
}

/* Color swatch in header */
.area-settings__color-input {
	width: 24px;
	height: 24px;
	padding: 1px;
	border: 1px solid var(--color-border-dark);
	border-radius: 50%;
	background: none;
	cursor: pointer;
	flex: 0 0 auto;
}

.area-settings__color-swatch {
	width: 24px;
	height: 24px;
	border: 1px solid var(--color-border-dark);
	border-radius: 50%;
	flex: 0 0 auto;
}

.area-settings__section-name {
	font-weight: 600;
	font-size: 0.9em;
	flex: 1;
	min-width: 0;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.area-settings__rename-input {
	flex: 1;
	height: 28px;
	padding: 0 8px;
	border: 1px solid var(--color-primary-element);
	border-radius: var(--border-radius);
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.9em;
	font-weight: 600;
	outline: none;
	min-width: 0;
}

.area-settings__section-count {
	font-size: 0.8em;
	color: var(--color-text-maxcontrast);
	flex: 0 0 auto;
}

/* Action buttons in header (rename, reorder, delete) */
.area-settings__action-btn {
	background: none;
	border: none;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	font-size: 0.75em;
	padding: 2px 4px;
	border-radius: var(--border-radius);
	opacity: 0;
	transition: opacity 0.15s ease;
	flex: 0 0 auto;
	line-height: 1;
}

.area-settings__section-header:hover .area-settings__action-btn {
	opacity: 1;
}

.area-settings__action-btn:disabled {
	opacity: 0 !important;
	cursor: default;
}

.area-settings__section-header:hover .area-settings__action-btn:disabled {
	opacity: 0.25 !important;
}

.area-settings__action-btn--rename:hover {
	color: var(--color-primary-element);
}

.area-settings__action-btn--delete:hover {
	color: var(--color-error);
}

/* Section body (keywords) */
.area-settings__section-body {
	padding: 10px 14px;
}

.area-settings__add {
	display: flex;
	gap: 6px;
	margin-bottom: 10px;
}

.area-settings__add-input {
	flex: 1;
	height: 30px;
	padding: 0 10px;
	border: 1px solid var(--color-border-dark);
	border-radius: var(--border-radius);
	background: transparent;
	color: var(--color-main-text);
	font-size: 0.85em;
	outline: none;
}

.area-settings__add-input:focus {
	border-color: var(--color-primary-element);
}

.area-settings__add-input::placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
}

.area-settings__add-btn {
	width: 30px;
	height: 30px;
	border: none;
	border-radius: var(--border-radius);
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
	font-size: 1.1em;
	font-weight: 700;
	cursor: pointer;
}

.area-settings__add-btn:disabled {
	opacity: 0.4;
	cursor: not-allowed;
}

.area-settings__keywords {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
}

.area-settings__keyword {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	padding: 3px 8px;
	border-radius: var(--border-radius-pill, 12px);
	background: var(--color-background-dark);
	font-size: 0.8em;
	color: var(--color-main-text);
}

/* A keyword from the owner's shared collection, set apart from the list's own */
.area-settings__keyword--shared {
	background: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
}

.area-settings__keyword-tag {
	font-size: 0.85em;
	opacity: 0.7;
}

.area-settings__keyword-move {
	background: none;
	border: none;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	font-size: 0.8em;
	padding: 0 2px;
	line-height: 1;
}

.area-settings__keyword-move:hover {
	color: var(--color-primary-element);
}

.area-settings__shared {
	margin-bottom: 16px;
}

.area-settings__shared-toggle {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 0.9em;
	font-weight: 600;
	cursor: pointer;
}

.area-settings__shared .area-settings__loadlang-btn {
	margin-top: 8px;
}

.area-settings__keyword-remove {
	background: none;
	border: none;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	font-size: 0.8em;
	padding: 0 2px;
	line-height: 1;
}

.area-settings__keyword-remove:hover {
	color: var(--color-error);
}

.area-settings__empty {
	font-size: 0.85em;
	color: var(--color-text-maxcontrast);
	font-style: italic;
}
</style>
