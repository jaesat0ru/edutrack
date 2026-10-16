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

This command is idempotent and writes the `users` and `subjects` collections using
stable document IDs. It removes the obsolete `team-alpha` sample workgroup and
the legacy `design-database` task from the top-level and nested task locations if
they remain from an earlier seed. It does not run SQL migrations.

Workgroups created from the lecturer dashboard are saved in both the SQL database
and Firestore. Their Firestore document IDs use the `sql-{id}` format and contain
the subject, student roster, and lecturer ID.

Existing task documents in the former top-level `Tasks` collection can be validated
with `php artisan firestore:tasks-to-workgroups`. After confirming the reported count,
run `php artisan firestore:tasks-to-workgroups --force` to copy each task into its
resolved workgroup's `tasks` subcollection and delete its source document. A failed
or unresolved transfer raises an error; source documents are deleted only after the
nested write succeeds.

The Firestore PHP client must be installed before running the command:

```powershell
composer require google/cloud-firestore
```

The seeder is idempotent. Re-running it updates the records identified by their stable email addresses, subject code, workgroup name, and task title instead of creating duplicates.

## Accounts

All seeded accounts use the password configured by `FIRESTORE_SEED_PASSWORD` for local development only.

| Role | Email |
|---|---|
| Admin | `admin@edutrack.test` |
| Lecturer | `lecturer@edutrack.test` |
| Team Leader | `leader@edutrack.test` |
| Team Member | `member@edutrack.test` |

The seeded dataset includes one subject, one workgroup, one team member assignment, and one task assigned to that member. Do not use these credentials outside a local development environment.
## Presentation demo data (MySQL)

```bash
php artisan migrate:fresh
php artisan db:seed --class=DemoSeeder
```

Local environment only (`APP_ENV=local`). All demo accounts share the password in `DEMO_SEED_PASSWORD` (set it in your ignored `.env`; if it is missing the seeder uses a local-only default printed in `database/seeders/DemoSeeder.php`). Never use these accounts or that password in production.

| Role | Email | Notes |
|---|---|---|
| Admin | admin@edutrack.test | choose **Admin** on the login page |
| Lecturer | lecturer@edutrack.test | owns subject WAD201 and the three groups |
| Alpha Team leader | aina@edutrack.test | members: bala, chen, danish. Danish did nothing (0%), Chen is waiting for review, so the final file is still locked |
| Beta Team leader | emir@edutrack.test | members: farah, gopal, hana. Everything approved, final PDF submitted |
| Gamma Team leader | irfan@edutrack.test | members: julia, kumar, lina. Final PDF is almost identical to Beta's, so plagiarism is high |

All student accounts use the **Student** option on the login page.
