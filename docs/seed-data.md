# Seed data

Use these in `DatabaseSeeder` for local dev, and in a separate idempotent `ProductionTripSeeder` for the first deploy. In production, seed only Alex (email from an env var); he sends the other invites from the app. In dev, create all five as users so voting can be tested.

## Trip
- Name: **Scotland 2028**
- Description: Golf in St Andrews, time in Edinburgh, and maybe a short Dublin leg.
- Trip timezone: `Europe/London`
- Planning timezone: `America/Chicago` (US Central)
- Dates: not set yet (summer 2028, about 9–10 days). Golf block is Mon Aug 14 – Fri Aug 18, 2028.

## Members
| Name | Role | Golfs |
|---|---|---|
| Alex | organizer | yes |
| Priya | member | no |
| Owen | member | yes |
| Nina | member | no |
| Lucy | member | no |

(Use placeholder emails in dev, such as `priya@example.test`. Alex enters the real emails when he sends invites.)

## Status blocks
| Title | Status | Note |
|---|---|---|
| Golf package (East Sands Golf Co) | under review | Proposal received Nov 18, 2026 |
| Trip dates | in progress | Golf block Aug 14–18, 2028 |
| Edinburgh hotel | not started | Booked separately from golf |
| Dublin leg | not started | 1–2 days, no golf; still deciding |
| Flights | not started | |
| Travel insurance | in progress | Researching |

## Events
| Type | Date | Title |
|---|---|---|
| window | 2027-10-04 | Old Course advance reservations open (approx. – verify) |
| deadline | 2027-08-12 | Book Kingsbarns tee time if not in package (approx. 9–12 months out – verify) |
| trip | 2028-08-14 | St Andrews golf block starts |
| trip | 2028-08-18 | Final round: Kingsbarns, then transfer to Edinburgh |

## To-dos
- Review East Sands proposal and send questions (Alex)
- Confirm final trip dates (Alex)
- Share golf course list with Owen (Alex)
- Check passport expiry date (dev: one per member; production: not seeded, Alex adds them once people have joined)
- Decide on the Dublin leg (unassigned)

## Ideas (dev only, for exercising the board and matrix)
Golf: Old Course, Kingsbarns. Sights: Edinburgh Castle, Arthur's Seat, St Andrews Cathedral ruins. Distillery: a Fife distillery tour. Restaurant: a St Andrews seafood dinner. Day trip: Fife coastal villages. Dublin: Guinness Storehouse, Trinity College / Book of Kells.

In dev, also seed votes that produce one `together` idea (Edinburgh Castle), two `split` ideas (Old Course and Kingsbarns: Alex and Owen score 3, the others 0) and a few `undecided` ones.
