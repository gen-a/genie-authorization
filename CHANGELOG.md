# Changelog

All notable changes to `genie/authorization` are documented here.

## Unreleased

- Added configurable role, permission, and user pivot table names.
- Added support for host application user models with bigint, UUID, and ULID primary keys.
- Added Role and Permission Eloquent models and relationships, including inverse user relationships.
- Added role and direct permission assignment, synchronization, removal, and effective permission resolution.
- Added Laravel Gate fallback integration using permission slugs.
- Added `role`, `permission`, and `role_or_permission` middleware aliases.
- Added relationship-based resource ownership checks for use in application Policies.
- Added `AuthorizationRelationChanged` events for authorization relationship changes.
- Added optional administration and authenticated-user rights APIs, both disabled by default.
- Added cache-backed effective permission resolution and cache invalidation for model and relationship changes.
- Added test coverage for RBAC behavior, HTTP authorization, cache isolation and invalidation, and UUID/ULID user keys.
