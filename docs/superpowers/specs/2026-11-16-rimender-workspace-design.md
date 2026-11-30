# Rimender workspace and schedule CRUD design

## Intent

Rimender will become a focused personal-workspace application. The signed-in area will no longer combine every function in one long page. It will provide a dashboard for orientation and a dedicated, database-backed schedule workflow so a user can create, review, edit, and delete reminders reliably.

## Goals

- Replace the current hash-link header navigation with a persistent sidebar on desktop and a usable compact navigation state on mobile.
- Create distinct pages for Beranda, Jadwal, Catatan, and Dokumen, with only the Jadwal CRUD implemented in this change.
- Persist schedule reminders in the Laravel database, scoped to the signed-in user.
- Provide schedule index, create, edit, and delete operations with server validation and clear success or error feedback.
- Make the schedule index a readable table with empty, loading, and error states where applicable.

## Non-goals

- Browser notifications, recurring schedules, shared schedules, and calendar synchronization are not included.
- Catatan and Dokumen will receive dedicated destination pages and navigation entries, but their existing browser-local CRUD will not be migrated in this change.
- No new product imagery, logo, metrics, testimonials, or fabricated content will be introduced.

## Chosen approach

### 1. Database-backed Laravel CRUD, selected

A `Schedule` model and migration will store `user_id`, title, scheduled time, and timestamps. Authenticated named routes will serve Inertia pages for the schedule index, create form, and edit form; store, update, and delete actions will use a controller and request validation. This makes reminders durable and permits normal Laravel authorization boundaries.

### 2. Browser-local storage

Rejected because it does not meet the requested CRUD workflow and data is tied to a single browser.

### 3. Dashboard redesign only

Rejected because it would defer the central scheduling task and require a second redesign to accommodate CRUD.

## Information architecture

```text
Workspace
|- Beranda          /dashboard
|- Jadwal           /schedules
|  |- Tambah        /schedules/create
|  `- Ubah          /schedules/{schedule}/edit
|- Catatan          /notes
|- Dokumen          /documents
`- Profil           /profile
```

Beranda summarizes the signed-in user's next reminders and directs them to the schedule list. Jadwal is the operational page: a clear "Buat jadwal" action, table, and per-row actions. Catatan and Dokumen are intentionally honest placeholders for now, labelled as in preparation rather than pretending to provide data.

## Schedule behavior

- A reminder has a required activity title and a required local date and time.
- The title is limited to 255 characters. The scheduled time must be a valid date after the current time when creating, with existing past reminders still editable.
- The index is ordered by soonest schedule first and shows title, date/time, and actions.
- Users can access only their own reminders. Unknown or another user's schedule returns the appropriate Laravel response.
- Create, update, and delete redirect to the schedule index with accessible success feedback.
- An empty schedule table explains that no reminders exist and provides the action to add the first one.

## UI direction

Reading this as: a personal productivity workspace for Indonesian users, in a confident dark green and warm lime visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

- **Color:** dark green anchors long work sessions and provides contrast; lime is reserved for the active destination and primary action; warm yellow only identifies saved or scheduled status. Purpose: make the current action obvious without giving every element equal emphasis.
- **Layout:** the sidebar persists on desktop for fast movement among work areas. The content region holds one primary task per page. Purpose: navigation is separate from the page's work, rather than competing with it in a header.
- **Typography and spacing:** existing DM Sans remains for continuity and compact readability. Dense data uses a table, while forms use a single calm column. Purpose: scan schedules quickly and make editing unambiguous.
- **Cards:** the dashboard uses only a small number of structurally different summaries. The schedule page uses a table instead of a card grid. Purpose: match each composition to its task.
- **Motion:** hover and focus feedback only, respecting reduced-motion preferences. Purpose: signal interactivity without distracting from dates and tasks.
- **Identity motif:** a clipped lime corner/edge is used only on the active navigation item and primary schedule action. Purpose: repeat a Rimender-specific directional cue without decorating every surface.

## Responsive and accessibility behavior

- On mobile, the sidebar becomes a labelled menu trigger and an overlay panel that closes with Escape; its links retain 44px minimum targets.
- The current route is indicated through text weight and shape in addition to color, using `aria-current="page"`.
- Inputs have persistent visible labels, validation messages, and clear focus styles.
- Table columns collapse into labelled row details on narrow displays so there is no horizontal overflow.
- Empty states and flash errors are expressed in text, never only with color.

## Files and components expected

- Laravel migration, model, controller, request classes, routes, and feature tests for schedules.
- Shared authenticated workspace layout with sidebar navigation and responsive mobile menu.
- New Inertia pages for dashboard, schedules index, create schedule, edit schedule, plus honest placeholder pages for notes and documents.
- Scoped CSS following the existing Rimender workspace design system.

## Open implementation calls

- Schedules will use a single `scheduled_for` datetime field. The user-facing timezone needs a product-owner decision: the app currently defaults to UTC, while the user may expect WIB (`Asia/Jakarta`). The existing app does not define recurring reminders or notification delivery.
- The existing Catatan and Dokumen browser-local functions need a product-owner decision: preserve them on their own new pages, or replace them with honest “sedang disiapkan” pages in this scope.
- Beranda will show the next five reminders; the complete list remains on Jadwal.
- Deletion will use the browser's native confirmation step, avoiding accidental removal without adding a custom modal system.
