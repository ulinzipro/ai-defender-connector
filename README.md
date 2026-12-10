Ulinzipro AI Defender Connector

[![Latest Version on Packagist](https://img.shields.io/packagist/v/ulinzipro/ai-defender-connector.svg?style=flat-square)](https://packagist.org/packages/ulinzipro/ai-defender-connector)
[![Total Downloads](https://img.shields.io/packagist/dt/ulinzipro/ai-defender-connector.svg?style=flat-square)](https://packagist.org/packages/ulinzipro/ai-defender-connector)
[![License](https://img.shields.io/packagist/l/ulinzipro/ai-defender-connector.svg?style=flat-square)](https://packagist.org/packages/ulinzipro/ai-defender-connector)

Observe crawler traffic on your Laravel site and report it to [Ulinzipro AI Defender](https://ai.ulinzipro.com) — then enforce policies that block malicious crawlers, challenge suspicious clients, and rate-limit abusive patterns. **All without slowing down your site.**

---

## What It Does

Ulinzipro AI Defender is a governance and defence platform for AI agents and web crawlers. This connector is the **on-site component** — a lightweight Laravel middleware that:

- **Observes** inbound HTTP requests
- **Extracts** minimal metadata (IP, method, path, User-Agent, response status)
- **Batches** events and sends them to Ulinzipro's API
- **Syncs** enforcement policies from Ulinzipro
- **Blocks, challenges, or rate-limits** traffic according to those policies
- **Never blocks your site** if Ulinzipro is unreachable — it fails open

**Your site keeps running exactly as before.** The connector just watches, reports, and — if you configure enforcement — enforces your policies.

---

## Key Features

| Feature | Description |
|---|---|
| **Zero-config observation** | Install → set one `.env` value → crawler data flows to your dashboard |
| **Fail-open** | If Ulinzipro is down, your site is unaffected. Events are dropped, blocks expire after 5 minutes |
| **Auto-registered middleware** | No route configuration needed. Hooks into the `web` group automatically |
| **Zero perceived latency** | Events are flushed **after** your response is sent (`fastcgi_finish_request`) |
| **Data-minimised** | Sends only IP, UA, method, path, response status — **never** passwords, cookies, tokens, or request bodies |
| **Sampled by default** | 10% of requests by default (bots repeat — 10% captures ~99% of signal) |
| **Configurable** | Sample rate, excluded paths, enforcement toggle, timeout |
| **Policy sync** | Polls Ulinzipro every 60 seconds for updated enforcement rules |
| **Observational by default** | Enforcement is opt-in. Start by watching, add blocking later |

---

## Requirements

- **PHP 8.2+**
- **Laravel 11 or 12**
- A **Ulinzipro AI Defender account** — [sign up free](https://ai.ulinzipro.com/register)
- A **protected asset** (domain) registered in your Ulinzipro dashboard
- A **connector token** (starts with `aiconn_`) issued from your dashboard

---

## Installation

### 1. Install the package

```bash
composer require ulinzipro/ai-defender-connector
That's the only command needed. The package registers itself automatically via Laravel's package discovery.

2. Get your connector token
Log into Ulinzipro AI Defender

Go to Protected Assets → select (or add) your domain

Click Add connector

Choose PHP Middleware as the type

Copy the token — it's shown once and starts with aiconn_

3. Add the token to .env
env
AI_DEFENDER_TOKEN=aiconn_your_token_here
That's it. Middleware auto-registers on the web group. Events start flowing immediately.

4. Publish the config (optional)
The defaults are sensible. Publish only if you need to customise:

bash
php artisan vendor:publish --tag=ai-defender-config
This creates config/ai-defender.php in your app.

5. Schedule the policy sync
Enforcement policies are polled from Ulinzipro every 60 seconds. Add this to routes/console.php:

php
use Illuminate\Support\Facades\Schedule;

Schedule::command('ai-defender:sync')->everyMinute();
And ensure your scheduler is running. In production, add to your server's crontab:

text
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
In development, run:

bash
php artisan schedule:work
Without this, enforcement won't sync. Observation still works; enforcement requires the sync.

Quickstart — 60 Seconds to First Event
bash
# 1. Install
composer require ulinzipro/ai-defender-connector

# 2. Add token to .env
echo "AI_DEFENDER_TOKEN=aiconn_your_token_here" >> .env

# 3. Schedule policy sync
echo "Schedule::command('ai-defender:sync')->everyMinute();" >> routes/console.php

# 4. Start scheduler (in a separate terminal)
php artisan schedule:work

# 5. Start server
php artisan serve
Visit your site. Within 5-10 seconds, events appear in your Ulinzipro AI Defender dashboard.

How It Works
Request Flow
text
┌─────────────────────────────────────────────────────────────┐
│ 1. Request arrives at your site                             │
├─────────────────────────────────────────────────────────────┤
│ 2. EnforceRequests middleware runs (if enforcement enabled) │
│    → Checks cache for blocked IPs, rate limits              │
│    → Blocks (403) or rate limits (429) if matched           │
│      (cache populated by ai-defender:sync)                  │
├─────────────────────────────────────────────────────────────┤
│ 3. Your application handles the request normally            │
├─────────────────────────────────────────────────────────────┤
│ 4. Response sent to visitor (fastcgi_finish_request)        │
├─────────────────────────────────────────────────────────────┤
│ 5. ObserveRequests middleware runs AFTER response           │
│    → Builds event: { ip, method, path, ua, status, ... }    │
│    → Adds to in-memory batch                                │
│    → Batches flushed after response completes               │
├─────────────────────────────────────────────────────────────┤
│ 6. ApiClient POSTs batch to Ulinzipro /api/ai/ingest/event  │
│    → Fails silently if Ulinzipro is unreachable             │
├─────────────────────────────────────────────────────────────┤
│ 7. Ulinzipro classifies crawler, updates profiles, runs     │
│    enforcement policies, and (if applicable) queues actions │
│    for your approval                                        │
└─────────────────────────────────────────────────────────────┘
Policy Sync Flow
text
[Every 60 seconds, via scheduled command]

ai-defender:sync
  ↓
GET /api/ai/ingest/policies (Bearer aiconn_...)
  ↓
Response: { policies: [...], active_actions: [...], synced_at: ... }
  ↓
Cache::put('ai-defender.blocked-ips', [...], 300)    ← 5-minute TTL
Cache::put('ai-defender.rate-limits', [...], 300)
  ↓
Next request: EnforceRequests middleware reads cache
  → If IP in blocklist → 403
  → If rate limit exceeded → 429
Configuration
After php artisan vendor:publish --tag=ai-defender-config, you can edit config/ai-defender.php:

Option	Env variable	Default	Description
token	AI_DEFENDER_TOKEN	null	Required. Your connector token from the dashboard (aiconn_...)
endpoint	AI_DEFENDER_ENDPOINT	https://ai.ulinzipro.com/api/ai/ingest/event	Ingestion endpoint. Override only for self-hosted or testing.
enabled	AI_DEFENDER_ENABLED	true	Set to false to disable observation entirely (e.g., local dev)
enforce_enabled	AI_DEFENDER_ENFORCE_ENABLED	true	Set to false to observe but never block/rate-limit
sample_rate	AI_DEFENDER_SAMPLE_RATE	0.1 (10%)	Fraction of requests to observe. 1.0 = 100% (dev only)
except	—	['health', 'up', 'favicon.ico', '_debugbar/*', 'horizon/*', 'telescope/*']	Paths to never observe. Uses Laravel's $request->is() pattern syntax
auto_register_middleware	AI_DEFENDER_AUTO_REGISTER	true	Automatically attach middleware to web group. Set false to attach manually
timeout	AI_DEFENDER_TIMEOUT	2	API request timeout in seconds
batch_size	AI_DEFENDER_BATCH_SIZE	100	Events per flush batch
Typical .env additions
env
AI_DEFENDER_TOKEN=aiconn_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
AI_DEFENDER_ENDPOINT=https://ai.ulinzipro.com/api/ai/ingest/event
AI_DEFENDER_ENABLED=true
AI_DEFENDER_ENFORCE_ENABLED=true
AI_DEFENDER_SAMPLE_RATE=0.1
AI_DEFENDER_AUTO_REGISTER=true
AI_DEFENDER_TIMEOUT=2
AI_DEFENDER_BATCH_SIZE=100
Enforcement Modes
Every enforcement action is opt-in. By default, the connector observes only. No traffic is ever blocked until you:

Create a policy in your Ulinzipro dashboard

Approve the resulting actions (for block actions — see below)

Wait for ai-defender:sync to pull the rules (≤60 seconds)

Available actions
Action	Behavior	Approval required?
Observe	Report only, no action on your site	No
Allow	Explicitly allow (overrides broader denies)	No
Challenge	JS/cookie challenge — bot must prove itself	No (reversible)
Rate limit	Limit requests per IP per minute	No (reversible)
Block	Reject all requests with HTTP 403	Yes — requires your approval in the dashboard
Why block requires approval
Block is irreversible — the blocked IP can't access anything. If a legitimate customer's IP gets blocked by mistake, they can't access your site until you lift the block. Human review catches mistakes before they impact real users.

Block actions queue in your dashboard's Enforcement Queue tab. Click Approve to activate.

Fail-open guarantee
If Ulinzipro becomes unreachable:

Your site continues serving normally

New events are dropped (not buffered indefinitely)

The last-known block list stays active for 5 minutes (cache TTL)

After 5 minutes with no sync, all enforcement stops — your site reverts to normal operation

Ulinzipro outages never take down your site. This is a hard design principle.

Advanced Usage
Attach middleware manually to specific routes
If auto_register_middleware is false, attach the middleware explicitly:

php
// In routes/web.php or a specific controller
Route::middleware('ai-defender')->group(function () {
    Route::get('/shop/{product}', [ProductController::class, 'show']);
});

// Or in a controller
public function __construct()
{
    $this->middleware('ai-defender');
}
The aliases available:

ai-defender — observation only (ObserveRequests)

ai-defender-enforce — enforcement only (EnforceRequests)

If you want both, use both:

php
Route::middleware(['ai-defender-enforce', 'ai-defender'])->group(...);
Exclude specific paths
Edit config/ai-defender.php:

php
'except' => [
    'health',
    'up',
    'api/webhooks/*',           // Third-party webhooks
    'admin/*',                   // Your admin panel
    'stripe/*',                  // Payment provider callbacks
    'telescope/*',
    'horizon/*',
    '_debugbar/*',
],
Adjust sample rate
The default is 10% (0.1). For high-traffic sites, reduce it:

env
AI_DEFENDER_SAMPLE_RATE=0.05   # 5%
For testing, force 100%:

env
AI_DEFENDER_SAMPLE_RATE=1.0
Rule of thumb: bots repeat. 10% is enough to identify bot patterns. 1% works for sites with thousands of bot requests per minute.

Local development
env
AI_DEFENDER_ENABLED=false
This completely disables the connector. No events sent, no overhead.

Or — point to a local Ulinzipro instance:

env
AI_DEFENDER_ENDPOINT=http://127.0.0.1:8000/api/ai/ingest/event
Verify the connector is working
bash
php artisan ai-defender:sync
Expected output:

text
Synced: 0 blocked IPs, 0 rate limits.
Check your Ulinzipro dashboard's Crawlers page after a few page visits — you should see your requests appear within 5-10 seconds.

Security & Privacy
What we collect
Per request, the connector sends only:

Source IP (raw or anonymised, based on your settings)

HTTP method (GET, POST, etc.)

Path (path only, not query string by default)

Full User-Agent string

Referer host (host only, not full URL)

Response status code

Response time in milliseconds

Response size in bytes

Allowlisted headers only: Accept, Accept-Language, Accept-Encoding

What we never collect
Passwords — never

Session cookies — never

Authorization tokens — never

Request bodies — never

Query strings — never (only whether one was present)

Response bodies — never

PII — no form data, no uploaded files, no authentication state

Data retention
Your data retention depends on your plan:

Plan	Crawler events	Profiles	Security events	Audit logs
Starter (Free)	30 days	90 days	90 days	24 months
Personal	30 days	12 months	12 months	24 months
Business	90 days	12 months	12 months	24 months
Enterprise	180 days	12 months	24 months	24 months
You can delete all your data at any time from the dashboard.

How the connector authenticates
Outbound (to Ulinzipro): Bearer token (aiconn_...), HTTPS only in production

Inbound (from Ulinzipro): None. The connector polls Ulinzipro; Ulinzipro never calls your site.

Recommended production hardening
HTTPS only: the connector requires https:// endpoint in production

Restrict .env access: the token is a secret — never commit it

Rotate credentials periodically: rotate tokens from your dashboard every 90 days

Enable enforce_enabled only after policy review: start with observation, add enforcement once you trust the classifications

Troubleshooting
Events aren't appearing in the dashboard
Check .env — is AI_DEFENDER_TOKEN set?

Check the token prefix — it should start with aiconn_

Check the endpoint — is the site reaching https://ai.ulinzipro.com?

Check Laravel logs: tail -f storage/logs/laravel.log | grep "AI Defender"

Most common cause: the middleware isn't auto-registering because auto_register_middleware is false and the middleware wasn't attached manually. Set it to true in config/ai-defender.php.

ai-defender:sync fails
text
Synced: 0 blocked IPs, 0 rate limits.
This is success, not failure. It means the sync worked and there are currently 0 active enforcement actions. If you've created policies but don't see enforcement, check that:

The policy status is active, not draft

The policy matches real traffic (check match conditions)

Block actions are approved — pending blocks don't enforce

If the sync returns an error:

text
Sync failed: HTTP 401
Your token is invalid or revoked. Get a fresh token from the dashboard.

Site slows down
The middleware is designed to add zero perceived latency — observation happens after the response is sent.

If you experience slowdowns:

Reduce sample_rate to 0.05 or 0.01

Increase batch_size to 200 or 500

Verify fastcgi_finish_request is available (PHP-FPM only, not Apache mod_php)

On shared hosting without FPM, the deferred flush falls back to register_shutdown_function — still fast, but check your server logs

Enforcement blocks legitimate traffic
If real users are being blocked:

Immediately: disable enforcement in .env — AI_DEFENDER_ENFORCE_ENABLED=false — this stops all blocking on the next request

Review your policies in the dashboard

Check the Enforcement Queue for pending block actions — reject any that look wrong

Add allowlist rules for specific IPs/user agents

The connector is fail-safe by design. No block happens without your explicit approval for that specific IP.

Compatibility
Laravel: 11.x, 12.x

PHP: 8.2, 8.3, 8.4

Server: PHP-FPM recommended. Works with Apache mod_php (slightly slower flush). Not compatible with FrankenPHP or Swoole without fastcgi_finish_request polyfill.

Cache driver: Any Laravel cache driver works (file, redis, memcached, database)

Queue driver: Not required — the connector uses deferred execution, not queues

Uninstalling
bash
composer remove ulinzipro/ai-defender-connector
And remove these from your config:

AI_DEFENDER_* lines from .env

Schedule::command('ai-defender:sync') from routes/console.php

config/ai-defender.php (if published)

That's it. No database changes, no schema migrations, no leftover tables. The package is entirely stateless on your side.

Contributing
Issues and pull requests welcome at github.com/ulinzipro/ai-defender-connector.

Before submitting a PR:

bash
composer test
composer format
Security
If you discover a security vulnerability, please email security@ulinzipro.com instead of opening a public issue.

License
MIT License. See LICENSE for details.

Support
📚 Documentation: ai.ulinzipro.com/docs/connector

🐛 Issues: github.com/ulinzipro/ai-defender-connector/issues

💬 Support: support@ulinzipro.com

🏢 Company: Ulinzpro Industries Limited

Built with care in Kenya 🇰🇪 by Ulinzpro Industries Limited.