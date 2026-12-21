# Spec 01: Magic-link auth and invites

## Goal
Only invited people can get in, and nobody needs a password.

## Acceptance criteria

### Invites
- **AC1.** Given I am an organizer, when I invite a name and email address, then a pending invite is created for the trip and an invite email is sent with a signed link that expires after 7 days.
- **AC2.** Given an invite link is valid, when the invitee opens it and taps **Continue**, then a user is created (or an existing one is found by email), they are added to the trip as a `member`, they are logged in, and the invite is marked accepted.
- **AC3.** Given an invite link has expired, been used already or been tampered with, when it is opened, then the person sees a friendly "This invite link isn't valid, so ask the organizer to resend it" page and is not logged in.
- **AC4.** Given I am a member (not an organizer), when I try to invite someone, then I get a 403 and no invite is created.
- **AC5.** Given an invite is pending, when an organizer resends it, then a new link is emailed and the old link stops working.
- **AC6.** Given the email is already a member of the trip, when an organizer invites it again, then a validation error says so. (A removed member can be invited again; see AC14.)
- **AC15.** Given an invite is pending, when an organizer revokes it, then its link stops working.

### Login
- **AC7.** Given I am a user on at least one trip, when I enter my email on the login page, then a single-use login link is emailed that expires in 15 minutes.
- **AC8.** Given I enter an email that isn't a user, when I submit the form, then I see the same "Check your email" message (no account enumeration) and no email is sent.
- **AC9.** Given a valid login link, when I open it and tap **Continue**, then I am logged in with a "remember me" session (30 days) and taken to the trip home (or the trip picker, see spec 02 AC1).
- **AC10.** Given a login link that is expired or already used, when I open it, then I see an "invalid link" page with a button to request a new one.
- **AC11.** Login link requests are rate-limited to 5 per email per 15 minutes.
- **AC12.** There is no registration route and no password field anywhere.

### Members
- **AC13.** Each member has a display name and a color (picked from a fixed palette of 8). Members can edit their own name and color. New members get an unused color automatically; duplicates are allowed.
- **AC14.** An organizer can remove a member. That member then loses access to the trip immediately (any request returns 403). Their ideas and comments stay under their name, their votes stop counting, and their open to-dos become unassigned. An organizer can't remove themselves. Accepting a new invite restores the membership and its votes, but not the to-do assignments.

## Notes
- Opening an invite or login link (GET) never uses it up. Only the **Continue** button (POST) does, so email scanners that pre-open links can't burn them.
- The display name is `users.name`.
- Use `URL::temporarySignedRoute` plus a stored hashed token for single use. No package is needed.
- Seed Jason as the organizer (see `docs/seed-data.md`).
