# Seed data

Use these in `DatabaseSeeder` for local dev, and in a separate idempotent `ProductionTripSeeder` for the first deploy. In production, seed only Jason (email from an env var); he sends the other invites from the app. In dev, create all five as users so voting can be tested.

## Trip
- Name: **Scotland 2028**
- Trip timezone: `Europe/London`
- Planning timezone: `America/Chicago` (US Central)
- Dates: not set yet (summer 2028, about 9–10 days). Golf block is Mon Jul 17 – Fri Jul 21, 2028.

## Members
| Name | Role | Golfs |
|---|---|---|
| Jason | organizer | yes |
| Tamara | member | no |
| Matt | member | yes |
| Sarah | member | no |
| Megan | member | no |

(Use placeholder emails in dev, such as `tamara@example.test`. Jason enters the real emails when he sends invites.)

## Status blocks
| Title | Status | Note |
|---|---|---|
| Golf package (East Sands Golf Co) | under review | Proposal received Dec 9, 2026 |
| Trip dates | in progress | Golf block Jul 17–21, 2028 |
| Edinburgh hotel | not started | Booked separately from golf |
| Dublin leg | not started | 1–2 days, no golf; still deciding |
| Flights | not started | |
| Travel insurance | in progress | Researching |

## Events
| Type | Date | Title |
|---|---|---|
| window | 2027-09-01 | Old Course advance reservations open (approx. – verify) |
| deadline | 2027-07-15 | Book Kingsbarns tee time if not in package (approx. 9–12 months out – verify) |
| trip | 2028-07-17 | St Andrews golf block starts |
| trip | 2028-07-21 | Final round: Kingsbarns, then transfer to Edinburgh |

## To-dos
- Review East Sands proposal and send questions (Jason)
- Confirm final trip dates (Jason)
- Share golf course list with Matt (Jason)
- Check passport expiry date (dev: one per member; production: not seeded, Jason adds them once people have joined)
- Decide on the Dublin leg (unassigned)

## Ideas (dev only, for exercising the board and matrix)
Golf: Old Course, Kingsbarns. Sights: Edinburgh Castle, Arthur's Seat, St Andrews Cathedral ruins. Distillery: a Fife distillery tour. Restaurant: a St Andrews seafood dinner. Day trip: Fife coastal villages. Dublin: Guinness Storehouse, Trinity College / Book of Kells.

In dev, also seed votes that produce one `together` idea (Edinburgh Castle), two `split` ideas (Old Course and Kingsbarns: Jason and Matt score 3, the others 0) and a few `undecided` ones.
