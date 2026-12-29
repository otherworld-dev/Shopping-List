/**
 * Registers the "Shopping items" widget with the Nextcloud dashboard.
 * Every dashboard loads this file, whether or not the user has the widget
 * on, so the widget itself is only fetched when it is shown.
 */

/** The same id as lib/Dashboard/ListItemsWidget.php */
const WIDGET_ID = 'shopping_list_items'

interface DashboardGlobal {
	OCA?: { Dashboard?: { register: (id: string, mount: (el: HTMLElement) => void) => void } }
}

function register() {
	(window as unknown as DashboardGlobal).OCA?.Dashboard?.register(WIDGET_ID, async (el) => {
		const [{ createApp }, { default: DashboardList }] = await Promise.all([
			import('vue'),
			import('./components/DashboardList.vue'),
		])
		createApp(DashboardList).mount(el)
	})
}

// The dashboard sets itself up in its own script, which may run after this one
if (document.readyState === 'complete') {
	register()
} else {
	document.addEventListener('DOMContentLoaded', register)
}
