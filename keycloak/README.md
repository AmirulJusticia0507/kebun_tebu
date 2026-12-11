# Keycloak for Kebun Tebu

Keycloak is the login provider for the web application. The realm requires verified
email addresses, offers self-registration and password reset, and requires one MFA
factor at login. Users can choose an authenticator-app OTP or a Keycloak WebAuthn
passkey; users with no configured factor are required to set up OTP. OTP remains a
recovery option if the user removes a passkey. The app requests fresh authentication
on every new login and before managing security settings.

## Start with Docker Compose

Copy the `KEYCLOAK_*` settings from `.env.example` into the root `.env`, and replace
both placeholder passwords with strong unique values. Start the stack:

```powershell
$env:APP_PORT = "8082" # choose a free host port
docker compose up -d --build
```

Keycloak is published on `http://localhost:8180`; its administration console is at
`http://localhost:8180/admin/`. Sign in with `KEYCLOAK_ADMIN_USERNAME` and
`KEYCLOAK_ADMIN_PASSWORD`. The realm is `kebun-tebu` and the OIDC client is
`kebun-tebu`.

For local development, visit the app at the port used in `APP_PORT`. Use Keycloak's
registration link to create a user and verify the email. On first login, configure an
OTP authenticator. Then open **Keamanan Akun** and follow the Keycloak account link to
register this device's fingerprint/platform passkey. At login, Keycloak accepts either
configured OTP or WebAuthn as the second factor. Passkeys previously registered in
Laravel must be registered again with Keycloak.

Existing Kebun Tebu users are linked to Keycloak by their **verified email** on first
login; their current application role is retained. New registrations receive the
`field_officer` role. Users created by an administrator in Kebun Tebu should register
in Keycloak with that same verified email.

## Email and password recovery

In the Keycloak admin console, select realm `kebun-tebu` → **Realm settings** →
**Email** and configure the production SMTP host, port, sender, and credentials. Use
the **Test connection** action before relying on email verification or **Forgot
Password**. Passwords are owned by Keycloak; changing a password in the old Laravel
database has no effect.

## Production

Set `KEYCLOAK_HOSTNAME` and `KEYCLOAK_ISSUER_URL` to the HTTPS Keycloak URL reachable
by users, and set `KEYCLOAK_BACKCHANNEL_URL` to the realm URL reachable from the app
container. Keep `KEYCLOAK_BIND` private behind the HTTPS reverse proxy. In the
Keycloak client settings, replace the local redirect and post-logout URLs with the
exact HTTPS Kebun Tebu URLs. Configure SMTP before allowing user registration, and
keep the Keycloak PostgreSQL volume (`keycloak_postgres_data`) in production backups.

In the Keycloak realm's **WebAuthn Policy**, set the relying-party ID to the hostname
of the public Keycloak URL (the imported local default is `localhost`). The site must
use HTTPS in production for browser fingerprint/passkey APIs to work.

The existing Laravel passkey credentials cannot be transferred to Keycloak because
WebAuthn credentials are bound to their relying-party domain. Standalone Laravel
passkey login is disabled so it cannot bypass MFA. Users must enroll credentials
again if Keycloak WebAuthn is enabled later; the currently configured MFA factor is
an authenticator-app OTP.
