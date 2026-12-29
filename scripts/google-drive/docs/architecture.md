# Architecture

## Loading

The root `bootstrap.php` scans directories in `scripts/` and includes a
matching `<directory>/<directory>.php` entry point. Google Drive follows
that convention and does not require changes to the root bootstrap.

## Layers

1. `JX_GoogleDriveManager`: public factory and configuration access.
2. Provider contexts: `JX_UserDrive` and `JX_PlatformDrive`.
3. Shared configuration and exception types.
4. Future user OAuth, service-account authentication, token handling,
   Drive API client, file and folder services.

## Identity boundaries

User provider instances require a positive JamilX user ID. Platform provider
instances use the fixed platform identity `jamilx`. Future credential lookup
must always include both owner type and owner ID. A user token must never
satisfy a platform request, and a platform service-account token must never
satisfy a user request.

## Authentication models

### User Drive

Each user connects their own Google account through OAuth using
`https://www.googleapis.com/auth/drive`. The broad scope is intentional and
supports operations across that user's Drive. User refresh tokens must be
encrypted at rest and indexed by the JamilX user identity.

### JamilX Platform Drive

The platform provider authenticates as a Google service account using a
service-account JSON credential file and the same Drive API scope. The
service account has its own Drive storage identity. It can also access folders
or files explicitly shared with its service-account email.

A service account does not automatically gain access to a human Google
account's My Drive. Workspace domain-wide delegation, if ever needed, is a
separate optional deployment design and is not assumed by this implementation.

## Platform folder layout

The platform provider will manage its own root folder, defaulting to
`JamilX/`, with planned subfolders:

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

## Phase 1 boundary

This phase establishes the directory, loading, configuration, public manager,
provider identity and documentation. It does not implement OAuth callbacks,
service-account JWT/token exchange, database schema, or Google API requests.
