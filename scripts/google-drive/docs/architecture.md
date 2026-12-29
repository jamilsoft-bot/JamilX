# Architecture

## Loading

The root `bootstrap.php` scans `scripts/` and includes
`scripts/<name>/<name>.php`. Google Drive follows this convention without
modifying core bootstrap files.

## Layers

1. `JX_GoogleDriveManager`: public factories and configuration.
2. Provider contexts: `JX_UserDrive` and `JX_PlatformDrive`.
3. Authentication: `JX_GoogleDriveOAuth` and
   `JX_GoogleDriveServiceAccount`.
4. Security and transport: AES-256-GCM credential encryption and a cURL
   JSON/form HTTP client.
5. Persistence: MySQLi repository for user OAuth credentials.
6. Future Drive API client and file/folder services.

## User Drive authentication

Each JamilX user connects their own Google account through OAuth with the
broad `https://www.googleapis.com/auth/drive` scope. Authorization state is
random, stored in the PHP session, tied to the JamilX user ID, single-use and
expires after ten minutes. The host application must require authentication
for both the initiation and callback routes and must supply the current
session user's ID, never an ID taken directly from an untrusted query string.

Access and refresh tokens are encrypted using AES-256-GCM before persistence.
The encryption key is deployment configuration and must be backed up
separately. Token records are keyed by `owner_type=user` and the user ID.
Access tokens refresh when near expiry. Disconnect revokes the refresh token
where possible and deletes the local token record.

## Platform Drive authentication

The platform provider signs an RS256 service-account JWT and exchanges it
for an OAuth access token. The token is scoped to
`https://www.googleapis.com/auth/drive`. The service account's private key
is read from a protected JSON credential file; it is not stored in the
application database. The service account owns its own Drive identity and
only sees files it owns or files explicitly shared with it.

Domain-wide delegation is not enabled. Do not impersonate a human account
unless a separate Workspace-specific design is approved and configured.

## Platform folder layout

The platform provider will manage a root folder, defaulting to `JamilX/`:

```text
JamilX/
├── backups/
│   ├── database/
│   └── applications/
├── storage/
│   ├── documents/
│   └── media/
├── exports/
├── imports/
├── temporary/
└── system/
```

## Database

The migration creates `google_drive_connections` with a unique owner-type
and owner-ID pair. It stores only encrypted User Drive token payloads. The
platform service account does not use this table.

## Current boundary

Phase 1 and Phase 2 establish the framework, provider identities and both
authentication methods. Drive file/folder operations and integration routes
remain later phases.
