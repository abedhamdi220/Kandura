# Durable public and private media on EthioDeploy

Kandura stores customer avatars, customer design images, and design-option images through the media table. Each media row records its storage disk and visibility. Public catalog imagery uses the configured public media disk. Private customer design imagery can use a separate private object-store bucket and is delivered through short-lived signed application URLs.

EthioDeploy rebuilds the PHP container during deployment. Files kept only on its local filesystem are not durable production storage.

## Public media storage

The public media disk is controlled independently through MEDIA_DISK. Local development defaults to public; production should use the configured S3-compatible s3 disk.

~~~dotenv
MEDIA_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=...
AWS_BUCKET=...
AWS_ENDPOINT=...
AWS_URL=...
AWS_USE_PATH_STYLE_ENDPOINT=true
~~~

Use a read-only public bucket policy limited to public media objects, or a read-only CDN in front of the bucket. Set AWS_URL to the public CDN/object origin expected by the provider. Never grant public write access or expose credentials to the browser.

Keep FILESYSTEM_DISK independent; it may remain local for unrelated Laravel files.

## Private Showcase Catalog media

The Super Admin Showcase Catalog Studio uses its own disk and visibility settings.
This allows design previews and design-option artwork to remain in a private
S3-compatible bucket while public showcase APIs return short-lived signed
Laravel media URLs.

For a private Filebase bucket, configure:

~~~dotenv
SHOWCASE_MEDIA_DISK=s3_private
SHOWCASE_MEDIA_VISIBILITY=private
PRIVATE_MEDIA_DISK=s3_private
AWS_PRIVATE_BUCKET=kandura
AWS_DEFAULT_REGION=auto
AWS_ENDPOINT=https://s3.filebase.io
AWS_PRIVATE_ENDPOINT=https://s3.filebase.io
AWS_USE_PATH_STYLE_ENDPOINT=true
PRIVATE_MEDIA_URL_TTL=10
~~~

Set `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY` as secret environment
variables in EthioDeploy. Never put these credentials in source control or
expose them to the browser. The S3 private disk must retain
`visibility=private`; in production, the application rejects local/non-S3
disks and a bucket shared with the configured public media disk.

These settings apply to seeded showcase previews, generated design-option
artwork, and images uploaded by Super Admins in the Showcase Design Studio and
Design Options Studio. The Filebase bucket needs no anonymous/public-read
policy: Laravel streams private objects only through the existing signed
download endpoint.

The default remains `SHOWCASE_MEDIA_VISIBILITY=public` for backward
compatibility. Do not change `MEDIA_DISK` or `FILESYSTEM_DISK` just to enable
private showcase media. Customer avatars and unrelated uploads continue using
their existing media disk.

## Private customer design media

Private design media is deliberately disabled by default to preserve current production behavior until the private bucket is configured and tested. Do not enable it with a local or public bucket.

Configure a separate private bucket using the s3_private disk. It shares the configured S3 credentials and defaults to the regular AWS region/endpoint, but uses a separate bucket name:

~~~dotenv
PRIVATE_MEDIA_DISK=s3_private
PRIVATE_DESIGN_MEDIA_ENABLED=true
PRIVATE_MEDIA_URL_TTL=10

AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=...
AWS_ENDPOINT=...
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_PRIVATE_BUCKET=...
~~~

Optional provider-specific overrides are available as AWS_PRIVATE_REGION and AWS_PRIVATE_ENDPOINT.

The private bucket must have **no anonymous/public read policy**. New customer design uploads use this disk only after PRIVATE_DESIGN_MEDIA_ENABLED=true. In a production environment, the application refuses to place enabled private design uploads on the known ephemeral local, private, or public disks.

Private media URLs retain the existing API url field, but point to a short-lived signed Laravel endpoint (/api/v1/public/media/{media}/download) that streams the object from the recorded private disk. The endpoint rejects unsigned/expired URLs, returns 404 for non-private media, and sends Cache-Control: private, no-store. The default URL lifetime is 10 minutes; set PRIVATE_MEDIA_URL_TTL to a value appropriate for the storefront's image loading behavior.

Public showcase designs may return these short-lived image URLs because the showcase API only returns active public designs. Private customer designs are returned through the authenticated customer API and the existing DesignPolicy; another customer must not receive the private design resource or its signed media URL. A signed media URL is a bearer capability until it expires, so do not log or share it.

Customer avatars and unrelated uploads continue using MEDIA_DISK. Design-option catalogue artwork follows SHOWCASE_MEDIA_DISK and SHOWCASE_MEDIA_VISIBILITY.

## Existing media and safe rollout

The media.disk and media.visibility migrations are backward-compatible:
- A missing disk continues to mean the historical public disk.
- Existing rows receive visibility = public, preserving their current behavior.
- New private design rows record disk = s3_private (or the configured private disk) and visibility = private.

Before enabling private design media in production:

1. Back up the production database and current storage/app/public objects.
2. Configure both public and private buckets. Verify that the public bucket is read-only from browsers and the private bucket rejects anonymous reads.
3. Test private object upload, server-side read/streaming, and deletion against the selected S3-compatible provider without exposing credentials.
4. Inventory existing design media paths. Copy every customer design object to the private bucket while preserving the relative path. Do not change database rows during the copy.
5. Verify every copied object and test the signed application URL from an unauthenticated browser; direct private-bucket URLs must remain inaccessible.
6. Only after the inventory is complete, back up again and update the existing design media rows to the private disk/visibility. First inspect actual polymorphic values and rows, then scope the update to the exact design model type and only paths whose copies were verified.
7. Deploy the code, set PRIVATE_MEDIA_DISK=s3_private and PRIVATE_DESIGN_MEDIA_ENABLED=true, then verify owner access, cross-customer denial, public showcase rendering, and admin behavior.
8. Keep customer avatars and design-option catalogue images on the public disk unless their access requirements are deliberately changed as a separate task.

Do not bulk-copy objects, run a broad UPDATE media, set the feature flag, or change MEDIA_DISK before the backup and object verification steps. Production database migration state and object inventory have not been verified by this code change.

## Compatibility and tests

- The MediaResource response field url is preserved.
- Public media URLs continue to use the disk recorded on each row.
- Private media uses short-lived signed application URLs, including thumbnail URLs.
- Media replacement and deletion remain transaction-safe: new files are cleaned after rollback and old objects are removed only after commit.
- Feature tests must cover disk/visibility selection, signed URL delivery, expired/tampered signatures, public compatibility, and owner-versus-other-customer access.
