# Production deployment checklist

## HTTPS behind Cloudflare or another reverse proxy

CodeIgniter 4.7.7 only trusts X-Forwarded-Proto: https when the direct peer (REMOTE_ADDR) matches an entry in Config\\App::$proxyIPs.

- The application already trusts the published Cloudflare proxy ranges.
- If the hosting provider adds another reverse proxy between Cloudflare and PHP, add only the exact IP addresses/CIDRs supplied by the hosting provider to APP_TRUSTED_PROXY_IPS in the production .env.
- Separate entries with commas, for example: APP_TRUSTED_PROXY_IPS = "10.0.0.12,2001:db8::/32" (replace these documentation-only examples with the real addresses).
- Never trust all addresses (0.0.0.0/0 or ::/0) and never disable secure cookies to hide the exception.
- Keep the public app.baseURL set to the canonical https://... URL.

The extra proxy list is intentionally explicit: trusting arbitrary forwarded headers would allow clients to spoof HTTPS detection and client IP information.

## Atomic rate-limit table

The migration 2026-12-22-000002_CreateSecurityRateLimits creates security_rate_limits. Deployments should still run migrations from the htdocs directory:

```sh
php spark migrate --all
```

As a deployment-safety fallback, AtomicRateLimiter now creates this one table with an idempotent Forge operation on first use if the migration was not run. The database account must therefore have permission to create tables. This fallback does not run arbitrary application migrations.

## Post-deployment smoke tests

1. Open the production site over HTTPS and confirm authentication/session cookies are accepted.
2. Open several item pages and run the availability check (/q).
3. Confirm security_rate_limits exists and that repeated requests are rate-limited rather than returning HTTP 500.
4. Trigger one controlled automatic bug report and verify that a 429 from the reporting endpoint does not generate another bug report.
