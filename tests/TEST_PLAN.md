# SkillLink verification checklist

This upgrade adds **no seeded accounts or listings**. Tests create disposable records only in a temporary database and clean up afterwards. Never run tests against the deployed database.

## Automated tests

On an environment with PHP 8.1+, `pdo_sqlite` and `openssl`:

```sh
php -l public/register.php
php tests/test-workflows.php
```

The test checks password validation, case-insensitive email uniqueness, booking creation, automatic rejection, worker schedule conflicts, admin hide/restore logging, unbookability of hidden posts and verification token expiry/reuse. Also run `php scripts/check-environment.php` before live deployment.

## Live browser acceptance tests — required before claiming full deployment

1. Load the HTTPS public URL in mobile and desktop browsers; check navigation at about 375px width.
2. Register with a **new real mailbox**. Try a weak password (must reject), then a strong one.
3. Verify the inbox email arrives and opens a valid **HTTPS** link to the public site.
4. Attempt to log in before clicking: must be blocked. Click link; then log in successfully.
5. Try to register again with the same email in a different case: must reject.
6. Resend verification; test delay/rate limits. Expired or reused links must be rejected.
7. Test Forgot Password; update password; previous session should be invalidated.
8. As Member A create a JOB. As Member B apply. As Member A accept.
9. As Member C apply to the same post first if available; acceptance must automatically reject the other pending request.
10. Confirm a worker cannot have two overlapping CONFIRMED bookings on the same date.
11. Members A and B can exchange <=500-character messages after confirmation; uninvited Member C cannot view them.
12. Post owners can edit only OPEN posts before requests exist, and cancel an OPEN post.
13. A verified admin can view users/posts/bookings, hide a post with a reason and restore it. The hidden post disappears from browsing and cannot accept new requests. Prior confirmed bookings remain accessible.
14. Log out, log in, reload and ensure all records persist; repeat after web host or PHP restart.
15. Start from fresh DB: marketplace empty; no example profiles, listings or passwords.
16. Test 50 posts **in a separate disposable test database** and measure listing response under 5 seconds in 9/10 trials; this is a nonfunctional SRS requirement.

The email and hosting tests **cannot be completed without real hosting and SMTP credentials**. Do not report those tests as passed until verified.
