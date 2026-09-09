# EduTrack Schema Reference

## Tables

### users

Stores authenticated users and their application role. The agreed role values are `admin`, `lecturer`, `team_leader`, and `team_member`.

### subjects

Stores subject codes, names, and optional descriptions.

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

### workgroup_user

Pivot table connecting users to workgroups as team members. The pair `workgroup_id` and `user_id` is unique.

## Relationships

- `Subject` has many `Workgroup` records.
- `Workgroup` belongs to `Subject`, `User` as lecturer, and `User` as team leader.
- `Workgroup` belongs to many `User` records as members.
- `Workgroup` has many `Task`, `Report`, and `ProgressTrend` records.
- `Task` belongs to `Workgroup` and its assigned `User`.
- `Report` belongs to `Workgroup` and its generating `User`, and has one `PlagiarismCheck`.
- `PlagiarismCheck` belongs to `Report`.
- `ProgressTrend` belongs to `Workgroup`.