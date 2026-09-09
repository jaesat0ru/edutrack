# Development Seed Data

Run the standard Laravel seeder from the project root:

```powershell
php artisan db:seed
```

To reset the local database and recreate the known development dataset:

```powershell
php artisan migrate:fresh --seed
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