# SkillLink SRS / Milestone 3 traceability

This matrix maps the uploaded October 15, 2026 Milestone 2 functional requirements and Milestone 3 use-case diagram to delivered code. It is **implementation mapping**, not proof of live hosting tests.

| Requirement | Implementation | Validation |
|---|---|---|
| FR1: Account, hashed password, login/logout, both member actions | `register.php`, `login.php`, `logout.php`, `src/auth.php`; PHP password hashing, session cookies, email verification | `tests/test-workflows.php` checks password policy + email uniqueness; browser login/verification pending |
| FR2: JOB or SLOT one-time posts | `post-create.php`, `post-edit.php`, `src/helpers.php::validate_post` | Manual posting of date, start/end, locality, category, description |
| FR3: OPEN discovery, category/type filters, edit only before requests, cancel OPEN | `index.php`, `post-view.php`, `post-edit.php`, `post-cancel.php` | Manual filters/owner permissions |
| FR4: At most one requester entry per post and owner review | `post-view.php`, `requests.php`, `request-action.php`; database uniqueness | Manual multi-user requests |
| FR5: CONFIRMED booking, BOOKED post, reject competitors, prevent worker overlap | `src/booking.php`, SQLite transaction, `bookings` unique constraints | `tests/test-workflows.php` isolated concurrency rules; two-browser race test needed |
| FR6: Booking-only messages, max 500 characters, page-refresh delivery | `messages.php` and `messages` SQLite table | Manual participant/nonparticipant access test |
| FR7: My statuses, owner marks completed, no automatic reopening | `my-posts.php`, `my-requests.php`, `my-bookings.php`, `booking-complete.php` | Manual member workflow |
| FR8: Restricted admin user/posts/bookings overview | `admin.php`, `src/auth.php::require_admin` | Manual admin login and access denial |
| Milestone 3: Admin hides inappropriate post | `admin.php`, `admin-moderate.php`, `src/moderation.php`, `moderation_logs`, `posts.is_hidden`; hidden posts excluded from public display and booking | `tests/test-workflows.php` hide/restore and booking block |
| Milestone 3: Manage profile | `profile.php` | Manual edit and re-login |
| Approved extension: Real email verification | `src/accounts.php`, `src/mailer.php`, `verify-email.php`, `verification-pending.php`, SMTP | **Requires live configured SMTP test** |
| Approved extension: Password reset and password strength indicator | `forgot-password.php`, `reset-password.php`, `assets/app.js` | Manual mail + reset test |
| Approved extension: Public deployment | `public/`, `composer.json`, `.env.example`, `DEPLOYMENT_GUIDE.md`, `scripts/check-environment.php` | **Requires public host and HTTPS test** |
| Approved extension: No demo seeding | No `scripts/seed.php`, schema initialization creates no users/posts | SQLite schema review and fresh-host check |

**Deliberately excluded according to Milestone 2 Scope:** payment gateway, live chat, ratings/reviews, native mobile app, GPS tracking, recurring appointments, high-volume production uptime guarantees. Milestone 1 describes a broad future vision; Milestone 2 is the concrete prototype scope.
