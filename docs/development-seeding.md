# Development Seed Data

The only seeder is `DemoSeeder` (writes to Firestore, local environment only). Plain `php artisan db:seed` seeds nothing.

All application data is stored in Cloud Firestore (collections `app_*`). There is no MySQL-to-Firestore mirror.

## Presentation demo data (Firestore)

```bash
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

## Running against the Firestore emulator

The emulator needs Java and the Firebase CLI (`npm install -g firebase-tools`).

```bash
firebase emulators:start --only firestore --project edutrack-test
# in another terminal (PowerShell: $env:FIRESTORE_EMULATOR_HOST='127.0.0.1:8080')
FIRESTORE_EMULATOR_HOST=127.0.0.1:8080 php artisan test --filter=FirestoreEmulator
```n
Without `FIRESTORE_EMULATOR_HOST` the emulator tests are skipped. They include `FirestoreEmulatorEndToEndTest`, which logs in as each seeded role and drives the real routes against the emulator. Each emulator test wipes the emulator first. The same variable also makes `php artisan db:seed --class=DemoSeeder` and the app itself use the emulator, so demo data never touches the real project.
