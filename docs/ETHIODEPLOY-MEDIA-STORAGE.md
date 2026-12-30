# Persistent media storage on EthioDeploy

Kandura stores uploaded customer avatars, design images, and design-option images through the `media` table. Each new media row records the filesystem disk that owns its file. The application resolves the public URL and deletes the file through that same disk; it no longer assumes the default Laravel disk is the media disk.

## Configure production storage

The media disk is controlled independently through `MEDIA_DISK`.

For local development, the default remains `public`:

~~~dotenv
MEDIA_DISK=public
~~~

For production, configure the existing S3-compatible `s3` disk with the bucket credentials and endpoint supplied by your storage provider, then set:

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

Use the exact endpoint, region, bucket, visibility, and URL format required by the chosen S3-compatible provider. Do not copy secret values into GitHub.

Keep `FILESYSTEM_DISK` independent. It may remain `local` for unrelated Laravel files while uploaded store media uses `s3`.

## Public image URL requirement

The current `Media` API resource generates a normal object URL with
`Storage::disk(...)->url(...)`; it does not mint a temporary signed URL.
Storefront images and customer avatars therefore need browser-readable object
URLs. Configure a read-only public bucket policy limited to the media objects,
or place a read-only CDN in front of the bucket and set `AWS_URL` to that
public CDN origin. Do not grant public write access, and never expose the
bucket's access key or secret to the browser.

Do not put private invoices, identity documents, or other sensitive files in
this public-media disk. Those require a separate private disk and an
authenticated or temporary-signed download endpoint.

EthioDeploy rebuilds the PHP container on deployments, so files kept only on the local filesystem do not provide durable production storage. Keep customer media in object storage.

## Existing media migration

The migration adds a nullable `media.disk` column. A null value intentionally means the historical `public` disk, preserving current URLs until the existing assets are copied.

Do not set `MEDIA_DISK=s3` and deploy before preparing the existing assets. To avoid breaking images:

1. Back up the production database and the current `storage/app/public` media files.
2. Configure and test the S3-compatible bucket without changing the existing media rows.
3. Copy every existing `media.file_path` object from the public disk to the bucket, preserving the exact relative path.
4. Verify the copied object paths and public URL behavior.
5. After the new `disk` column exists and the copy is complete, update only the legacy rows whose objects were successfully copied:

~~~sql
UPDATE media
SET disk = 's3'
WHERE disk IS NULL;
~~~

6. Set `MEDIA_DISK=s3`, redeploy, and verify customer avatars, design images, and design-option images from the storefront and admin portal.

Do not run the SQL update before every referenced object has been copied. The application deliberately does not move existing files automatically, because the production bucket credentials and current object inventory are not available to the migration.

## Compatibility and tests

- Existing rows with `disk = NULL` continue to use `public`.
- New media rows use `MEDIA_DISK` and record their disk.
- Replacing an image stores the new file before deleting the previous file.
- URL generation, thumbnail lookup, and deletion use the recorded disk.
- The feature tests cover S3/public disk separation, legacy rows, replacement behavior, and file metadata.
