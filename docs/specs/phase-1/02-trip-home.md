# Spec 02: Trip home

## Goal
Opening the app shows where the trip stands at a glance.

## Acceptance criteria
- **AC1.** Given I belong to exactly one trip, when I log in, then I land on that trip's home. Given I belong to several, I see a trip picker.
- **AC2.** The home shows the trip name, its description (when set), the date range (or the trip's `dates_tbd_label`, e.g. "Summer 2028, dates TBD", if no dates are set), and a countdown in days when a start date is set.
- **AC3.** The home lists the members with their name and color dot, marking the organizers. Organizers get an **Invite someone** link to the members page.
- **AC4.** Under a "Planning status" heading that explains them, the home shows **status blocks**: one list of organizer-editable rows with a title, a status (`Not started`, `In progress`, `Under review`, `Done`; each with its own badge color), an optional owner (any member, else "Unassigned") and a one-line note. Above the list, a bar and a summary ("1 of 6 done") count every block. `Done` blocks are hidden by default; any member can turn on **Show done (N)** to see them, which changes only their own view.
- **AC5.** Only organizers can add, edit, reorder or delete status blocks. Tapping a status opens the edit form in a modal; **Add planning item** opens the same modal, empty. Organizers reorder by dragging a block's handle, or with **Move up** and **Move down** in its "…" menu; hidden `Done` blocks keep their places. Removing a member clears them as owner of blocks that aren't done.
- **AC6.** The home starts with **"Needs your attention"** for the logged-in member, listing the things below with a count of the rows:
  - the number of ideas they haven't voted on yet (not counting `passed`), linking to the ideas board filtered to "not voted by me"
  - for organizers, status blocks that aren't done but whose linked to-dos all are, with **Mark done**
  - open to-dos assigned to them (**Mark done**) or to nobody (**Assign to me**) that are overdue, due in the next 14 days or undated
  - trip `deadline` and `window` events in the next 30 days
- **AC7.** The home shows an **activity feed** of the latest 20 events: idea added, idea status changed, member joined, to-do completed, deadline added (`deadline` events only). Each entry shows who did it and when, as relative time.
- **AC8.** A member of trip A gets a 403 when they open trip B's home.
- **AC9.** The page is usable at 375px width with no horizontal scrolling.
- **AC10.** Trip URLs use a readable identifier made from the trip name (`/trips/scotland-2028`), never the database ID. It is unique and doesn't change when the trip is renamed.
- **AC11.** The home shows a one-month **calendar** of the trip's dates, opening on the month the trip starts (this month if it has no dates or has started). Trip days are shaded, days with events are marked and listed below, and the next `deadline` is shown whatever the month.
