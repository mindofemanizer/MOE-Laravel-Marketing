# Changelog

All notable changes to this package are documented here.

## [Unreleased]

## [2.0.0] - 2026-12-27

### Breaking
- Removed `Moe\Marketing\Models\MarketingAttributionLog`. The `marketing_attribution_logs` table is host-owned (KiosKit already has its own model/schema). Listen to `AttributionAssigned` / `AttributionTransferred` instead.
- The package no longer creates or drops `marketing_attribution_logs`, and the `marketing.tables.attribution_logs` config key was removed.

### Added
- `Moe\Marketing\Events\AttributionAssigned` and `Moe\Marketing\Events\AttributionTransferred` events.

### Changed
- `CommissionService` now credits/debits marketing wallets through `Moe\Finance\Contracts\WalletManagerInterface` instead of importing `Moe\Finance\Models\Wallet` directly (no more hidden dependency on the Finance package).
- `moe/laravel-finance: ^1.1.0` is now a declared requirement.
- `ReferralService` dispatches attribution events instead of writing to an attribution log table.

### Housekeeping
- Standardized package metadata, model bindings, and security documentation.
