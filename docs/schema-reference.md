# EduTrack Schema Reference

## Tables

> The application currently reads and writes its operational data through Laravel's SQL/Eloquent layer. Firestore demo fixtures are seeded separately and are not yet used by login or application workflows. Do not treat Firestore as the production source of truth until the repository and authentication migration is complete.

### users

Stores authenticated users and their application role. The agreed role values are `admin`, `lecturer`, `team_leader`, and `team_member`.

### subjects

Stores subject code, name, optional description, assigned lecturer, credit count, and semester.

### workgroups

Belongs to a subject. It may reference one lecturer and one team leader, and has many team members through `workgroup_user`.

### tasks

Belongs to a workgroup and may be assigned to one user through `assigned_to`.

### reports

Belongs to a workgroup and may reference the user who generated it through `generated_by`.

### plagiarism_checks

Belongs to a report and stores similarity results and optional JSON details.

### progress_trends

Belongs to a workgroup and stores a dated completion percentage.

### academic_records

Stores dated CGPA snapshots for a student. The pair `user_id` and `recorded_at` is unique, so a lecturer's same-day correction updates that day's snapshot.

### history_events

Belongs to a user (optionally a workgroup) and stores one entry of the Academic History Log: `type` (deadline, plagiarism, cgpa, report, contribution, academic_risk), `title`, and `message`.

### workgroup_user

Pivot table connecting users to workgroups as team members. The pair `workgroup_id` and `user_id` is unique.

## User settings columns

`users` also stores `cgpa_goal` (decimal, nullable) and the notification preferences `notify_deadlines`, `notify_plagiarism`, `notify_contribution`, `notify_academic_risk`, `notify_email` (booleans). `reports.extracted_text` caches the plain text of an uploaded report for similarity checks.

## Relationships

- `Subject` has many `Workgroup` records.
- `Subject` may belong to a lecturer.
- `Workgroup` belongs to `Subject`, `User` as lecturer, and `User` as team leader.
- `Workgroup` belongs to many `User` records as members.
- `Workgroup` has many `Task`, `Report`, and `ProgressTrend` records.
- `Task` belongs to `Workgroup` and its assigned `User`.
- `Report` belongs to `Workgroup` and its generating `User`, and has one `PlagiarismCheck`.
- `PlagiarismCheck` belongs to `Report`.
- `ProgressTrend` belongs to `Workgroup`.
- `AcademicRecord` belongs to a student `User`.

## Academic-risk thresholds

A student is marked `At Risk` when any trigger is met: CGPA drops by at least 0.20 points between the two latest records; at least two assigned tasks are overdue and incomplete; or the student's contribution is below 25% while they have assigned work. These risk details are included in the lecturer workgroup monitoring response under `members[].academic_risk`, with a summary in `alerts[]`.