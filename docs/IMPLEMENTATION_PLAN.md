# Implementation Plan — Srijan Engine

This file captures the step-by-step execution plan for completing the project toward production readiness.

## Goal
Make the lead generation SaaS project reliably deployable and enterprise-ready by completing missing operational, observability, compliance, and testing work.

## Phase 1 — Core Reliability (Done / In progress)
1. Ensure CI runs central and tenant migrations.
2. Run `php artisan app:preflight --minimal` in CI.
3. Add queue health alerts and failed-job monitoring.
4. Add basic backup and data export commands.
5. Confirm audit log API/UI exists for sensitive actions.

## Phase 2 — Production Safety (Next)
1. Wire Sentry error tracking and validate `SENTRY_LARAVEL_DSN` in production env.
2. Standardize queue retry/backoff/failed job handling.
3. Add E2E tests for: lead capture, webhook idempotency, subscription expiry, and import flows.
4. Validate backup restore drill once using saved JSON backups.
5. Document deploy/restore steps in `docs/RUNBOOK.md`.

## Phase 3 — Enterprise Trust
1. Complete audit trail coverage for admin actions, billing, imports, retries, and role changes.
2. Add data lifecycle policy text (export/delete/retention).
3. Add fine-grained permissions and role checks across sensitive APIs.
4. Add service-level alerting for webhook errors and queue spike drift.

## Phase 4 — Differentiation
1. Add attribution reporting to dashboards and export.
2. Add AI-assisted lead scoring / recommendation path.
3. Build niche workflow templates for vertical use cases.

## Current priorities
- [ ] Validate CI parity with tenant migrations.
- [ ] Enable Sentry monitoring in production envs.
- [ ] Add backup + export command docs.
- [ ] Add backup restore command and tests.
- [ ] Add queue health alert tests.
- [ ] Add command tests for backup/export.
