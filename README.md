# Ulinzipro AI Defender â€“ Laravel Connector

The official Laravel connector for Ulinzipro AI Defender. Observe website traffic, report request metadata, and optionally enforce centrally managed IP blocking and rate-limit policies.

**Website:** https://ai.ulinzipro.com
**Documentation:** https://ai.ulinzipro.com/docs
**Source:** https://github.com/ulinzipro/ai-defender-connector

## Requirements

- PHP 8.2 or later
- Laravel 11 or 12
- Composer
- A Ulinzipro AI Defender account and connector token

## Installation

Install through Composer:

```bash
composer require ulinzipro/ai-defender-connector
```

Laravel package discovery registers the service provider automatically.

Publish the configuration:

```bash
php artisan vendor:publish --tag=ai-defender-config
```

## Configuration

Add the following variables to your `.env` file:

```dotenv
AI_DEFENDER_TOKEN=your_connector_token
AI_DEFENDER_ENDPOINT=https://ai.ulinzipro.com/api/ai/ingest/event
AI_DEFENDER_ENABLED=true
AI_DEFENDER_ENFORCE_ENABLED=false
AI_DEFENDER_SAMPLE_RATE=0.1
AI_DEFENDER_AUTO_REGISTER=true
AI_DEFENDER_TIMEOUT=2
```

Obtain your connector token from your Ulinzipro AI Defender dashboard.

### Configuration reference

| Setting | Default | Description |
|---|---|---|
| `token` | None | Connector authentication token |
| `endpoint` | Ulinzipro ingestion URL | Event ingestion endpoint |
| `enabled` | `true` | Enables or disables observation |
| `enforce_enabled` | `false` | Enables enforcement when explicitly set |
| `sample_rate` | `0.1` | Fraction of requests observed |
| `auto_register_middleware` | `true` | Automatically registers web middleware |
| `timeout` | `2` | HTTP request timeout in seconds |
| `except` | Configured paths | Paths excluded from observation |

**Important:** Enforcement is disabled by default. Review your policies before enabling it.

## How it works

The connector has two main middleware components:

### 1. Request observation

`ObserveRequests` collects request metadata and schedules event delivery through Laravel's application termination callback.

Observation can be disabled using:

```dotenv
AI_DEFENDER_ENABLED=false
```

The sample rate controls how many eligible requests are observed.

For example:

```dotenv
AI_DEFENDER_SAMPLE_RATE=0.1
```

This samples approximately 10% of eligible requests.

### 2. Policy enforcement

`EnforceRequests` checks locally cached policies and supports:

- **Block:** Rejects matching IP addresses with HTTP 403.
- **Rate limit:** Rejects requests exceeding a configured IP-based limit with HTTP 429.

Enforcement is opt-in:

```dotenv
AI_DEFENDER_ENFORCE_ENABLED=true
```

Only enable this after reviewing the policies and testing your deployment.

The connector does not currently implement browser challenges.

## Middleware registration

Automatic registration is enabled by default.

The connector adds observation middleware to Laravel's `web` middleware group. Enforcement middleware is added only when enforcement is enabled.

To disable automatic registration:

```dotenv
AI_DEFENDER_AUTO_REGISTER=false
```

You can then register middleware manually:

```php
use Illuminate\Support\Facades\Route;

Route::middleware(['ai-defender'])->group(function () {
    // Routes to observe
});
```

For routes where enforcement is intentionally enabled:

```php
Route::middleware(['ai-defender-enforce'])->group(function () {
    // Routes subject to cached enforcement policies
});
```

## Policy synchronisation

Synchronise policies from Ulinzipro:

```bash
php artisan ai-defender:sync
```

The command retrieves active policies and caches supported block and rate-limit rules for five minutes.

For automatic synchronisation, schedule the command using Laravel's scheduler:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('ai-defender:sync')->everyMinute();
```

A failed synchronisation does not immediately clear previously cached policies. Cached entries expire according to their configured lifetime.

## Event data and privacy

The connector reports request metadata, including:

- Event ID
- Source IP address
- HTTP method and path
- Whether a query string is present
- User-Agent
- Recognised claimed crawler identity
- Referring hostname
- Response status
- Approximate response time
- Selected request headers (`Accept` and `Accept-Language`)
- Event timestamp

The connector does not intentionally include request bodies, cookies, passwords, or query-string contents in its event payload.

Source IP addresses and other request metadata may constitute personal data. Configure your deployment and privacy notices accordingly.

## Failure handling

Observation is designed to fail open.

If event construction or delivery fails, the connector should not interrupt the customer's normal request handling.

Event delivery currently sends individual events. It does not provide persistent queuing, guaranteed delivery, automatic retries, or durable batching.

## Excluded paths

The default excluded paths include:

- `health`
- `up`
- `favicon.ico`
- `_debugbar/*`
- `horizon/*`
- `telescope/*`

You can customise these in `config/ai-defender.php`.

## Development and testing

Install development dependencies:

```bash
composer install
```

Run the test suite:

```bash
vendor/bin/phpunit -c phpunit.xml
```

Check PHP syntax:

```bash
find src config tests -name "*.php" -exec php -l {} \;
```

## Current limitations

The current connector release provides:

- Request observation
- Individual event delivery
- Central policy synchronisation
- IP-based blocking
- IP-based rate limiting

The following are not currently provided:

- Persistent event queues
- Guaranteed event delivery or retries
- Browser challenge enforcement
- Durable event batching
- IPv6 CIDR policy matching

## Support

Website: https://ulinzipro.com
AI Defender: https://ai.ulinzipro.com
Documentation: https://ai.ulinzipro.com/docs
Email: info@ulinzipro.com

## License

MIT License. See the repository for license details.
