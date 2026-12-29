# JamilX Google Drive

Google Drive is a native JamilX sub-framework under `scripts/google-drive/`.
The root bootstrap discovers `google-drive.php` automatically. Loading the
entry point does not initiate authentication, make network requests, or access
the database.

## Two isolated providers

- **User Drive**: each JamilX user authorizes their own Google account through
  OAuth with the broad `https://www.googleapis.com/auth/drive` scope.
- **JamilX Platform Drive**: authenticates as a Google service account using
  its dedicated JSON credentials.

Credentials are never shared between these providers. A service account has
its own Drive identity; it does not automatically access a human operator's
personal My Drive. A folder owned by another account must be explicitly shared
with the service-account email. Workspace domain-wide delegation is not
enabled or assumed.

## Phase 2 authentication API

The host application supplies its authenticated user's ID and an active
MySQLi connection:

```php
$oauth = $JamilXGoogleDrive->userOAuth($mysqli);

// Start the redirect from an authenticated, CSRF-protected application route.
$authorizationUrl = $oauth->createAuthorizationUrl($currentUserId);

// In the registered callback route, after verifying the same logged-in user:
$result = $oauth->completeAuthorization($currentUserId, $_GET);

// Retrieve a valid access token (refreshes it when necessary).
$accessToken = $oauth->getAccessToken($currentUserId);

// Disconnect and revoke the Google grant where possible.
$oauth->disconnect($currentUserId);

// Platform service-account authentication:
$platformAuth = $JamilXGoogleDrive->platformAuthentication();
$platformAccessToken = $platformAuth->getAccessToken();
```

Do not accept a user ID from an untrusted request parameter. Derive it from
the host application's authenticated session. The OAuth callback must remain
on the same authenticated session that initiated the flow.

## Database

Run the normal JamilX migration command:

```bash
php jamilx db:migrate
```

Migration:
`database/migrations/2026_12_29_000001_google_drive_connections.php`.

Only User Drive OAuth tokens are stored in this table. The encrypted payload
contains the access token, refresh token, scope, token type and expiry.
Platform service-account credentials are read from a protected JSON file and
are never inserted into the user connection table.

## Configuration

Add these values to the deployment's private `.env` file:

- `GOOGLE_DRIVE_ENABLED=true`
- `GOOGLE_DRIVE_CLIENT_ID` — OAuth client ID for User Drive
- `GOOGLE_DRIVE_CLIENT_SECRET` — OAuth client secret for User Drive
- `GOOGLE_DRIVE_REDIRECT_URI` — exact callback URL registered in Google Cloud
- `GOOGLE_DRIVE_ENCRYPTION_KEY` — secret of at least 32 characters, used for AES-256-GCM token encryption
- `GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON` — absolute path to service-account JSON
- `GOOGLE_DRIVE_PLATFORM_FOLDER=JamilX`

Keep both the service-account JSON file and the `.env` file outside public
source control and publicly served directories. Back up the encryption key
securely: losing it makes stored OAuth credentials undecryptable.

Enable the Google Drive API in the Google Cloud project. Configure the OAuth
consent screen and exact redirect URI. The broad Drive scope is sensitive and
may require Google's verification before public distribution.

## Requirements

PHP with MySQLi, cURL and OpenSSL extensions. No Composer dependency is added.

## Phase 2 boundary

Implemented: OAuth URL generation, session-bound state validation, code
exchange, account email lookup, encrypted user token persistence, refresh,
disconnect/revocation, and service-account JWT bearer token exchange.

Not yet implemented: Drive file/folder operations, shared-drive support,
resumable uploads, token cache across requests, and framework-level routes/UI.
