# Srijan Engine - World Class Roadmap

**Latest grounded audit + % done + backlog:** see [`docs/PRODUCT_AUDIT_AND_ROADMAP.md`](docs/PRODUCT_AUDIT_AND_ROADMAP.md).

## Goal
Build a production-grade, globally scalable lead generation platform with strong reliability, security, automation quality, and measurable business outcomes.

## Current Maturity
- Product foundation is strong (multi-tenant CRM, automation, filters, saved filters, API, billing gate, webhooks).
- Core gap is not feature count, but operational excellence: testability, reliability, observability, and deployment rigor.

## Phase P0 (0-2 Weeks) - Production Safety Baseline
- Add preflight command for required environment/integration keys and fail-fast deployment checks.
- Run full migration + test pass in CI and staging.
- Enforce strict secrets policy (`.env` hygiene, rotation checklist, webhook secrets).
- Harden webhook controls (signature checks, replay window, idempotency keys).
- Add basic uptime/health checks and alerting hooks.

## Phase P1 (2-4 Weeks) - Reliability and Scale
- Queue hardening: retries, dead-letter strategy, backoff policy per job type.
- Idempotent automation actions (email send, tag add, campaign progression).
- Add end-to-end integration tests for:
  - lead capture -> scoring -> automation -> engagement tracking
  - subscription lifecycle (active, grace, expired)
  - tenant isolation under parallel access
- Performance plan:
  - DB index audit for filter-heavy queries
  - pagination caps + query profiler
  - cache strategy for dashboard and analytics

## Phase P2 (4-6 Weeks) - Enterprise Readiness
- Role and permissions matrix hardening for all CRM and settings actions.
- Comprehensive audit logging for sensitive actions (billing, automation updates, lead deletes, webhook events).
- Compliance pack: data retention policy, PII masking strategy, export/delete workflows.
- Multi-region deployment strategy and backup/restore drill.

## Phase P3 (6-8 Weeks) - Market Differentiation
- AI-first lead intelligence:
  - intent scoring refinement
  - auto-prioritized follow-ups
  - channel recommendations (email/WhatsApp/call)
- Advanced reporting:
  - cohort conversion analysis
  - attribution by source/campaign/channel
  - team performance scorecards
- Growth layer:
  - templates marketplace
  - one-click workflow packs per niche

## Quality Gates (Definition of World Class)
- Release confidence:
  - green CI with unit + feature + integration suites
  - staging sign-off before production deploy
- Reliability:
  - SLO defined and tracked
  - incident response runbook tested
- Security:
  - webhook/auth tests mandatory
  - periodic dependency and vuln audits
- Product:
  - key journeys complete in under 3 clicks
  - measurable conversion uplift tracked monthly

## Immediate Execution Queue
1. Implement and use `php artisan app:preflight` in setup and deploy flow.
2. Add CI workflow (`lint + migrate + tests`) with status checks.
3. Add webhook replay/idempotency guard for public and API webhooks.
4. Add queue reliability policy (tries, backoff, timeout) + scheduled queue health check.
5. Add three high-value E2E tests (lead lifecycle, billing expiry gate, webhook replay guard).
6. Add error monitoring dashboard for queue/webhook failures.
