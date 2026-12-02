# Identity and Access rollout

Flutter uses Sanctum bearer tokens. React uses a same-origin Laravel web session. Roles on pharmacy memberships determine branch access. Email signup still creates a customer account. Verification status appears under Account Security in Flutter and on the React dashboard.

## Account recovery and verification

- The sign-in forms request a Laravel password reset link by email. An expired or used link requires a fresh request. Changing the password revokes existing bearer tokens and invalidates browser sessions on their next protected request.
- The signed email link opens a confirmation form. The confirmation expires after one hour. Existing email/password sign-in remains available while users verify their addresses.
- An assigned owner can email a 48-hour manager or staff invitation from the React team screen. A recipient without an account creates their password through the invitation. An existing account must have a verified email. The selected role applies only to that branch. Sending a replacement invalidates the previous link.
- The team screen exposes assignment, removal, invitation, acceptance, suspension, and reactivation history to each branch owner and to developers. The audit records changes from the shared actions used by both API versions and the Blade dashboard.

## Deployment

1. Apply Laravel migrations after setting the deployment database. The two Stage I migrations add pharmacy invitations and team history, then add a unique verified phone and pending challenge fields.
2. Serve React and Laravel on the same HTTPS origin. Route `/api`, `/sanctum`, `/dashboard/session`, `/reset-password`, `/verify-email`, and `/staff-invitations` to Laravel. If you also serve the legacy Blade login, route `/account-recovery` to Laravel. Set `APP_URL` to the public HTTPS origin, `SANCTUM_STATEFUL_DOMAINS` to its host and port when applicable, and `SESSION_SECURE_COOKIE=true`. Keep the session cookie HttpOnly and SameSite Lax. When terminating TLS at a reverse proxy, configure Laravel to trust the deployment proxy so URL signature verification sees HTTPS.
3. Configure a mail transport for password recovery, verification and invitations. The default `log` mailer is for local testing because it records one-time links in the Laravel log.
4. To enable phone verification, configure `TWILIO_VERIFY_SERVICE`, `TWILIO_VERIFY_API_KEY`, and `TWILIO_VERIFY_API_SECRET`. Build Flutter with `--dart-define=ENABLE_PHONE_VERIFICATION=true`. A user with a verified email enters their current password and verifies an Egyptian mobile number before using the number with their password to sign in. See [Twilio Verify](https://www.twilio.com/docs/verify/api).

## Staging acceptance

- Sign in over HTTPS. Confirm the dashboard's cookie has the Secure and HttpOnly attributes and that state-changing requests reject missing CSRF protection.
- From both sign-in screens, request recovery using an account and mailbox created for staging. Complete the link and confirm that the previous sessions end. Request and confirm email verification from the same mailbox.
- Sign in as a branch owner, invite a staging email, accept the link, and confirm that the new staff account only sees the invited branch. Remove the membership and review the audit history.
- If SMS is enabled, use a test recipient to confirm provider delivery and check that an invalid or expired code fails. Validate sign-in with the verified number and password.
