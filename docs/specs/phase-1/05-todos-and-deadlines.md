# Spec 05: To-dos and deadlines

## Goal
Everyone knows what has to happen, by when, and who owns it. (Beyond the small calendar on the trip home, the calendar view and ICS feeds come in Phase 2, so the schema must support them.)

## Acceptance criteria

### To-dos
- **AC1.** Any member can create a to-do with a title (required), notes, an assignee (any member, or unassigned) and a due date.
- **AC2.** Any member can mark a to-do done or not done. Marking it done records who did it and when, and adds an entry to the activity feed.
- **AC3.** The creator, the assignee and organizers can edit or delete a to-do. Any member can take on an unassigned to-do from the trip home.
- **AC4.** The list view has these filters: Mine, All open, Done. Open to-dos are sorted by due date (no date last), and overdue to-dos are highlighted.
- **AC5.** A to-do can optionally link to an idea. Linked to-dos show on that idea's detail page. It can also link to a planning item (status block), so the trip home can say when that item looks settled.

### Deadlines and key dates (`events` table)
- **AC6.** Organizers can create, edit and delete events with a type (`trip`, `deadline`, `window`, `meeting`, `personal`), title, date, optional time, optional notes and an optional link to an idea.
- **AC7.** Any member can create, edit and delete their own `personal` events, which they own. Personal events are visible to the whole trip and show the owner. Other event types are trip-wide and organizer-only.
- **AC8.** The **Dates** page lists upcoming events in date order, grouped by month, followed by past events (collapsed).
- **AC9.** Each event shows "in N days", "today" or "N days ago", counted from today in the current timezone (see Notes).
- **AC15.** The Dates page shows each event's notes (as plain text, with line breaks) and a month calendar opening on the trip's first month, or this month if it has no dates. Trip starts and Trip ends point to the trip settings instead of being editable.
- **AC10.** Setting the trip's start and end dates on the trip settings page creates or updates the `trip`-type events for them, and clearing the dates removes them. Other `trip` events (such as the golf block) are never touched.

### Reminders (minimal for Phase 1)
- **AC11.** Once a day, a scheduled command emails each member:
  - their to-dos due in 7 days, tomorrow or today, and overdue ones on the first day overdue and every 7 days after that
  - trip `deadline` and `window` events in 7 days, tomorrow or today
  - nothing at all if there is nothing to report
- **AC12.** Members can turn reminder emails off in their profile.

### Timezones
- **AC13.** Organizers can set the planning timezone and the trip timezone on the trip settings page. Both must be valid timezone names. Changing them never changes the moment a timed event happens, only how it is shown.
- **AC14.** Displayed times always include their timezone abbreviation (for example "7:00 PM CST" or "9:30 AM BST").

## Notes
- All-day events store only `date`, a plain calendar date that is never converted. Events with a time also store `starts_at` in UTC, which is entered and displayed in the event's timezone; `date` is then the local day in that timezone, and is recalculated for timed events when the trip's dates or timezones change.
- **Event's timezone:** the trip timezone for `trip` events and for any event dated from the trip's start date to its end date; the planning timezone for everything else.
- **Current timezone:** the trip timezone while the trip is under way (start to end date, inclusive), otherwise the planning timezone. "Today" always means today in the current timezone, including for due dates, countdowns and reminders.
- Reminders go out at 08:00 in the current timezone. The scheduler runs the command hourly, and it sends only for trips where it is now 08:00.
