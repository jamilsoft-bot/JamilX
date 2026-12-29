# JamilX Google Drive

Google Drive is implemented as a native JamilX script sub-framework under
`scripts/google-drive/`. The root bootstrap script loader discovers
`google-drive.php` automatically.

## Providers

- **User Drive**: each JamilX user authorizes their own Google account through
  OAuth. The selected access model is broad Drive access
  (`https://www.googleapis.com/auth/drive`).
- **JamilX Platform Drive**: uses a Google service account and its dedicated
  JSON credentials. It does not use the platform operator's personal Google
  OAuth connection.

The providers have separate identities, credentials and file operations.
User credentials must never be used for platform operations, and service
account credentials must never be used for a user's Drive. There is no
implicit fallback between providers.

## Important service-account storage boundary

The platform provider accesses the Drive owned by, or explicitly shared with,
the configured Google service account. It does not automatically access the
platform operator's personal My Drive. If a folder in another Google account
must be accessed, that folder must be explicitly shared with the service
account, or an eligible Google Workspace domain-wide delegation design must
be configured separately.

## Initial API

```php
$userDrive = $JamilXGoogleDrive->userDrive($userId);
$platformDrive = $JamilXGoogleDrive->platformDrive();
```

Phase 1 provides the sub-framework entry point, configuration foundation,
provider identities, and manager. OAuth, service-account token exchange,
persistence, and remote file operations are not implemented in this phase.

## Configuration

The following environment keys are recognized:

- `GOOGLE_DRIVE_ENABLED`
- `GOOGLE_DRIVE_CLIENT_ID` — user OAuth client
- `GOOGLE_DRIVE_CLIENT_SECRET` — user OAuth client
- `GOOGLE_DRIVE_REDIRECT_URI` — user OAuth callback
- `GOOGLE_DRIVE_ENCRYPTION_KEY` — encryption key for stored user tokens
- `GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON` — absolute path to the service-account JSON file
- `GOOGLE_DRIVE_PLATFORM_FOLDER` — root folder name in the service account's Drive

Keep the service-account JSON file and OAuth secrets outside source control
and outside publicly served directories. The integration is disabled by
default until explicitly configured.

## Compatibility

The implementation uses native PHP and does not add a Composer dependency.
The bootstrap entry point performs no OAuth redirect, network request, or
database operation.
