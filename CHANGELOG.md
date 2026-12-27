# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Roles, permissions, and actions with optional teams.
- Super-admin bypass and `access.manage` for catalog administration.
- `HasAccess` trait, Gate integration, and `access` / `access.manage` / `access.team` middleware.
- JSON management API under `/api/access`.
- Artisan commands: `access:install`, `access:assign-super-admin`, `access:doctor`.
- Agent instructions in `AGENTS.md` and a Laravel Boost guideline.

### Changed

- Composer package name is `martinpavlinovnikolov/laravel-access`.

### Fixed

- Deleting a permission or action now removes its grants even when the database does not enforce foreign keys.
- PHPUnit no longer requires a missing `tests/Unit` directory.
