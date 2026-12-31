# Spec 02: Trip home

## Goal
Opening the app shows where the trip stands at a glance.

## Acceptance criteria
- **AC1.** Given I belong to exactly one trip, when I log in, then I land on that trip's home. Given I belong to several, I see a trip picker.
- **AC2.** The home shows the trip name, its description (when set), the date range (or the trip's `dates_tbd_label`, e.g. "Summer 2028, dates TBD", if no dates are set), and a countdown in days when a start date is set.
- **AC3.** The home shows a **Members** button with a count. Tapping it opens a panel listing members with their name, color dot and role.
- **AC4.** Under a "Planning status" heading that explains them, the home shows **status blocks**: short organizer-editable cards with a title, a status (`Not started`, `In progress`, `Under review`, `Done`; each with its own badge color) and a one-line note. Examples: "Golf package: Under review", "Flights: Not started". `Done` blocks are hidden by default; any member can turn on **Show done (N)** to see them, which changes only their own view.
- **AC5.** Only organizers can add, edit, reorder or delete status blocks. Tapping a status opens the edit form in a modal; **Add planning item** opens the same modal, empty. Each block has move up and move down buttons for organizers; a move swaps with the nearest block on screen, so hidden `Done` blocks keep their places.
- **AC6.** The top of the home shows a **"Needs your attention"** button for the logged-in member, with a count of everything listed below. Tapping it opens a panel with:
  - the number of ideas they haven't voted on yet (not counting `passed`), linking to the ideas board filtered to "not voted by me"
  - open to-dos assigned to them that are overdue or due in the next 14 days
  - trip `deadline` and `window` events in the next 30 days
- **AC7.** The home shows an **activity feed** of the latest 20 events: idea added, idea status changed, member joined, to-do completed, deadline added (`deadline` events only). Each entry shows who did it and when, as relative time.
- **AC8.** A member of trip A gets a 403 when they open trip B's home.
- **AC9.** The page is usable at 375px width with no horizontal scrolling.
- **AC10.** Trip URLs use a readable identifier made from the trip name (`/trips/scotland-2028`), never the database ID. It is unique and doesn't change when the trip is renamed.
