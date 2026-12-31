# Kandura Showcase Catalog

This catalog is intentionally provisioned separately from the default `DatabaseSeeder`.

## Provisioning

1. Confirm `filesystems.media_disk` (environment variable `MEDIA_DISK`) points to durable public object storage in production.
2. Apply schema changes:

```bash
php artisan migrate --force
```

3. Seed only the showcase catalog:

```bash
php artisan db:seed --class=ShowcaseCatalogSeeder --force
```

The seeder is idempotent. It creates the `Kandura Studio` system customer, enriches or creates 33 bilingual design options, creates 10 showcase design drafts, and stores their media through the configured media disk. It does not assign a customer role, generate an API token, or create login credentials for the system customer.

Do not add `ShowcaseCatalogSeeder` to `DatabaseSeeder`; the default seeder has unrelated provisioning behavior.

## Publishing

All imported designs start with `is_active=false` and `is_public=false`. A Super Admin should review each title, bilingual description, price, selected options, and image before enabling both flags in Admin → Designs. Only active and public designs are returned from the public showcase API.

New designs and options created in the Blade Admin require the matching design create/update/delete permission; Super Admins have an explicit bypass. The system owner is assigned by the server; it is never selected from a form.

## Media and prices

- Two standalone WebP product photographs are included for the white and navy concepts.
- Other seeded product previews and non-color option previews are generated SVG illustrations. Replace them with approved product photography before public promotion.
- Seeded option `price_adjustment` values remain zero. Suggested surcharges are stored in `value.suggested_price_adjustment_aed` as editorial metadata only; a Super Admin must explicitly set an actual price adjustment after approval.
- Media metadata is attached using the existing polymorphic `media` relationship and written to the configured media disk.

## Verification

After running the seeder, verify the following counts in a non-production environment first:

- 1 system customer with phone sentinel `SYSTEM-KANDURA-STUDIO`.
- 33 design options with non-null slugs.
- 10 designs with SKUs beginning with the showcase catalog codes.
- 30 media records for the generated option and design previews.

Repeat the seed command and confirm the counts do not increase. The system customer is hidden from customer administration and excluded from customer login and customer analytics.
