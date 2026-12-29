export interface Tag {
	id: number
	name: string
}

export enum Permission {
	READ = 0,
	WRITE = 1,
}

export enum ShareType {
	USER = 0,
	GROUP = 1,
	LINK = 3,
}

export interface ShoppingList {
	id: number
	userId: string
	title: string
	permission: Permission
	isOwner: boolean
	/** The current user's own pin; null until they first pin or unpin the list */
	isPinned: boolean | null
	/** The current user's own place for the list in the Custom order; null until they place it */
	position: number | null
	/**
	 * The area a new item goes to when no keyword places it; null for none.
	 * Missing from a copy of the list cached before the setting existed.
	 */
	defaultShopAreaId?: number | null
	/**
	 * Whether the list also matches on its owner's shared keywords. Missing
	 * from older servers and old caches, which reads as no.
	 */
	useSharedKeywords?: boolean
	/**
	 * How many items were unticked when the server sent the list. Only the
	 * list of lists carries it; missing from older servers and old caches.
	 */
	uncheckedCount?: number | null
	createdAt: string
	updatedAt: string
}

export interface Item {
	id: number
	listId: number
	name: string
	quantity: string | null
	unit: string | null
	shopAreaId: number | null
	checked: boolean
	checkedBy: string | null
	checkedByName: string | null
	checkedByGuest: boolean
	addedBy: string | null
	addedByName: string | null
	addedByGuest: boolean
	/** Server-managed: the app it was added through ("Home Assistant"), as the app named itself */
	addedVia: string | null
	/** Server-managed: the app it was ticked through */
	checkedVia: string | null
	sortOrder: number
	/** Server-managed handle for the item's photo, rotated on every replace; null when there is none */
	imageKey: string | null
	tags: Tag[]
	createdAt: string
	updatedAt: string
}

export interface ListShare {
	id: number
	listId: number
	sharedWith: string
	sharedWithType: ShareType
	sharedWithDisplayName?: string
	permission: Permission
	sharedBy: string
	token?: string
	hasPassword?: boolean
	expiresAt?: string | null
	code?: string | null
	showNames?: boolean
	requireGuestName?: boolean
}

export interface ShopArea {
	id: number
	listId: number
	name: string
	sortOrder: number
	color: string | null
	keywords: string[]
	// Stable English key for default areas (e.g. "Produce"); null for custom/renamed
	// areas. The server resolves it to the viewer's language in `name`.
	nameKey: string | null
	/**
	 * The list owner's shared keywords for this area, when the list uses them.
	 * Read-only here; only the owner changes them. Missing from older servers.
	 */
	sharedKeywords?: string[]
}
