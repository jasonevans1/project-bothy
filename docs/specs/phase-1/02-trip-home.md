# Spec 02: Trip home

## Goal
Opening the app shows where the trip stands at a glance.

## Acceptance criteria
- **AC1.** Given I belong to exactly one trip, when I log in, then I land on that trip's home. Given I belong to several, I see a trip picker.
- **AC2.** The home shows the trip name, the date range (or the trip's `dates_tbd_label`, e.g. "Summer 2028, dates TBD", if no dates are set), and a countdown in days when a start date is set.
- **AC3.** The home lists members with their name, color dot and role.
- **AC4.** The home shows **status blocks**: short organizer-editable cards with a title, a status (`not started`, `in progress`, `under review`, `done`) and a one-line note. Examples: "Golf package: under review", "Flights: not started".
- **AC5.** Only organizers can add, edit, reorder or delete status blocks.
- **AC6.** The top of the home shows a **"Needs your attention"** button for the logged-in member, with a count of everything listed below. Tapping it opens a panel with:
  - the number of ideas they haven't voted on yet (not counting `passed`), linking to the ideas board filtered to "not voted by me"
  - open to-dos assigned to them that are overdue or due in the next 14 days
  - trip `deadline` and `window` events in the next 30 days
- **AC7.** The home shows an **activity feed** of the latest 20 events: idea added, idea status changed, member joined, to-do completed, deadline added (`deadline` events only). Each entry shows who did it and when, as relative time.
- **AC8.** A member of trip A gets a 403 when they open trip B's home.
- **AC9.** The page is usable at 375px width with no horizontal scrolling.
