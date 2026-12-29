import { createAppConfig } from '@nextcloud/vite-config'

export default createAppConfig({
	main: 'src/main.ts',
	public: 'src/public.ts',
	dashboard: 'src/dashboard.ts',
}, {
	createEmptyCSSEntryPoints: true,
	minify: false,
	extractLicenseInformation: false,
})
