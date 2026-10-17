# Development Seed Data

The only seeder is `DemoSeeder` (MySQL, local environment only). Plain `php artisan db:seed` seeds nothing.

Workgroups, classes and tasks created in the app are mirrored to Cloud Firestore as `sql-{id}` documents by the queue worker. Run `php artisan firestore:mirror-all --prune` to resync everything and delete stale documents.

## Presentation demo data (MySQL)

```bash
php artisan migrate:fresh
php artisan db:seed --class=DemoSeeder
```

Local environment only (`APP_ENV=local`). Every demo account uses the password `password`. Never use these accounts or that password in production.

| Role | Email | Notes |
|---|---|---|
| Admin | admin@edutrack.test | choose **Admin** on the login page |
| Lecturer | lecturer@edutrack.test | owns subject FYP02, class DSWE 5 (all 12 students enrolled) and the three groups |
| Alpha Team leader | aina@edutrack.test | members: bala, chen, danish. Danish did nothing (0%), Chen is waiting for review, so the final file is still locked |
| Beta Team leader | emir@edutrack.test | members: farah, gopal, hana. Everything approved, final PDF submitted |
| Gamma Team leader | irfan@edutrack.test | members: julia, kumar, lina. Final PDF is almost identical to Beta's, so plagiarism is high |

All student accounts use the **Student** option on the login page.
