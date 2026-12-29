# JamilX Google Drive

Google Drive is implemented as a native JamilX script sub-framework under
`scripts/google-drive/`. The root bootstrap script loader discovers
`google-drive.php` automatically.

## Providers

- **User Drive**: operates under an individual JamilX user's Google OAuth
  authorization. The selected access model is broad Drive access
  (`https://www.googleapis.com/auth/drive`).
- **JamilX Platform Drive**: operates under a separately authorized Google
  account owned by the JamilX platform operator.

The providers share a configuration and future API client layer. Their
identity, token records, and file operations must remain isolated. There is
no implicit fallback between providers.

## Initial API

```php
$userDrive = $JamilXGoogleDrive->userDrive($userId);
$platformDrive = $JamilXGoogleDrive->platformDrive();
```

Phase 1 provides the sub-framework entry point, configuration foundation,
provider identities, and manager. OAuth, persistence, and remote file
operations are intentionally not implemented in this phase.

## Configuration

The following environment keys are recognized:

- `GOOGLE_DRIVE_ENABLED`
- `GOOGLE_DRIVE_CLIENT_ID`
- `GOOGLE_DRIVE_CLIENT_SECRET`
- `GOOGLE_DRIVE_REDIRECT_URI`
- `GOOGLE_DRIVE_ENCRYPTION_KEY`
- `GOOGLE_DRIVE_PLATFORM_FOLDER`

Keep secrets outside source control. The integration is disabled by default
until explicitly configured.

## Compatibility

The implementation uses native PHP and does not add a Composer dependency.
The bootstrap entry point performs no OAuth redirect, network request, or
database operation.
