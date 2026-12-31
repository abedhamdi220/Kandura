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

The seeder is idempotent. It creates the `Kandura Studio` system customer, enriches or creates 33 bilingual design options, provisions 40 preview-only designs (the original 10 plus 30 manifest records), and attaches 80 design-image media records. It also stores 20 generated media records for non-color option previews, for an expected total of 100 media records in a clean database.

The 30 additional bilingual records are read from the compressed manifest at `database/seeders/data/showcase-designs-30.json.gz`. The 80 source images (40 primary, 40 detail) are packed into `public/assets/showcase/catalog-sprite.webp`; the seeder validates the 1024 × 1280 WebP source and crops individual cells into separate files using GD. The design manifest deliberately contains no customer IDs, size IDs, ratings, or review counts. Option references are resolved by option slug at seed time and fail closed if an option is missing.

Do not add `ShowcaseCatalogSeeder` to `DatabaseSeeder`; the default seeder has unrelated provisioning behavior.

## Preview and publishing safeguards

All 40 imported designs start with `is_active=false`, `is_public=false`, and `size_id=null`. They are owned by the locked system customer. No production seed was run as part of this change.

The supplied images are concept assets, not verified product photography: the pack contains digitally recolored variations and one AI-generated concept. They must remain previews until product accuracy, fabric, tailoring, color fidelity, and rights are reviewed. The seeder does not import the source pack's sample ratings or review counts.

Prices in the manifest are estimates for preview content only, not approved commercial prices. Do not activate, publish, advertise, or use these prices for checkout until reviewed and approved by the business owner.

A Super Admin must review every title, bilingual description, collection, image, price, selected option, size mapping, and commercial representation before enabling either publication flag. Only active and public designs are returned from the public showcase API.

New designs and options created in the Blade Admin require the matching design create/update/delete permission; Super Admins have an explicit bypass. The system owner is assigned by the server; it is never selected from a form.

## Media

- Each design receives two independently stored WebP media files (`showcase/designs/{slug}-primary.webp` and `showcase/designs/{slug}-detail.webp`) through the existing polymorphic `media` relation. The seeder crops 128 × 128 cells from the 8-column, 10-row source image.
- Media records use the real `image/webp` MIME type; no SVG wrapper or external image reference is used.
- The seeder upgrades only its exact legacy placeholder paths. If a design contains any media outside those known seeder-owned paths, the seeder preserves that media and does not replace or supplement it.
- Non-color design-option previews remain generated SVGs. Replace conceptual assets with approved product photography before public promotion.
- Seeded option `price_adjustment` values remain zero. Suggested surcharges are stored in `value.suggested_price_adjustment_aed` as editorial metadata only; a Super Admin must explicitly set an actual price adjustment after approval.

## Verification

Run the following checks in a non-production environment first:

- 1 system customer with phone sentinel `SYSTEM-KANDURA-STUDIO`, no customer role, and no login credentials.
- 33 design options with non-null slugs.
- 40 showcase designs, all owned by the system customer and inactive, unpublished, and without assigned sizes.
- 80 WebP design-image media records plus 20 non-color option-preview media records (100 total in a clean database).
- Every design has a primary and detail preview. Repeating the seeder must not increase design, option, or media counts.
- No showcase ratings or review rows are created.

The system customer is hidden from customer administration and excluded from customer login and customer analytics. Never run this seeder against production until a separate reviewed rollout decision.
