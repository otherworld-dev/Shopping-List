# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Read a shopping list from a photo, for the Android app. The photo is read by
  the AI your administrator has set up in Nextcloud (the "Analyze images" task,
  Nextcloud 32 or later) and deleted as soon as it has been. Without one the
  option is not offered. Items that are crossed out may still be read, so check
  the result before adding it

## [1.16.0] - 2026-12-29

### Added
- Added a "Guests must give a name" option for public links that can edit,
  with it on a guest has to enter their name before they can add or check off
  items. It is off by default so existing links work as before (#74)
- Added shared keywords, a "Use my shared keywords" option in List settings
  lets a list use one set of keywords shared across all of your lists as well
  as its own. Areas are matched by name, each keyword is marked as shared or
  this list and can be moved between the two, and a keyword learned by picking
  an area is saved to your shared keywords. New lists have it on, existing
  lists keep their own keywords until it is turned on, and only the list owner
  can change them. Backups include them as well (#72)
- Undo after deleting an item, Delete all and Restore all. The change shows
  straight away with an Undo button in the corner for 10 seconds, and it is
  only sent to the server once that goes, so Undo puts everything back as it
  was, who ticked an item included (#62)
- Added two widgets for the Nextcloud dashboard. "Shopping lists" shows the
  lists that still have something to buy with the first few items on each, and
  "Shopping items" shows one list of your choice, where you can check items off
  and add new ones without opening the app. Turn them on with Customize at the
  bottom of the dashboard (#78)

### Changed
- An item that arrives with no area is now matched against the list's
  keywords on the server before going to the default area, so items added from
  apps that don't know about shared keywords yet still go in the right place

### Fixed
- On a public link the checked off items now show their area and follow the
  list's area order, the same as in the app, rather than sitting in the order
  they were added (#71)
- Reordering items now only changes items in the list being reordered, before
  it would also change the position of an item in another list if its id was
  sent. An item deleted elsewhere since the page loaded is now skipped rather
  than making a public link refuse the whole new order (#79)

## [1.15.0] - 2026-11-13

### Added
- Copy to list in an item's menu, next to Move to list, puts a copy of the item
  on another list and leaves the original where it is. The copy keeps its
  amount and photo and finds its area by name in the other list, and if that
  list already has the item the amounts add up the same as adding it by hand
  (#29 on the Android app)
- Nextcloud notifications when someone else adds items to a list you are on,
  for example "Sam added 3 items to Weekly shop" with the item names
  underneath. Items added within a couple of minutes of each other arrive as
  one notification, and while it is still unread the next ones are added to
  it rather than stacking up. They show in the bell and reach your phone
  through the Nextcloud app, and tapping one opens the list. Adds by guests
  on a public link count too. They can be turned off under Notifications in
  the app's settings (#30 on the Android app)

## [1.14.0] - 2026-11-12

### Added
- The lists API now says how many items are still unticked on each list
  (`uncheckedCount`), so an app can show the number next to every list
  without loading its items. The sidebar uses it too, so a list you haven't
  opened yet shows its count straight away (#28 on the Android app)

### Changed
- Restore all and Delete all in the checked-off section now ask before they
  act, so a stray tap can't wipe or reset the whole list (#62)
- The donate link on the App Store goes to Ko-fi instead of PayPal
- Updated German and Dutch translations

### Fixed
- Items added through a public share link are placed by the list's keywords,
  as they are for members. They all went into the list's default area before,
  so a guest's items weren't grouped by area (#58)
- The delete action on an item has a bin icon. With only one list and item
  photos switched off, delete is the only action, which Nextcloud shows as a
  single button rather than a menu, and as it had no icon the button came
  out blank (#59)

## [1.13.1] - 2026-10-20

### Fixed
- Live updates work on servers with notify_push. The app looked for
  notify_push in a way that never found it, so no update was ever pushed,
  and the web app, which stops checking for changes when notify_push is
  installed, only showed other people's changes after a reload. Changes
  made through an app such as Home Assistant now also reach your own open
  browser, as that browser didn't make them

## [1.13.0] - 2026-10-20

### Added
- Apps that talk to the server, such as the new
  [Home Assistant integration](https://github.com/otherworld-dev/Shopping-List-HomeAssistant)
  (#52), can add an item by sending one line of text as it was
  said or typed, for example "two pints of milk". The server reads the
  amount, puts the item in its shop area and tops up or brings back an item
  of the same name, the same as typing it in the web app. The same works for
  changing an item, or only its amount
- An item added or ticked through an app shows the app's name, for example
  "Home Assistant", with an "app" mark next to it, so it can't be mistaken
  for a person. Hovering over it shows whose account the app used

### Changed
- The strings added since 1.10.0 are translated in Czech, Dutch, Finnish,
  French, German, Italian and Slovak. Invite codes, names on items, list
  sorting, What's new, backups and the default area were showing in English.
  The translations have not been checked by a native speaker, so corrections
  on Crowdin are welcome

### Fixed
- If an update ever leaves one of the app's database columns missing, as
  happened to the default area on one server, `occ db:add-missing-columns`
  now adds it back and Nextcloud's admin overview warns about it (#56)
- Pints, litres, loaves, tins, boxes and cartons are read as amounts.
  Typing "2 pints of milk" used to add an item called "Pints of milk"
- The "Restored 3 lists" message after restoring a backup is translated.
  Plural strings were left out when the translations were compiled, so it
  always showed in English
- Moving a shop area up or down in a list's settings moves it one place and
  leaves the others where they are. Every new area was given the same
  position, so the arrows could shuffle other areas and the order could
  change after a reload. New areas now go to the end of the list, and the
  first move tidies up any areas that were sharing a position (#55)

## [1.12.0] - 2026-10-13

### Added
- A list can have a default area. Open the list's settings and pick one
  under "Default area", and an item that matches no keyword goes there
  rather than being left uncategorised. It is a setting of the list itself,
  so everyone sharing it gets the same, and it applies to items added from a
  public link and from the Android app as well. A backup carries it too.
  Thanks to Bloodboy1986 for the idea (otherworld-dev/Shopping-List-Android#16)

## [1.11.0] - 2026-10-12

### Added
- Lists can be named as you create them. "New list" in the sidebar opens a
  name field instead of making a list called "New shopping list" straight
  away. Type a name and press Enter, or confirm an empty field if you want
  the old default name. Cancelling creates nothing, where before every
  click left a list behind. Thanks to rostmodern for the idea (#48)
- "Share list" is in a list's menu in the sidebar as well, next to Rename,
  Pin and Delete, so you no longer have to open a list before you can share
  it. It shows on the lists you own, and it shares the list whose menu you
  used rather than the one you are looking at (#48)
- Your lists can be backed up and restored. Open Settings at the bottom of
  the sidebar and choose "Download backup" under Backup to get a JSON file
  holding your own lists, with their items, areas, tags and pins. "Restore
  from backup" reads that file back. A restore always adds lists rather than
  replacing the ones you have, so nothing you already had can be lost, and
  restoring the same file twice gives you two copies. Shares are not
  included, so a restored list starts private and you share it again
  yourself. The same data is carried by Nextcloud's user migration if your
  administrator has the User Migration app installed. Thanks to rostmodern
  for the idea (#47)
- Italian, translated on Crowdin. 171 of the 204 strings are done, the
  newest ones show in English for now
- Items remember their amount. Type "500 g Rice" once and next time "Rice"
  on its own comes back as 500 g Rice, even after the first one was cleared
  away. The amount belongs to the list, so everyone sharing it gets the same
  one, guests on the public link included. Changing an item's amount updates
  what is remembered, and clearing it goes back to the plain default of 1.
  Typing an item that is already on the list still adds to it as before,
  without changing the remembered amount (#15)
- More units are recognised when typed with an amount: pc, pcs, pkg, dag
  and dkg, jar, tub, pot and leaf, and in German Stk and Stk. as well.
  Before, "25 dag Schinken" came out as 25 of an item called
  "Dag Schinken" (#15)
- A What's new window that shows once after an update, with the main
  changes since the version you last used. What's new at the bottom of
  Settings opens it again. Someone who has only just started isn't shown
  it, and the notes are in English only

### Changed
- Adding something that is already ticked off brings that item back to the
  list instead of adding a second one beside it, so the ticked items don't
  fill up with copies of the same thing. It keeps its shop area and photo,
  and the amount it had unless you type a new one
- The settings carry `whatsNewSeen`, the version whose release notes were
  last shown, so the What's new window shows once per person rather than
  once per browser
- Setting a link's password answers 400 with the password policy's own
  message when the policy refuses it, and adding or changing an item
  through a public link answers 400 for a shop area that isn't the list's
  own
- Adding or changing an item takes `quantityExplicit`, which says the
  amount was typed and should be remembered, and an item added with no
  quantity gets the one its list remembers

### Upgrade
- Database migration: one table is added for the amounts each list
  remembers

### Fixed
- Items added on the public link page now read the amount the same way as
  in the app, so "2 l Milk" is 2 l of Milk rather than 1 of "2 l Milk"
- A list link's password now has to pass the server's password policy, the
  same as Nextcloud's own share links, so where the admin has the Password
  policy app set up a link can no longer be protected by something like
  1234. The Share dialog shows the policy's reason when it refuses one, and
  an empty password is refused as well
- Changing or removing a link's password now locks the list again for
  anyone who had it open with the old one, where before they kept access
  until their browser session ended. Anyone with a protected link open is
  asked for the password once more after this update
- Renaming an item through a public link is held to the same rules as
  adding one, so a name over 255 characters or with nothing in it is
  refused rather than giving a server error. An item added or moved
  through a link can also only go in one of that list's own shop areas

## [1.10.0] - 2026-10-05

### Added
- Lists can be sorted your own way. Choose Sort lists in Settings at the
  bottom of the list sidebar: Recently updated (as before, and still the
  default), A to Z, or Custom, where you drag lists into the order you
  want. Dragging a list while on another sort switches to Custom and keeps
  the order you were looking at. Pinned lists, your own lists and the ones
  shared with you each keep their own order, and a list you pin or unpin
  goes to the top of its new section. The order is yours alone and is the
  same in every browser and in the Android app. Thanks to Shiva
  (shining-cat) for the idea
- An "Open in the app" button on a shared list's public page, on Android
  phones. It opens the list in the Shopping List Android app, which can now
  use a shared list without a Nextcloud account, or goes to the app's website
  when it isn't installed.
- A QR code of a list's public link in the Share dialog. Choose Show QR code
  under the link and scan it with a phone camera to open the list there,
  where the Open in the app button takes it into the Android app
- Invite codes for shared lists. A list's public link now has a short code
  like K7QM-3XPD, shown in the Share dialog with the server's address, and
  Copy invite gives both as one line (for example cloud.example.com/K7QM-3XPD).
  Someone without a Nextcloud account can type or paste it into the Shopping
  List Android app to join the list. The code opens nothing the link
  wouldn't: a list with a password still asks for it, and the code stops
  working when the link is deleted or expires
- Each item now shows who added it, and once it's ticked, who ticked it.
  People on a public link can type their name above the list, which shows
  as "Anna (guest)" so a guest can't pass as one of the household. On a
  phone the name goes on its own line under the item. The list owner can
  hide members' names from the public page with Show members' names on
  the link in the Share dialog, and guests' names still show. Your own
  name is left off what you see unless you turn on Show my name on items
  under Names in Settings. Items added before this have no name. Thanks
  to natrius for the idea

### Changed
- The app's capabilities now list `list-order` among its features, each
  list from the lists API carries its `position`, `listSort` joins the
  settings, and `POST /api/v1/lists/reorder` is a new endpoint, so the
  Android app can offer list ordering too
- Link shares from the shares API carry their invite `code`,
  `GET /api/v1/public/code/{code}` turns a code into the link's token, and
  the capabilities list `invite-codes` among the features. The feature list
  is now shown to visitors who aren't signed in too, so the Android app can
  check it before a guest joins, while the version and image limits still
  need a login. Wrong codes are throttled by Nextcloud's brute-force protection and
  limited to ten tries a minute
- Items carry `addedBy`, `addedByName`, `addedByGuest`, `checkedByName`
  and `checkedByGuest`, and public responses leave the user ids out, as a
  login can be an email address. Public add and tick take an optional
  `guestName`,
  link shares carry `showNames`, the settings carry `showOwnName`, and the
  capabilities list `guest-names` among the features

### Upgrade
- Database migration: one column is added to the list preferences table
  for your own position of each list
- Database migration: an invite code column is added to the shares table.
  Links made before this get their code the first time the Share dialog is
  opened
- Database migration: three columns are added to the items table for who
  added and ticked each item, and one to the shares table for the Show
  members' names choice

### Fixed
- Changing, ticking or deleting an item through a public link after the
  owner had deleted it gave a server error rather than "Not found", so the
  Android app couldn't tell the item was gone and kept retrying the change
- Wrong passwords on a public link are now throttled by Nextcloud's
  brute-force protection, so each failed attempt slows down the next ones
  from the same address. The limit of five tries a minute was the only
  guard before, which still let a script keep guessing all day
- Copy link in the Share dialog did nothing on a server reached over plain
  http, as browsers only offer the clipboard to https pages. It now falls
  back to the older way of copying, and so does the new Copy invite
- Ticking an item through a public link left whoever ticked it last as the
  one who ticked it
- Pressing and dragging across an item's name while editing it picked the
  whole row up to move it rather than highlighting the text. The row being
  edited now stays put, so the text can be selected as normal, and rows
  that aren't being edited can still be dragged into order
- Merging a duplicate item with a quantity above one renamed it to its
  plural, and as only a few words such as rice and cheese were known not
  to take one, "Milk" became "Milks" and "Bread" became "Breads". Common
  groceries such as milk, bread, butter, flour, coffee, pasta, fish and oil
  are now left alone, and so are names ending in them, like "Oat milk" and
  "Olive oil"

## [1.9.0] - 2026-09-23

### Added
- Items can carry a photo. Turn on "Show item images" in Settings at
  the bottom of the list sidebar, then choose "Add image" from an item's
  menu to take or pick one, or paste or drop an image onto the item. A
  small thumbnail sits next to the checkbox; tap it to see the whole
  photo. The switch is off to begin with, and while it is off nothing
  changes: no thumbnails, no menu entries. It is saved on the server, so it
  is the same in every browser you use. A photo belongs to the item's
  name rather than the one item, so a photo of cheese shows on every
  cheese in the lists you can edit, and comes back when cheese is added
  again, even after the list has been emptied. Removing it forgets it for
  that name. Everyone with access to a list sees its photos, on public
  share links too, though a link cannot add or remove them. Uploads are
  shrunk to 1280 px and saved as
  JPEG, which also strips the location a phone writes into a photo. Adding
  or removing a photo needs a connection. Thanks to rostmodern for the
  request (#49)
- A "Get the Android app" link above Settings at the bottom of the list
  sidebar, which opens the companion app's Google Play listing in a new
  tab. If you don't need it, choose "Hide this link" from its menu and it
  stays hidden in that browser
- Czech, translated on Crowdin. 149 of the 170 strings are done, the
  newest ones show in English for now

### Changed
- Deleting an item from a public share link now removes its tags and
  tells the others on the list straight away, as deleting in the app
  already did
- The gear entry under the lists is now called List settings and opens a
  page of that name, headed by the list it belongs to, with the shop areas
  as its first section. Settings that are yours rather than a list's,
  starting with Show item images, live in the Settings drawer at the
  bottom of the list sidebar, where Nextcloud apps keep them
- German, Finnish, French, Dutch and Slovak are fully translated again
  (170/170 strings each), including photos, the settings split and the
  Android link. The new strings were filled in on Crowdin, where the
  translators can still review them
- The app's capabilities now carry its version, a feature list starting
  with item-images, and the photo size limits, so the Android app can
  tell what a server supports without trying

### Fixed
- Deleting a Nextcloud account now clears up after it. Their own lists are
  deleted as if they had deleted them, so anyone they were shared with is
  told, and their shares, pins, tags and photos go too. Before this it all
  stayed in the database
- The layout now mirrors properly in right-to-left languages such as
  Arabic and Hebrew. The shop area colour bar, the spacing around item
  names and the offline notice all used fixed left and right sides

### Upgrade
- Database migration: one column is added to the items table for the
  photo key, and a new table holds the photo remembered for each item
  name. Photos themselves are kept in the app's own data folder, not in
  anyone's Files, so they take no space from a user's quota

## [1.8.0] - 2026-09-12

### Added
- Shop areas can be collapsed. Click an area's header, or tab to it and
  press Enter, to fold its items away. The arrow on the left shows whether
  it is open, and the item count stays in the header, so a folded area
  still shows how much is left in it. Your browser remembers the folded
  areas for each list, so they stay folded after a reload. Folding is your
  own view: it changes nothing for the others sharing the list. Public share
  links can fold areas too. Thanks to rubo77 for the idea (#42)
- Items can be sorted from the list's menu (the three dots). "Sort items"
  orders the open items: By area (grouped by shop area in your own drag
  order, as before), By area, A to Z (grouped, and by name inside each area),
  or A to Z (one list by name, each item still showing its area). Dragging
  works in By area only, since the other two decide the order themselves.
  "Sort checked-off items" orders the checked-off section: By area, A to Z,
  or Most recent first, so the item you just ticked is on top. By area is
  new there: before, that section kept an order that looked random. Names
  sort in your language. Your browser remembers both choices for all your
  lists, and they change nothing for the others sharing a list. Thanks to
  rubo77 for the ideas (#43, #44)
- Lists can be pinned, your own and those shared with you. Choose "Pin
  list" from a list's menu in the sidebar and it moves up into a Pinned
  section, above your other lists. The pin is yours alone: the others on a
  shared list keep their own order. It is saved on the server, so it is
  the same in every browser you use. Thanks to Shiva (shining-cat) for the
  feature (#45)

### Changed
- German, Finnish, French, Dutch and Slovak are fully translated again
  (151/151 strings each), including the new pinning, sorting and input
  help. The new strings were filled in on Crowdin, where the translators
  can still review them
- The input help's example lines are translated, with a unit each
  language's parser recognises, so the help shows what a paste in that
  language really does

## [1.7.1] - 2026-09-02

### Added
- A pasted line with a ticked checkbox (`[x] Milk`, or Markdown's `- [x] Milk`
  as written by Nextcloud Text) now imports as an item that is already checked
  off, so a checklist brought in from another app keeps which items were
  already bought. The add box help shows a ticked line among its examples.
  Thanks to rubo77 for the follow-up (#35)
- The add box explains what it understands: its placeholder now invites you
  to paste a list, and a question-mark button opens a short help panel with
  example lines shown next to the item each one produces. The examples run
  through the live parser in your language, so the help never promises
  something a paste would not do. Thanks to rubo77 for the idea and the first
  version (#39)

### Changed
- The frontend source is now linted with Nextcloud's shared ESLint rules, and
  `npm run lint` works again. Templates follow the shared layout, the two
  Nextcloud packages the app imports directly are declared as dependencies,
  and the push composable no longer logs at info level

### Upgrade
No database migration. Drop-in replacement for any 1.6.x or 1.7.0.

## [1.7.0] - 2026-08-30

### Added
- Pasted lists with markup now import cleanly: checkbox lines (`[ ]` / `[x]`),
  bracketed amounts (`[ 10 ]`), bullets (`-` `*`), and numbered lines
  (`1.` / `2)`) all parse into proper items with quantities. Thanks to rubo77
  for the format examples and for pointing out that export was missing (#35)
- "Copy list as text" in the new list actions menu: copies the outstanding
  items in the same format the add box accepts, so a list round trips through
  a chat message and back (#35)
- First automated test suite (vitest), covering the ingredient parser in
  English and German and the copy-as-text round trip

### Changed
- The Share button moved into the list actions menu in the list header
- French is now fully translated (124/124 strings), with reworked wording.
  Thanks to Enreg40 for the careful review that improved several of them
- Item names with brand capitalisation (iPhone, eBay) keep it instead of
  being force-capitalised

### Fixed
- Names with a leading digit glued to a word (7up, 3M tape, 7-Eleven) no
  longer lose the digit to the quantity field
- `2x Milk` now reads as a count of 2, instead of creating an item named
  "X Milk"; `2 x Milk` and the multiplication sign also work
- Replaced a private-API `\OC::$server` call in the push service with proper
  dependency injection, ahead of it breaking on a future Nextcloud major

### Upgrade
No database migration. Drop-in replacement for any 1.6.x.

## [1.6.2] - 2026-07-05

### Fixed
- The app name is now translatable, so the app menu entry follows your
  language. Finnish ("Ostoslista") included, other languages open on
  Crowdin (#30)

### Changed
- The Android app announcement notification strings are now translatable
  on Crowdin

### Upgrade
No database migration. Drop-in replacement for v1.6.1.

## [1.6.1] - 2026-07-03

### Fixed
- Slovak: default area names (Produce, Dairy, Bakery) and the "Area" picker
  label now display in Slovak — the translations were missing on Crowdin and
  have been added (#24)

### Changed
- App store listing now links the official website
  ([shoppinglist.otherworld.dev](https://shoppinglist.otherworld.dev/)) and the
  official Android companion app

### Upgrade
No database migration. Drop-in replacement for v1.6.0.

## [1.6.0] - 2026-07-01

### Added
- Companion Android app, available on [Google Play](https://play.google.com/store/apps/details?id=dev.otherworld.shoppinglist)
- One-time in-app notification announcing the Android app. On upgrade, existing
  users (list owners and people lists are shared with) get a dismissable
  notification linking to the Play Store. Fresh installs are not notified.

### Upgrade
No database schema change. The upgrade runs a one-off step that sends the
announcement notification; it is best-effort and never blocks the upgrade.

## [1.5.3] - 2026-06-28

### Added
- Finnish translation (interface) — thanks to ikke-t (#17)

### Upgrade
No database migration. Drop-in replacement for v1.5.2.

## [1.5.2] - 2026-06-27

### Fixed
- Default shop-area names (Produce, Dairy, …) now follow each viewer's language
  live, including on existing and shared lists. They were previously frozen in
  whatever language the list was created in, so already-translated names kept
  showing in English (#24)

### Added
- "Load keywords for my language" button in Manage Areas — adds your language's
  grocery keywords to an existing list's default areas, so items auto-sort
  correctly. Existing keywords are kept (#24)

### Upgrade
Adds a `name_key` column to shop areas (auto-migrated). Existing English-seeded
lists are matched to the built-in defaults so their names start translating;
areas you've renamed keep your custom names.

## [1.5.1] - 2026-06-26

### Added
- Slovak translation — interface, category keywords, and measurement units
- Croatian translation — category keywords and measurement units

### Fixed
- Measurement-unit packs can now be fully translated on Crowdin: the internal
  unit aliases (duplicate English words that couldn't be translated) moved into
  code, so translators see only real, translatable strings and the file reaches
  100% (#3)
- Restored the German measurement-unit pack

### Upgrade
No database migration. Drop-in replacement for v1.5.0.

## [1.5.0] - 2026-06-15

### Added
- Copy shop-area categories from another list — a "Copy categories from…" picker
  in Manage Areas merges keywords into same-name areas or creates them, so you
  don't have to set up categories on every list (#22)

## [1.4.2] - 2026-06-15

### Fixed
- Long item names with no spaces no longer overflow the row or squash sibling
  rows to one character per line — rows shrink correctly and long names wrap (#20)
- A long shop-area name on a row can no longer starve the item name to zero width
  (the area chip is capped); long area names in headers now wrap
- Same wrapping fixes applied to the public shared-list view

## [1.4.1] - 2026-06-15

### Added
- Move items between lists — a per-item "Move to list" action (#21). The item's
  shop area is re-resolved in the target list (same-name area, else keyword
  detection, else uncategorized) and it's reset to unchecked.

### Changed
- Server-side area matching folds accents/case to match the client (declares the
  `intl` dependency)

### Fixed
- The per-row shop-area label no longer squeezes a long item name — it collapses
  to just the colored dot, with the area name on hover (#20)

## [1.4.0] - 2026-06-15

### Added
- Translatable shop-area keywords — keyword sets moved into per-language packs
  (`resources/keywords/<lang>.json`), editable by translators on Crowdin and
  seeded per list in the creator's language (German included)
- Localized quantity parsing — per-language units, connector words, and decimal
  mark (`resources/parsing/<lang>.json`); German units and `0,5` decimals
- Accent- and case-insensitive item matching (Latin diacritics; preserves
  Japanese/Arabic/Hebrew scripts)
- Keyword pack validator (`npm run keywords:validate`)
- TRANSLATING.md contributor guide

### Changed
- Area auto-detection now picks the most specific (longest) matching keyword,
  so short words can't shadow specific ones
- English singular/plural niceties are gated to English; other languages keep
  their item names intact (no more wrong plurals or cross-merges)

## [1.3.3] - 2026-06-01

### Added
- Delete confirmation prompt before removing items
- Trash icon now visible on touch/mobile devices

### Fixed
- Trash icon was invisible on touch devices due to hover-only opacity

## [1.3.2] - 2026-05-31

### Added
- German translation (thanks @FadeFx!)
- French translation
- Default shop area names are now translatable (Produce, Dairy, Bakery, etc.)
- PO to Nextcloud l10n conversion script (`npm run l10n`)

## [1.3.1] - 2026-05-24

### Added
- Translatable default shop area names in POT file

## [1.3.0] - 2026-05-14

### Added
- Offline mode — data persists locally via IndexedDB so lists survive page refresh
- Offline mutation queue — check, add, edit, and delete items without network
- Automatic sync when connectivity returns with conflict handling
- Online/offline status indicator with pending change count
- Network failures during online use now queue instead of losing changes

### Changed
- Polling pauses while offline or syncing to prevent state conflicts

## [1.2.0] - 2026-05-14

### Added
- Confirmed compatibility with Nextcloud 34 (featured in NC34 release)
- Crowdin translation integration for community translations
- All user-facing strings wrapped in t() for translation support

## [1.1.1] - 2026-05-11

### Fixed
- Crowdin configuration file update

## [1.1.0] - 2026-05-10

### Added
- Public share links — share a list via URL without requiring a Nextcloud account
- Configurable permissions (read/write) for public links
- Optional password protection and expiry dates for public links
- Public list view with inline editor, area grouping, and check toggle
- Separate public Vue entry point with Nextcloud public page layout

## [1.0.8] - 2026-05-09

### Fixed
- List deletion crash on MariaDB caused by subquery parameter binding
- Favicon stuck as black due to Nextcloud theming cache

## [1.0.7] - 2026-05-08

### Added
- Smart area keyword learning — manually assigning an item to an area teaches the app for next time
- General and Pets default shop areas with keyword mappings
- Singular/plural matching — "radish" and "radishes" are recognised as the same item
- Auto-pluralization — item names pluralize when quantity goes above 1

### Fixed
- Item quantity merging not working when no quantity was provided
- Area explicit flag not passed through on item update

## [1.0.6] - 2026-05-07

### Fixed
- Removed app-dark.svg that caused black favicon in browser tabs

## [1.0.5] - 2026-05-06

### Added
- Drag-and-drop reordering within and across shop area groups
- Default item quantity to 1 when none is provided
- Ingredient auto-parsing from pasted text (e.g. "2 cups flour")
- Mobile keyboard "Send" button hint for item entry

### Fixed
- Mobile menu icon overlapping list name
- Long item names overflowing table on mobile

## [1.0.4] - 2026-05-05

### Fixed
- Increased item editor input height for better touch targets
- Area dropdown clipped by overflow — now teleported to body

### Changed
- Shop areas are now list-scoped so shared users can see and manage them

## [1.0.3] - 2026-05-04

### Added
- Shared user avatars displayed next to share button

### Fixed
- App icon not inverting in dark mode

## [1.0.0] - 2026-04-06

### Added
- Create and manage multiple shopping lists
- Share lists with Nextcloud users and groups (read/write permissions)
- Custom share dialog with user/group search and permission management
- Items grouped by color-coded shop areas (Produce, Dairy, Bakery, etc.)
- 10 default shop areas seeded on first use
- Inline editing of item name and quantity
- Ingredient parsing from pasted recipe text (e.g. "2 cups flour")
- Auto-detection of shop area from item name using configurable keyword mappings
- Duplicate item merging with quantity combination
- Check off items while shopping with collapsible checked section
- Bulk restore and bulk delete for checked items
- Configurable area keyword mappings via settings panel
- Real-time sync via Nextcloud notify_push with polling fallback
- Nextcloud 30-35 support
