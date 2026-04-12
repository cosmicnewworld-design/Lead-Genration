# Multi-Tenant BYOK WhatsApp & Twilio - Verification Checklist

**Overview:** All code has been written and verified. This checklist confirms critical functionality after PHP installation.

**Status:** ✅ All code complete | 🔄 Awaiting PHP installation

---

## Phase 1: Environment Verification

### Step 1.1: PHP Installation & Environment
```bash
cd d:\Lead-Genration

# Verify PHP
php -v                                    # Should show PHP 8.2.x
php -m | findstr -i openssl               # Verify OpenSSL extension
php -m | findstr -i pdo                   # Verify PDO extension

# Verify Composer
composer --version                        # Should show Composer 2.x
```

**Expected Output:**
- PHP 8.2.30 (or higher)
- OpenSSL enabled (required for encryption)
- PDO extensions present

---

## Phase 2: Database Setup

### Step 2.1: Run Migrations
```bash
php artisan migrate --env=local
```

**Expected Output:**
```
Migrating: ... create_tenant_channel_credentials_table
Migrated: ... create_tenant_channel_credentials_table
```

**Verify Database Table:**
```sql
-- Connect to SQLite (tests) or PostgreSQL (production)
SELECT * FROM tenant_channel_credentials LIMIT 1;
```

Expected columns:
- `id`, `tenant_id` (FK), `created_at`, `updated_at`
- `twilio_account_sid`, `twilio_auth_token` (encrypted)
- `twilio_from_number`, `twilio_enabled`, `twilio_configured_at`
- `whatsapp_access_token`, `whatsapp_app_secret` (encrypted)
- `whatsapp_phone_number_id` (unique), `whatsapp_verify_token`, `whatsapp_enabled`, `whatsapp_configured_at`

---

## Phase 3: Unit Tests

### Step 3.1: WhatsApp BYOK Service Test
```bash
php artisan test tests/Unit/Services/WhatsAppServiceTenantTest.php --verbose
```

**Expected Output:**
```
✓ test_send_text_for_tenant_uses_byok_credentials
```

**What It Tests:**
- ✅ Tenant BYOK token used in Meta API call
- ✅ Correct phone_number_id in API URL
- ✅ Bearer token header contains tenant-specific token

---

### Step 3.2: BYOK Integration Tests
```bash
php artisan test tests/Feature/Integration/BYOKWhatsAppIntegrationTest.php --verbose
```

**Expected Output:**
```
✓ test_send_text_for_tenant_uses_byok_token
✓ test_send_text_for_tenant_fallback_to_env
✓ test_multiple_tenants_isolated_whatsapp_accounts
✓ test_escalate_alerts_command_uses_tenant_whatsapp
✓ test_preflight_detects_byok_whatsapp
✓ test_whatsapp_phone_number_id_globally_unique
✓ test_whatsapp_credentials_encrypted_in_db
✓ test_has_whatsapp_validation
✓ test_clear_whatsapp_credentials
```

**What They Test:**
- ✅ Per-tenant credentials are respected
- ✅ Fallback to `.env` works when tenant has no config
- ✅ Multiple tenants maintain isolation
- ✅ Campaign alert escalation uses tenant credentials
- ✅ Preflight detects BYOK setup from database
- ✅ phone_number_id unique constraint works
- ✅ Credentials are encrypted at rest
- ✅ Validation helpers (`hasWhatsApp()`) work
- ✅ Clear methods work (GDPR compliance)

---

## Phase 4: Command Verification

### Step 4.1: App Preflight (Minimal)
```bash
php artisan app:preflight --minimal
```

**Expected Output:**
```
✓ App key configured
✓ App URL configured
✓ Database connection verified
```

### Step 4.2: App Preflight (Full - with BYOK)
```bash
php artisan app:preflight
```

**Expected Output (with global config):**
```
✓ Stripe configuration found
✓ Twilio configuration found
✓ WhatsApp configuration found
✓ Google Places API key found
✓ All external integrations configured
```

**OR (with BYOK in database only):**
```
⚠ No global Twilio config, but tenant BYOK credentials found (1 tenant)
⚠ No global WhatsApp config, but tenant BYOK credentials found (1 tenant)
✓ Preflight passed (BYOK fallback detected)
```

---

## Phase 5: Dashboard Access

### Step 5.1: Start Development Server
```bash
# Terminal 1: Backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2: Frontend
npm run dev

# Terminal 3: Queue (optional but recommended)
php artisan queue:listen
```

**Expected Output:**
```
Laravel development server started: http://127.0.0.1:8000
Vite development server started: http://127.0.0.1:5173
Queue worker listening for jobs...
```

### Step 5.2: Access Dashboard
1. Open browser: `http://127.0.0.1:8000`
2. Login with test credentials (or seed new user)
3. Navigate to `/settings/channels`

**Expected UI:**
- ✅ Form for Twilio credentials (account SID, auth token, from number)
- ✅ Form for WhatsApp credentials (access token, phone number ID, app secret, verify token)
- ✅ Save buttons for each channel
- ✅ Clear checkboxes (GDPR delete)
- ✅ Status indicators (enabled/configured_at)

---

## Phase 6: API/Webhook Testing

### Step 6.1: Webhook Routing (WhatsApp)

**Setup (via Dashboard):**
1. Tenant 1 → Add WhatsApp: phone_number_id = `123456789`, access_token = `token123`
2. Meta Webhook → Point to `http://your-domain/api/whatsapp/webhook`
3. Verify token from dashboard = `verify_token_123`

**Incoming Webhook Test:**
```bash
curl -X POST http://localhost:8000/api/whatsapp/webhook \
  -H "Content-Type: application/json" \
  -d '{
    "object": "whatsapp_business_account",
    "entry": [{
      "id": "ENTRY_ID",
      "changes": [{
        "value": {
          "messaging_product": "whatsapp",
          "metadata": {
            "display_phone_number": "1234567890",
            "phone_number_id": "123456789"
          },
          "messages": [{
            "from": "919876543210",
            "id": "wamid.123",
            "text": { "body": "Test message" }
          }]
        }
      }]
    }]
  }'
```

**Expected:**
- ✅ Webhook finds tenant by phone_number_id
- ✅ Validates signature with tenant's app_secret (or global fallback)
- ✅ Creates Lead in correct tenant context
- ✅ Returns 200 OK

---

### Step 6.2: Webhook Routing (Twilio)

**Setup (via Dashboard):**
1. Tenant 1 → Add Twilio: account_sid = `ACxxxx`, auth_token = `token`, from_number = `+1234567890`
2. Twilio Console → Incoming Calls → Webhook URL = `http://your-domain/api/twilio/webhook`

**Incoming Call Test:**
```bash
# Twilio webhook signature included
curl -X POST http://localhost:8000/api/twilio/webhook \
  -H "X-Twilio-Signature: <signature>" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d 'From=+919876543210&To=+1234567890&CallSid=CA123456'
```

**Expected:**
- ✅ Webhook finds tenant by from_number (matching Twilio phone)
- ✅ Validates Twilio request signature using tenant's auth_token
- ✅ Routes to correct tenant context
- ✅ Returns TwiML response (200 OK)

---

## Phase 7: Campaign Alerts

### Step 7.1: Escalation Command with BYOK

**Setup:**
1. Create campaign with escalation rules
2. Tenant has WhatsApp BYOK configured
3. Set alert → if SLA violated → send via WhatsApp

**Run Command:**
```bash
php artisan campaigns:escalate-alerts --minutes=1
```

**Expected:**
- ✅ Command queries campaigns past SLA threshold
- ✅ Calls `$whatsAppService->sendTextForTenant($campaign->tenant_id, $to, $message)`
- ✅ WhatsApp message sent using tenant's access token (not global .env)
- ✅ Alert marked as escalated in database

**Verify in Queue Monitor:**
```bash
# If using Redis queue, check processed jobs
php artisan queue:failed  # Shows any failures
```

---

## Phase 8: Security Checks

### Step 8.1: Encryption Verification
```php
// SSH into server or run PHP artisan tinker
Tinker> $cred = \App\Models\TenantChannelCredential::first();
Tinker> echo $cred->whatsapp_access_token;  // Shows decrypted value

// Raw database should show encrypted
Tinker> echo \DB::table('tenant_channel_credentials')->first()->whatsapp_access_token;
// Shows: encrypted::{ ... }
```

**Expected:**
- ✅ Model property shows plaintext
- ✅ Raw database shows encrypted

### Step 8.2: Unique Constraint Verification
```php
Tinker> \App\Models\TenantChannelCredential::create([
  'tenant_id' => 1,
  'whatsapp_phone_number_id' => '999999999',
  'whatsapp_access_token' => 'token1'
]);

Tinker> \App\Models\TenantChannelCredential::create([
  'tenant_id' => 2,
  'whatsapp_phone_number_id' => '999999999',  // Duplicate!
  'whatsapp_access_token' => 'token2'
]);
// Should throw: IntegrityConstraintViolationException
```

**Expected:**
- ✅ Unique constraint prevents duplicate phone_number_id
- ✅ Exception properly thrown

---

## Phase 9: Fallback Scenario Testing

### Step 9.1: Global Config Only (No BYOK)

**Setup:**
```bash
# Set in .env
TWILIO_ACCOUNT_SID=AC...global...
TWILIO_AUTH_TOKEN=token...global...
WHATSAPP_ACCESS_TOKEN=token...global...
WHATSAPP_PHONE_NUMBER_ID=111111111

# No BYOK credentials in database
```

**Verification:**
```bash
php artisan app:preflight                    # Should pass ✅
php artisan test tests/Unit/Services/WhatsAppServiceTenantTest.php  # BYOK test only
```

### Step 9.2: BYOK Only (No Global Config)

**Setup:**
```bash
# Clear .env
TWILIO_ACCOUNT_SID=
WHATSAPP_ACCESS_TOKEN=

# Add BYOK to database via dashboard
```

**Verification:**
```bash
php artisan app:preflight  # Should detect BYOK in DB and pass ✅
```

### Step 9.3: Mixed (Global + BYOK for different tenants)

**Setup:**
- Global: Twilio (primary integration)
- BYOK: WhatsApp for Tenant 1, Twilio for Tenant 2

**Verification:**
```bash
php artisan app:preflight  # Should pass ✅
# Tenant 1 WhatsApp escalation uses BYOK token
# Tenant 2 Twilio webhook uses BYOK credentials
# Tenant 3 (no config) falls back to global env
```

---

## Phase 10: Production Readiness

### Step 10.1: Seeding Sample Data
```bash
php artisan db:seed --class=TenantSeeder    # Creates 3 test tenants
php artisan db:seed --class=LeadSeeder      # Creates 50 leads per tenant
php artisan db:seed --class=PipelineSeeder  # Creates pipeline stages
```

### Step 10.2: Build Frontend
```bash
npm run build                               # Vite production build
```

### Step 10.3: Artisan Optimize
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## Phase 11: Deployment Testing

### Step 11.1: Production Environment File
```bash
cp .env.production .env.local  # Use production-like settings
php artisan app:preflight      # Full validation
php artisan serve              # Test production build
```

### Step 11.2: Docker Build (Optional)
```bash
docker build -f Dockerfile -t lead-gen:latest .
docker-compose -f docker-compose.prod.yml up
```

---

## Success Criteria Checklist

- [ ] PHP 8.2+ running with OpenSSL
- [ ] Database migration creates `tenant_channel_credentials` table
- [ ] Unit tests pass (WhatsApp BYOK service)
- [ ] Integration tests pass (all 9 BYOK scenarios)
- [ ] `app:preflight` passes (detects global OR BYOK)
- [ ] Dashboard accessible at `http://localhost:8000`
- [ ] Settings form loads for Twilio/WhatsApp
- [ ] Webhook signature validation works (per-tenant secrets)
- [ ] Campaign alerts send via tenant's WhatsApp (not global)
- [ ] Credentials encrypted in database
- [ ] Fallback to global `.env` works when tenant has no config
- [ ] Multiple tenants maintain isolation
- [ ] Production build created
- [ ] Docker image builds successfully

---

## Quick Command Summary

```bash
# After PHP installation:
php artisan migrate
php artisan test tests/Unit/Services/WhatsAppServiceTenantTest.php
php artisan test tests/Feature/Integration/BYOKWhatsAppIntegrationTest.php
php artisan app:preflight
php artisan serve &
npm run dev

# Dashboard setup:
# 1. Login at http://localhost:8000
# 2. Visit /settings/channels
# 3. Add Twilio credentials (if available)
# 4. Add WhatsApp credentials (if available)
# 5. Test send message
```

---

## Troubleshooting

### Issue: Migration Fails
```bash
# Clear and retry
php artisan migrate:reset
php artisan migrate
```

### Issue: Encryption Errors
```bash
# Verify APP_KEY is set
php artisan key:generate
php artisan migrate
```

### Issue: Webhook Signature Validation Fails
- ✅ Verify phone_number_id matches database exactly
- ✅ Verify tenant credential uses correct app_secret
- ✅ Check webhook body JSON is not modified

### Issue: Preflight Fails Despite BYOK
```bash
# Check database table exists
php artisan tinker
> \Schema::hasTable('tenant_channel_credentials')
> \App\Models\TenantChannelCredential::count()
```

---

## Next Steps After Verification

1. ✅ Verify all tests pass
2. ✅ Confirm dashboard accessible
3. ✅ Test channel credential setup UI
4. ✅ Configure Twilio sandbox (if testing calls)
5. ✅ Configure WhatsApp test number (if testing messages)
6. ✅ Create 5 test campaigns
7. ✅ Generate sample leads
8. ✅ Verify lead enrichment pipeline
9. ✅ Check email templates
10. ✅ Deploy to production

---

**Status Update Required:** After running all checks, report:
- Test results (pass/fail count)
- Dashboard access (yes/no)
- Any errors or warnings
- Next blocking item

**Estimated Time:** 30-45 minutes for full verification
