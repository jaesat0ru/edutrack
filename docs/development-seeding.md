# Development Seed Data

Run the standard Laravel seeder from the project root:

```powershell
php artisan db:seed
```

To reset the local database and recreate the known development dataset:

```powershell
php artisan migrate:fresh --seed
```

To seed the equivalent development documents into Cloud Firestore, configure the
Firebase service-account credentials and run:

```powershell
php artisan firestore:seed
```

This command is idempotent and writes the `users`, `subjects`, `workgroups`, and
`tasks` collections using stable document IDs. It does not run SQL migrations and
does not remove existing Firestore documents.

The Firestore PHP client must be installed before running the command:

```powershell
composer require google/cloud-firestore
```

The seeder is idempotent. Re-running it updates the records identified by their stable email addresses, subject code, workgroup name, and task title instead of creating duplicates.

## Accounts

All seeded accounts use the password `password` for local development only.

| Role | Email |
|---|---|
| Admin | `admin@edutrack.test` |
| Lecturer | `lecturer@edutrack.test` |
| Team Leader | `leader@edutrack.test` |
| Team Member | `member@edutrack.test` |

The seeded dataset includes one subject, one workgroup, one team member assignment, and one task assigned to that member. Do not use these credentials outside a local development environment.