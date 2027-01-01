# Shopping List

[![ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/P5P31KQRF1)

![Shopping List Example](screenshots/Nextcloud%20Shopping%20List%20Example.png)

A shared shopping list app for [Nextcloud](https://nextcloud.com). Create multiple lists, categorize items by shop area, and collaborate with your household in real-time.

This is a server app: it is installed on your Nextcloud server (by you, or by whoever runs your server) and your lists are stored there. You use it in your browser through Nextcloud, or on your phone with the Android app, which connects to it.

## Official app & website

Shopping List is developed by Otherworld Dev. These are the **official** links — accept no substitutes:

- **Website** — <https://shoppinglist.otherworld.dev/>
- **Android app** — the official companion app on [Google Play](https://play.google.com/store/apps/details?id=dev.otherworld.shoppinglist) (coming soon to [F-Droid](https://f-droid.org/)). The Android app needs this app installed on your Nextcloud server first, as that is where your lists are kept, synced and shared from

[<img src="https://play.google.com/intro/images/badges/static/generic/en_badge_web_generic.png" alt="Get it on Google Play" height="60">](https://play.google.com/store/apps/details?id=dev.otherworld.shoppinglist)

## Features

- **Multiple lists** — organize by store, meal plan, or occasion; pin the ones you use most to the top of the sidebar
- **Shop area grouping** — items grouped by aisle/department (Produce, Dairy, Bakery, etc.) with color-coded headers; click a header to collapse that area, and each list remembers which areas you folded away. Or sort A to Z, within each area or as one list
- **Inline editing** — click any item to edit name or quantity in place
- **Item photos** — optionally attach a photo to an item and see a thumbnail in the list; off by default, switch it on in the app's settings
- **Lists from a photo** — in the Android app, take a photo of a written or printed list and add what's on it, read by the AI your administrator has set up in Nextcloud (32 or later); check the result first, as it can misread handwriting and may include items that are crossed out ([how to set it up](SCANNING.md))
- **Ingredient parsing** — paste a recipe ingredient list and items are parsed automatically (e.g. "2 cups flour" splits into quantity and name)
- **Area auto-detection** — new items are automatically assigned to a shop area based on configurable keyword mappings
- **Duplicate merging** — adding an item that already exists merges the quantities instead of creating duplicates
- **Sharing** — share lists with other Nextcloud users or groups with read or write permissions
- **Public share links** — share a list via URL without requiring a Nextcloud account, with configurable permissions, optional password protection, and expiry dates
- **Drag-and-drop reordering** — reorder items within and across shop area groups
- **Smart area learning** — when you manually assign an item to an area, the app remembers for next time
- **Singular/plural matching** — "radish" and "radishes" are recognised as the same item
- **Auto-pluralization** — item names pluralize automatically when quantity goes above 1
- **Offline mode** — data persists locally so the app works without network; changes queue and sync automatically when connectivity returns
- **Real-time sync** — changes from other users appear via Nextcloud's notify_push or polling fallback
- **Check off items** — tick items as you shop; checked items collapse into a separate section, sorted by area, A to Z, or most recent first
- **Dashboard widgets** — see what is left on your lists from the Nextcloud dashboard, or check off and add items on one list there
- **Bulk actions** — restore all checked items or delete them in one go, with a prompt first so a stray tap can't clear the list

## Requirements

- Nextcloud 30 or later
- PHP 8.1 or later
- For reading lists from a photo: Nextcloud 32 or later, with an AI connected that can read images, see [Setting up list scanning](SCANNING.md)

## Installation

### From the App Store

Search for **Shopping List** in your Nextcloud app store and click **Install**.

### Manual installation

1. Clone this repository and copy the app into your Nextcloud `apps/` directory:
   ```bash
   git clone https://github.com/otherworld-dev/Shopping-List.git
   cp -r Shopping-List/shopping_list /path/to/nextcloud/apps/
   ```
2. Install JavaScript dependencies and build:
   ```bash
   cd /path/to/nextcloud/apps/shopping_list
   npm ci
   npm run build
   ```
3. Enable the app:
   ```bash
   php occ app:enable shopping_list
   ```

## Development

### Prerequisites

- Node.js 20+
- npm 10+
- A running Nextcloud development instance

### Setup

```bash
cd shopping_list
make dev        # install deps + watch mode
make build      # production build
make lint       # run ESLint + Stylelint
make test       # run PHPUnit tests
make appstore   # build release tarball
```

Or without Make:

```bash
cd shopping_list
npm ci
npm run dev     # watch mode
npm run build   # production build
```

### Project structure

```
shopping_list/        The Nextcloud app
  appinfo/            App metadata and routes
  lib/                PHP backend (controllers, services, mappers, migrations)
  src/                Vue 3 + TypeScript frontend
    components/       Vue components
    composables/      API client, push notifications
    stores/           Pinia state management
    types/            TypeScript interfaces
  templates/          Server-side entry point
screenshots/          App store screenshots
```

## Translations

Translations are managed on [Crowdin](https://crowdin.com/project/shopping-list-for-nextcloud) — no coding required. You can translate the UI, the grocery **keywords** that drive automatic shop-area sorting, and measurement **units**, all in the browser.

The [Android app](https://github.com/otherworld-dev/Shopping-List-Android)'s text is translated in the same project. Crowdin works on a copy of it kept in [`android/`](android/), and the Android repo copies the translations back before each release.

See **[TRANSLATING.md](TRANSLATING.md)** for a short, friendly walkthrough.

## License

AGPL-3.0-or-later
