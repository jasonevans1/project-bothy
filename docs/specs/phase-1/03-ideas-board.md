# Spec 03: Ideas board

## Goal
Anyone on the trip can add places, things to do, restaurants, tours and golf, and discuss them.

## Acceptance criteria

### Create, edit, delete
- **AC1.** Given I am a member, when I add an idea with a title and category, then it is saved with status `proposed`, recorded as created by me, and appears on the board.
- **AC2.** The category is required and must be one of: sight, activity, restaurant, tour, golf, day_trip, distillery, shopping, other.
- **AC3.** Optional fields: url, description, region (free text with suggestions from regions already used on the trip), estimated cost per person (amount + currency), duration (`1-2 hours`, `half day`, `full day`, `evening`), booking required (bool), book-ahead note, and one photo (jpg/png/webp, max 5 MB).
- **AC4.** I can edit and delete ideas I created. Organizers can edit and delete any idea. Other members get a 403.
- **AC5.** Deleting an idea soft-deletes it, and its votes and comments are hidden with it.

### Link preview
- **AC6.** Given I paste a URL when adding an idea, when I tab out of the field, then the app fetches the page's Open Graph title, description and image and pre-fills any empty fields. Failures are silent and the fields stay editable. The fetch times out after 5 seconds and refuses private or internal addresses, including through redirects. The image is copied to our storage when the idea is saved.

### Status
- **AC7.** Organizers can change an idea's status to proposed, shortlisted, planned, booked or passed. Changing it to `planned` or `passed` records `decided_by` and `decided_at`. Any status can change to any other. Moving straight to `booked` also records the decision if there isn't one, and moving back to `proposed` or `shortlisted` clears it.
- **AC8.** Status changes appear in the activity feed.

### Browsing
- **AC9.** The board shows cards with photo, title, category icon, region, cost per person, the group score and my own vote.
- **AC10.** Filters (combinable): category, region, status, "not voted by me". Status defaults to everything except `passed`.
- **AC11.** Sort options: group score (default, high to low), newest, title.
- **AC12.** The idea detail page shows all fields, the votes per member (name, color, score, optional note) and a comment thread.

### Comments
- **AC13.** Members can comment on an idea, and edit or delete their own comments. Organizers can delete any comment. Comments show the author and relative time.
