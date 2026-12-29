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

## Authentication

The framework resolves the authenticated user from its active session and
uses the shared MySQLi connection for User Drive token storage:

```php
// Session-bound helpers derive the user ID from $_SESSION['uid']:
$authorizationUrl = $JamilXGoogleDrive->createUserAuthorizationUrl();
// Callback: same authenticated session, after route-level CSRF/session checks.
$result = $JamilXGoogleDrive->completeUserAuthorization($_GET);
$JamilXGoogleDrive->disconnectCurrentUserDrive();

// Advanced internal use only, with a trusted ID and MySQLi connection:
$oauth = $JamilXGoogleDrive->userOAuth($mysqli);

// Platform service-account authentication:
$platformAuth = $JamilXGoogleDrive->platformAuthentication();
$platformAccessToken = $platformAuth->getAccessToken();

// Explicitly create or reuse the standard platform folder tree:
$folders = $JamilXGoogleDrive->initializePlatformStructure();
$databaseBackupFolderId = $folders['backups.database']['id'];
```

Do not accept a user ID from an untrusted request parameter. Derive it from
the host application's authenticated session. The OAuth callback must remain
on the same authenticated session that initiated the flow.

## JamilX framework integration

The script bootstrap exposes one request-wide manager as
`$JamilXGoogleDrive`. Services, Actions, Prototypes and installed Apps can
use this shared entry point without adding another bootstrap include.

The integration is disabled by default. Set `GOOGLE_DRIVE_ENABLED=true`
before any authentication or API operation; disabled calls fail closed.

```php
// In a signed-in Service, Action, Prototype or App:
global $JamilXGoogleDrive;

// Uses $_SESSION['uid'] and the framework's $JX_db MySQLi connection.
// It never accepts a user ID from a URL or form field.
$userDrive = $JamilXGoogleDrive->userDriveApiForCurrentUser();

// Platform Drive is a separate service-account identity:
$platformDrive = $JamilXGoogleDrive->platformDriveApi();
```

For OAuth initiation, callback and disconnect handlers, prefer the
session-bound `createUserAuthorizationUrl()`, `completeUserAuthorization()`
and `disconnectCurrentUserDrive()` helpers. They derive the identity from
`$_SESSION['uid']` rather than accepting a request-supplied user ID. The route
must still enforce login, CSRF protection on initiation, and same-session
callback validation. `userOAuthForCurrentUser()` is available for advanced
flows that need direct access to the OAuth manager. The manager does not
create public routes or bypass app authorization.

Use `userDriveApi($mysqli, $userId)` only in controlled internal code where
both values have already been resolved from trusted application context.
Prefer `userDriveApiForCurrentUser()` for ordinary request handling.

## Phase 3 file and folder operations

The API client is bound to one provider access token. Use the appropriate
factory; never pass a User Drive token to the platform client or vice versa.

```php
// Connected user's personal Google Drive:
$userDrive = $JamilXGoogleDrive->userDriveApi($mysqli, $currentUserId);

// JamilX service account's own Google Drive:
$platformDrive = $JamilXGoogleDrive->platformDriveApi();

// List files (pass q/pageToken to filter or paginate):
$page = $userDrive->listFiles(array(
    'q' => "trashed = false",
    'pageSize' => 100
));

// Create a folder, optionally inside a parent folder:
$folder = $platformDrive->createFolder('backups');

// Upload a local file:
$file = $platformDrive->uploadFile(
    '/private/exports/database.sql',
    'database.sql',
    'application/sql',
    $folder['id']
);

// Read metadata and download file bytes to a local path:
$metadata = $platformDrive->getFile($file['id']);
$download = $platformDrive->downloadFile($file['id'], '/private/downloads/database.sql');

// Rename/update metadata or move to trash:
$platformDrive->updateFile($file['id'], array('name' => 'backup-latest.sql'));
$platformDrive->updateFile($file['id'], array('trashed' => true));

// Move into another folder, or copy the file:
$platformDrive->moveFile($file['id'], $anotherFolderId);
$copy = $platformDrive->copyFile($file['id'], 'backup-copy.sql', $anotherFolderId);

// Permanently delete (irreversible):
$platformDrive->deleteFile($file['id']);
```

Available methods: `listFiles`, `getFile`, `createFolder`, `ensureFolder`,
`ensureFolderPath`, `uploadFile`, `downloadFile`, `updateFile`,
`moveFile`, `copyFile`, and `deleteFile`. The manager's
`initializePlatformStructure()` method creates or reuses the standard
JamilX folder tree and returns folder metadata keyed by path. It runs only
when explicitly called, never during bootstrap.
Downloads refuse to overwrite an existing local destination. List results expose
Google's `nextPageToken`; pass it as `pageToken` to retrieve the next page.
Downloads write directly to a caller-selected local path and refuse to
overwrite an existing destination. The destination directory must already
exist and be writable. Uploads currently use multipart
upload and are intended for ordinary files; resumable uploads are a later phase.

Google Drive API query strings are passed through as the `q` option. Escape
literal values according to Google's Drive query syntax. Treat IDs, names,
and paths received from users as untrusted input and validate authorization
at the host-application layer before operating on a file.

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

## Requirements and current limits

PHP with MySQLi, cURL and OpenSSL extensions. No Composer dependency is added.
Shared-drive-specific behavior, resumable/chunked uploads, export of Google
Workspace-native documents, framework routes/UI, and cross-request service
account token caching are not implemented yet. The caller must enforce
application-level authorization and must not expose service-account files or
tokens to browsers.
