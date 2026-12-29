# Architecture

## Loading

The root `bootstrap.php` scans directories in `scripts/` and includes a
matching `<directory>/<directory>.php` entry point. Google Drive follows
that convention and does not require changes to the root bootstrap.

## Layers

1. `JX_GoogleDriveManager`: public factory and configuration access.
2. Provider contexts: `JX_UserDrive` and `JX_PlatformDrive`.
3. Shared configuration and exception types.
4. Future OAuth, token storage, Drive API client, file and folder services.

## Identity boundaries

User provider instances require a positive JamilX user ID. Platform provider
instances use the fixed platform identity `jamilx`. Token lookup in later
phases must always include both owner type and owner ID. A user token must
never satisfy a platform request, and a platform token must never satisfy a
user request.

## OAuth scope

The selected initial scope is
`https://www.googleapis.com/auth/drive` for both provider types. The User
Drive scope supports broad access to the user's Drive. The platform account
must independently consent to its own connection.

## Phase 1 boundary

This phase establishes the directory, loading, configuration, public manager,
provider identity and documentation. It does not implement OAuth callbacks,
token storage, database schema, or Google API requests.
