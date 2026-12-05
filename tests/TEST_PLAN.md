# SkillLink manual acceptance tests

**Test environment:** localhost, PHP 8.2+, PDO_SQLITE, separate browser profiles. Use the seeded test accounts described in `README.md`. Do not claim a test passes until you actually perform it.

| ID | Steps | Expected result | SRS requirement |
|---|---|---|---|
| T01 | Register user, log out, log back in | Password is hashed in SQLite, user session works | FR1 |
| T02 | As client, create JOB for a future day, 09:00–11:00 | JOB appears as OPEN in Browse | FR2 |
| T03 | As worker, create SLOT for a future day | SLOT appears as OPEN | FR2 |
| T04 | Filter Browse by JOB, SLOT, and category | Only matching OPEN posts display | FR3 |
| T05 | Edit your OPEN post before requests | Details updated | FR3 |
| T06 | Have another account request post, then attempt edit | Owner edit rejected | FR3 |
| T07 | Owner cancels OPEN post with pending request | Post CANCELLED; pending request REJECTED | FR3 |
| T08 | Request another user's OPEN post | Request saved as PENDING; post stays OPEN | FR4 |
| T09 | Same user submits second request / owner requests self | Both prevented | FR4 |
| T10 | Have two different users request same OPEN JOB; owner accepts one | Exactly one CONFIRMED booking; post BOOKED; accepted request ACCEPTED; other REJECTED | FR5 |
| T11 | Attempt to accept request on the now-BOOKED post | Cannot create another booking | FR5 |
| T12 | Worker has CONFIRMED 09:00–11:00; on second JOB same date 10:00–12:00, different owner tries to accept same worker | Second acceptance blocked; second post stays OPEN | FR5 |
| T13 | Same worker request accepted on different JOB 11:00–12:00 | Back-to-back allowed | FR5 |
| T14 | Worker owns SLOT; client requests it; worker accepts | Booking correctly assigns SLOT owner as worker and requester as client | FR5 |
| T15 | Unaccepted requester or unrelated signed-in account guesses `messages.php?booking_id=N` | 403 forbidden, no messages visible | FR6 |
| T16 | Accepted client/worker send messages; refresh | Messages persist and are ordered | FR6 |
| T17 | Submit an empty or >500-char message | Server rejects | FR6 |
| T18 | Owner marks confirmed booking completed | Post and booking COMPLETED, messages still allowed, post never reopens | FR7 |
| T19 | Reopen browser or restart PHP server and log in | Existing records still visible | Reliability |
| T20 | Visit admin.php as normal user then as admin | Normal user 403; admin can read overview | FR8 |
| T21 | Remove hidden CSRF value and submit POST in developer tools | Server rejects with 403 | Security |
| T22 | Put `<script>alert(1)</script>` in allowed text entry | Rendered as text, not executed | Security |
| T23 | Create/seed 50 posts; manually measure 10 Browse loads | At least 9/10 under 5 seconds; record observed timings | Performance |
| T24 | Set browser to width around 375 px | Forms, menus and main features stay usable | Usability |

## Booking conflict test setup (important)

1. Register or use **Client 1**, **Worker 1**, and **Client 2** (three distinct accounts). The pre-seeded accounts have names, but remember any account can act in either role.
2. Client 1 creates a JOB for tomorrow, **09:00–11:00**. Worker 1 requests it. Client 1 accepts. Confirm the first booking.
3. Client 2 posts another JOB for tomorrow, **10:00–12:00**. Worker 1 requests it. Client 2 attempts to accept. **Expected: overlap error, no second booking.**
4. Client 2 creates a third JOB for tomorrow, **11:00–12:00**. Worker 1 requests it. Client 2 accepts. **Expected: accepted (back-to-back allowed).**
5. Test a SLOT: Worker 1 creates a future-day SLOT without conflict; Client 1 requests; Worker 1 accepts. Both get the booking message link.

## Demo sequence (4–6 minutes)

Start with the Browse page → log in as a client → create a JOB → switch to worker profile → apply → return to client → accept → show BOOKED and rejected requests → open My Bookings → send message → refresh the other browser → mark completed → show admin dashboard.

**Note:** The PHP built-in development server is suitable for single-machine demos. For a true simultaneous-acceptance concurrency test, use a multi-worker test server or automated requests; the SQLite `BEGIN IMMEDIATE` transaction is designed to serialize competing writes.
