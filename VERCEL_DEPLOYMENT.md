# Merchant Brothers — Vercel Container Deployment

This deployment profile uses the existing PHP 8.2 + Apache Docker application.
It intentionally does not alter the existing Railway Dockerfile or entrypoint.

## Vercel project settings

- Import repository: `krishnayee2276/merchant-brothers`
- Production branch: use `vercel-deploy-prep` for validation first; switch to `main` only after reviewing/merging this branch.
- Framework Preset: **Container**
- Root Directory: `.`
- Build command: leave default/override disabled (Vercel builds the container)
- Output Directory: leave blank
- The root `vercel.json` selects the Container framework.

## Environment variables

Set these in Vercel Project Settings → Environment Variables (Preview and Production as appropriate):

Required database values:
- `DB_HOST` — existing MySQL server hostname
- `DB_PORT` — MySQL port (usually 3306)
- `DB_NAME` — existing database/schema name
- `DB_USER` — database user
- `DB_PASS` — database password

Application/site values:
- `SITE_URL` — public canonical URL. Current application URL helpers and Apache alias expect the `/merchant-brothers` prefix; set this to `https://YOUR-DEPLOYMENT-DOMAIN/merchant-brothers` until URL-prefix refactoring is completed.
- `SITE_NAME` — Merchant Brothers (optional)
- `SITE_TAGLINE` — Precision in Every Industrial Part (optional)
- `SITE_EMAIL`, `SITE_PHONE`, `SITE_ADDRESS` — optional site settings

Do not commit secrets or add DB credentials to this file.

## Existing database prerequisites

- The MySQL host must accept connections from Vercel Container Runtime. If it requires source-IP allowlisting, Vercel Container Runtime currently does not provide static outbound IPs as a general guarantee; verify with the database provider.
- Use a least-privilege MySQL user for the app.
- Keep a verified database backup before deployment.
- Validate PDO connection, product catalogue, login, inquiry insert, email delivery, and admin CRUD against the existing database. Do not run schema-changing actions against production without reviewing them first.

## Existing uploads and local state — deployment blocker / risk

This profile retains the existing `uploads/` and `storage/` paths inside the image to avoid changing the application's code paths. However, Vercel container instances are stateless and local writes are not durable across replacement or scale-out. Existing files copied into the image may be readable, but newly uploaded product images and inquiry attachments can be lost; instances can also have different local contents.

Therefore, keeping current local file storage is only suitable for a short-lived test deployment if uploads are disabled or treated as disposable. A production deployment needs persistent object storage or a host with durable shared storage, plus an application storage adapter.

PHP session files are likewise local to an instance; admin authentication may behave inconsistently when requests reach different instances. Test this explicitly before using the admin panel in production.

## Smoke test checklist

1. Open the deployment root and `/merchant-brothers/`.
2. Confirm static assets, hero video, logos, and product images load.
3. Confirm product listing, filtering, product detail pages, and AJAX search.
4. Confirm admin login/session behavior.
5. Submit a test inquiry and verify database row + email notifications.
6. Test a product image upload and inquiry attachment only in a test environment; verify persistence after instance replacement before production use.
7. Review Vercel runtime logs for PHP/Apache and PDO errors.

## Deployment notes

- Vercel Container Runtime is a beta container deployment option and billed under its runtime pricing model; check the current plan/pricing and runtime limits before launch.
- This branch is a deployment-preparation change, not a claim that the app has been deployed or production-validated.
