# EduTrack rules (read before every task)

Stack: Laravel + Blade + plain CSS (public/css). Do NOT add new frameworks, npm packages or composer packages unless I ask.

Roles: admin, lecturer, team_leader, team_member. A team leader is decided per workgroup (`workgroups.team_leader_id`); the account role of a student can stay `team_member`. Every route must have auth + role middleware (see routes/web.php and docs/authorization-matrix.md). Every new action needs a Policy/Gate check. A user must never see or edit another group's data.

Data: MySQL/SQL (Eloquent) is the single source of truth. Firestore is only a mirror for lecturer-created workgroups/tasks and must never be required for a page to work.

UI rules:
- Extend resources/views/layouts/app.blade.php for student pages, layouts/admin.blade.php for admin.
- Reuse existing CSS classes (card, card__title, data-table, page-title, not-ready). NEVER edit existing files in public/css. Put new styles in public/css/edutrack-ui.css (or a new file).
- Match the Figma screen I attach. Same colours, spacing, wording.
- Every page needs: empty state message, validation errors shown, success message.

Working rules:
- Make the smallest change that does the job. Do NOT refactor, rename routes, rename tables or touch unrelated files.
- Never edit old migrations. Add a new migration.
- Before changing anything: list the files you will change and wait for my OK.
- After changing: write or update a PHPUnit test, run `php artisan test`, and tell me the result honestly. If a test fails, say so. Do not hide or delete failing tests.
- If you are not sure, ask me. Do not guess.
