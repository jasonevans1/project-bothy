# Scotland 2028 Trip App: Build Plan

**Goal:** One private site where the five of us (Alex, Priya, Owen, Nina, Lucy) can see the plan, add ideas, rank them, decide what we do together and what we do apart, and keep every booking, deadline and to-do in one place.

**Working name:** *Bothy*. **URL:** `scotland.jasonevans.xyz`

## Stack
Laravel + Livewire (Flux UI) · MySQL · Laravel Cloud (Flex 512 MiB) · S3-compatible storage · magic-link, invite-only auth · PWA later · Leaflet/OSM later · Laravel notifications for mail · laravel-factory + HCF acceptance specs · local dev on ddev.

## Features
### A. Trip home
Countdown, dates, members, organizer-editable status blocks ("Golf package: under review"), a "needs your attention" panel and an activity feed. Phase 2 adds the itinerary view here.

### B. Ideas board
Anyone can add ideas. Categories: sight, activity, restaurant, tour, golf, day trip, distillery, shopping, other. Each idea has a title, link (with Open Graph import), photo, region, cost per person, duration, whether booking is required, a status (`proposed → shortlisted → planned → booked` / `passed`) and comments. Filters: category, region, status, not voted by me.

### C. Ranking and deciding
Each member scores each idea 0–3 (Skip / Happy to go along / Keen / Must do). The app shows a group score, a consensus flag, an interest matrix heatmap, and a suggested mode for each idea (together / split / undecided). Golf is the expected split: Alex and Owen. Moving an idea to planned or passed records who decided and when.

### D. Itinerary builder *(Phase 2)*
Days with morning, afternoon and evening slots and a base location. Shortlisted ideas are dragged into slots, and a slot can hold parallel tracks with their own members. Bookings fill in automatically, and the builder warns about empty days and ideas that need booking but aren't booked.

### E. Calendar, deadlines, to-dos
Events (trip, deadline, window, meeting, personal) and to-dos with an assignee and due date. Daily reminder email in Phase 1. Phase 2 adds a calendar view, a **per-member ICS feed** and a weekly digest.

### F. Travel info *(Phase 2)*
One Booking model by type: flight (with per-member passengers), hotel, vacation rental, golf package (parent) with tee times (children), car hire, train, Dublin hop, tour. Each has a confirmation code, cost and payer, a cancel-by date (which feeds the calendar), attachments and notes. **Never store passport, card or ID numbers.**

### G. Later
Cost split, packing list, map view, an offline PWA, a "Today" screen on the trip, a photo wall.

## Data model (first pass)
```
trips            id, name, slug, description?, starts_on?, ends_on?, dates_tbd_label?, timezone, planning_timezone
members          id, trip_id, user_id, role (organizer|member), color, reminders_enabled, deleted_at
users            id, name, email
invites          id, trip_id, name, email, token_hash, expires_at, accepted_at, invited_by
login_tokens     id, user_id, token_hash, expires_at, used_at
status_blocks    id, trip_id, title, status, note, position, owner_member_id?
activities       id, trip_id, member_id, type, subject_type/id, meta(json), created_at

ideas            id, trip_id, created_by, category, title, url, description, image_path,
                 region, est_cost_pp_minor, currency, duration, booking_required,
                 book_ahead_note, status, decided_by, decided_at, deleted_at
idea_votes       id, idea_id, member_id, score (0-3), note      [unique idea+member]
comments         id, idea_id, member_id, body

events           id, trip_id, created_by, owner_member_id?, type, title, date, starts_at? (UTC, timed events only),
                 notes, idea_id?, system_key? (trip_start|trip_end)   [unique trip+system_key]
todos            id, trip_id, created_by, assignee_id?, title, notes, due_on, done_at, done_by, idea_id?, status_block_id?

-- Later: members.home_airport, trips.cover_image, ideas.lat/lng
-- Phase 2
itinerary_days, itinerary_items, itinerary_item_member
bookings (parent_id, type, details json, cancel_by...), booking_member, attachments
```

## Roadmap
- **Phase 1, MVP (target ~Feb 2027):** auth and invites, trip home, ideas board, voting and matrix, to-dos and deadlines, deploy. *Done when everyone has logged in, added an idea and voted on everything.*
- **Phase 2, Decide and book (spring–summer 2027):** bookings, itinerary builder, calendar and ICS, digest. *Done when golf, hotels, Dublin and flights are all in the app and in everyone's calendar.*
- **Phase 3, Polish (late 2027 – spring 2028):** PWA/offline, map, cost split, packing list.
- **Phase 4, On the trip (summer 2028):** Today screen, photo wall.

## Decisions (defaults; revisit if needed)
1. Multi-trip-ready schema (`trip_id` everywhere) but a single-trip UX.
2. In Phase 2, only organizers add bookings. Members add ideas, votes, comments and to-dos.
3. Per-member flight passengers are supported from the start of Phase 2.
4. Cost split is deferred to Phase 3.
5. Tests run on in-memory SQLite in CI, and on ddev MySQL locally before each deploy.
