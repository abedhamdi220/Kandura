# One-time production Super Admin provisioning

This procedure is intended for deployments where the host does not provide a
shell or SSH session. It provisions one Super Admin through the normal Laravel
deployment start command.

## Before deploying

Merge the code that adds
`database/seeders/ProductionSuperAdminSeeder.php` into the deployed branch.
The class does not exist on older revisions, so adding its Artisan call before
deploying that code will stop the start-command chain before
`ethiodeploy-start`.

Set these temporary project environment variables:

```dotenv
INITIAL_ADMIN_PROVISIONING_ENABLED=true
INITIAL_ADMIN_EMAIL=your-admin-email@example.com
INITIAL_ADMIN_PASSWORD=use-a-unique-password-of-at-least-16-characters
INITIAL_ADMIN_NAME=Super Admin
```

Do not reuse the old demo password `12345678`. Do not put credentials in the
repository, commit messages, start-command text or logs.

## One-time Free-plan start command

Temporarily use:

```bash
php artisan migrate --force &&
php artisan db:seed --class=ProductionSuperAdminSeeder --force &&
(php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=60 --backoff=5 &) &&
ethiodeploy-start
```

Do not run `DatabaseSeeder`, `UserSeeder` or
`RolesAndPermissionsSeeder` as part of this operation. The dedicated seeder
creates only the current admin permission records and the `super_admin` role,
then assigns that role to the configured account. It does not create demo
customers or other admin accounts and does not synchronize other admin roles.

The seeder requires the explicit provisioning switch, validates the email and
a password of at least 16 characters, and runs inside a database transaction.
If the email already belongs to a regular admin, it aborts without changing
that account. If the email already belongs to a Super Admin, it reuses that
account and does not reset its password.

## Immediately after successful deployment

1. Verify that the site starts and sign in using the configured email and
   password (unless the seeder reported reuse of an existing Super Admin).
2. Remove only the
   `php artisan db:seed --class=ProductionSuperAdminSeeder --force &&`
   segment from the web Start command. Keep migrations, the background queue
   worker and `ethiodeploy-start`.
3. Set `INITIAL_ADMIN_PROVISIONING_ENABLED=false`, then remove the temporary
   `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` and
   `INITIAL_ADMIN_NAME` variables.
4. Trigger a normal deployment and verify that the site starts without the
   provisioning call.

The provisioning seeder is deliberately not part of `DatabaseSeeder` and must
never be added to the routine deployment command.
