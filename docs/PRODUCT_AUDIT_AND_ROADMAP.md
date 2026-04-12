# Product audit & roadmap (April 2026)

This document is a **grounded snapshot** of the repository: what exists today, why it is not yet “world-class” by enterprise standards, approximate completion, and what remains.

> Note: `PROJECT_STATUS.md` at repo root is **outdated** (Feb 2026, Firebase-centric). Prefer this file + `GO_LIVE_CHECKLIST.md` + `WORLD_CLASS_ROADMAP.md` for planning.

---

## 0. Recent hardening (security / abuse)

| Issue | Mitigation |
|-------|------------|
| `POST /api/track` was **unauthenticated** — anyone could post activities for any `lead_id` if guessed | Route now requires **`auth:sanctum`**; controller verifies **`lead_id` belongs to the user’s `tenant_id`**. |
| **Resend** webhook accepted requests when `RESEND_WEBHOOK_SECRET` was empty | Rejects with **503** until secret is configured; always **`hash_equals`** when set. |
| Public **`/capture/{slug}`** open to spam / scraping | **Throttle** `public-capture`: **30 req/min per IP** (named limiter in `RouteServiceProvider`). |

**Breaking change:** clients must call activity track as `POST /api/track` with a **valid Sanctum Bearer token** (same as other API usage).

---

## 1. What the product is today (verified in code)

- **SaaS CRM + lead ops:** leads, pipeline, tags, activities, attachments, scoring rules, automation rules, campaigns + steps, segments, analytics hooks.
- **Multi-tenancy:** Stancl tenancy + tenant scoping (`BelongsToTenant`, `TenantScope`), domain-based tenant finder.
- **Billing gate:** subscription middleware on app routes; Stripe/Cashier integration paths.
- **Channels:** Twilio (VoIP), WhatsApp webhooks, connected emails, email open/click tracking.
- **Inbound / capture:** public lead capture, API v1 leads (Sanctum), tenant webhooks.
- **Lead acquisition:** Google Places + Yelp adapters, unified ingestion, queue job, import run tracking, admin retry, rate-limit backoff.
- **CRM UX:** advanced filters, saved filters, export/import of filter presets, CSV import.
- **Ops:** `app:preflight`, `queue:health-check`, `ops:metrics-report`, `ops:scorecard`, admin `/admin/ops-health`, scheduled checks in `app/Console/Kernel.php`.
- **Deploy:** Docker prod scripts with post-deploy preflight + scorecard; `docs/RUNBOOK.md`, `docs/RELEASE.md`, `README` operations section.
- **CI:** GitHub Actions — Composer, npm ci, migrate, `php artisan test` (see `.github/workflows/ci.yml`).

---

## 2. Why it is not “world-class” yet (honest)

“World-class” here means **predictable reliability + provable security + measurable SLOs + enterprise trust**, not only feature count.

| Gap | Why it matters |
|-----|----------------|
| **Proof over features** | Many strong features exist, but **breadth of automated tests** and **staging/production parity** are still catching up. |
| **Observability** | Admin UI + Artisan metrics help, but **central error tracking (e.g. Sentry), structured log shipping, and paging alerts** are not fully wired as a standard. |
| **CI vs real tenancy** | CI runs **central `migrate`**; your app also uses **tenant DB migrations** in real usage. Until CI mirrors that reliably, regressions can slip. |
| **Enterprise compliance story** | Audit trails for sensitive actions, backup/restore **drills**, data export/delete workflows, and written policies are partial or missing as a **packaged** story. |
| **Scale evidence** | No substitute for **load tests** and **slow-query tuning** under realistic lead + campaign volume. |
| **Doc drift** | Some older docs (e.g. root `PROJECT_STATUS.md`) do not reflect the current Laravel + ops stack — reduces onboarding trust. |

---

## 3. How much is done (rough %)

These are **judgment ranges**, not lab measurements.

| Area | Approx done | Notes |
|------|-------------|--------|
| Core product (CRM, campaigns, automation, billing gate) | **~82–88%** | Main journeys implemented. |
| Integrations (Stripe, Twilio, WhatsApp, Places/Yelp, API) | **~75–85%** | Depends on env; preflight enforces many keys. |
| Security posture (webhooks, tenant isolation, API) | **~70–80%** | Good direction; needs ongoing audits + audit logs. |
| Operations (runbooks, scorecard, ops UI, deploy checks) | **~60–70%** | Strong recent lift; needs external alerting. |
| Automated test coverage (vs ideal) | **~45–55%** | Focused tests exist; not full E2E matrix. |
| Enterprise / compliance pack | **~35–45%** | Policy + drills + formal audit UX still light. |
| **Overall “world-class readiness”** | **~65–72%** | **Strong commercial MVP / growth product**; world-class = last mile of proof + ops. |

---

## 4. What is still missing (prioritised backlog)

### P0 — Do first (1–2 weeks)

- [x] **CI:** `npm run build` added to GitHub Actions (catches broken Vite/assets).
- [ ] **CI parity:** tenant migrations (or documented test strategy) still recommended for full Stancl parity.
- [ ] **Green CI on main:** fix any failing tests / env assumptions.
- [ ] **Staging = prod-shaped:** same queue driver, scheduler, webhook URLs, keys in test mode where possible.
- [ ] **Archive or refresh** stale `PROJECT_STATUS.md` (point to this audit).

### P1 — Reliability (2–4 weeks)

- [ ] **Error tracking:** Sentry (or similar) + alert rules.
- [ ] **Alerting:** failed jobs, webhook error spikes, import success rate drop (Slack/email).
- [ ] **E2E tests:** lead → score → automation → email tracking; subscription expiry gate; webhook replay/idempotency paths you rely on.
- [ ] **DB performance:** index review for lead list filters; N+1 audit on hot pages.

### P2 — Enterprise (4–8 weeks)

- [ ] **Audit log** UI/API for sensitive actions (billing, automation, imports, admin retry, role changes).
- [ ] **Backup + restore drill** documented and executed once.
- [ ] **Data lifecycle:** export/delete request workflow + retention policy text.
- [ ] **Permissions matrix:** fine-grained policies on settings + destructive actions.

### P3 — Differentiation (ongoing)

- [ ] Attribution / cohort reporting by source and campaign.
- [ ] AI-assisted prioritisation (only after data quality baseline).
- [ ] Vertical “workflow packs” (niche templates).

---

## 5. Roadmap timeline (calendar feel)

| Horizon | Outcome |
|---------|---------|
| **2 weeks** | CI trustworthy, staging smoke repeatable, no doc drift on ops path. |
| **6 weeks** | External monitoring + alerts + broader tests + perf quick wins. |
| **12 weeks** | Enterprise narrative: audit logs, backup drill, permissions hardening, clearer compliance story. |
| **6+ months** | Differentiation layer (analytics, AI) **after** reliability is boring. |

**Business parallel:** lead gen and sales **do not wait** — run imports + outreach daily while P0/P1 run in parallel (e.g. 70% GTM / 30% platform).

---

## 6. Quick commands (health of the codebase)

```bash
php artisan app:preflight
php artisan ops:scorecard
php artisan queue:health-check
php artisan test
```

---

## 7. Single-line summary

**You already have a strong, shippable B2B SaaS core.**  
**World-class** = same product + **proven reliability, observability, and enterprise trust artifacts** — roughly **~30–35% work** remaining, mostly discipline and proof, not rewriting the app.
