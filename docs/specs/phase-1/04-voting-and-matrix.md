# Spec 04: Voting and the interest matrix

## Goal
Each person rates each idea, and the group can see what to do together and what to split.

## Scoring
| Score | Label | Emoji |
|---|---|---|
| 3 | Must do | ⭐ |
| 2 | Keen | 👍 |
| 1 | Happy to go along | 🤷 |
| 0 | Skip it | 👎 |

## Acceptance criteria

### Voting
- **AC1.** Given I am a member, when I tap a score on an idea, then my vote is saved (one per idea per member) and the group score updates without a page reload.
- **AC2.** Tapping a different score changes my vote, and tapping my current score again clears it, along with its note.
- **AC3.** I can add an optional short note (max 140 chars) to my vote.
- **AC4.** I cannot vote on ideas with status `passed` or on another trip's ideas (403).

### Calculations (unit-tested class, e.g. `IdeaScore`)
- **AC5.** **Group score** = the sum of all votes on the idea.
- **AC6.** **Votes in** = the number of members who voted, out of the total members. Only active members count: pending invites and removed members (and their votes) are excluded everywhere.
- **AC7.** **Consensus** = every member has voted and nobody scored 0.
- **AC8.** **Suggested mode:**
  - `undecided` until every member has voted, whatever the scores so far. The rules below apply only once all votes are in.
  - `together` when at least (members − 1) members, and never fewer than 2, scored 2 or more
  - `split` when 2 to (members − 2) members scored 2 or more, and at least one member scored 0
  - `undecided` otherwise
  - With 5 members, that means together = 4 or more keen; split = 2–3 keen plus at least one Skip.
- **AC9.** For a `split` idea, the "interested group" is the members who scored 2 or more.

### Interest matrix page
- **AC10.** The page shows a grid with ideas as rows and members as columns. Each cell is colored by score (0–3, plus a distinct "not voted" state) and shows the emoji.
- **AC11.** Extra columns: group score, a consensus badge, and the suggested mode (together / split / undecided).
- **AC12.** The matrix can be filtered by category, region and status, and sorted by group score.
- **AC13.** On mobile the member columns stay readable, using initials in the header and a sticky first column.
- **AC14.** A **"Split ideas"** section lists split ideas, grouped by their interested group (for example "Jason + Matt: 3 ideas"). This is where golf rounds will show up.
