# Development Plan

## Phase 1: Foundation

-   Create the PHP application structure and front controller/router.
-   Configure environment variables and MySQL.
-   Configure authentication.
-   Create administrator authorization.
-   Add database schema scripts and seed data.
-   Build the Bootstrap base layout and dashboard.

## Phase 2: Master data

-   Faculty CRUD.
-   Room CRUD.
-   Program and section CRUD.
-   Subject CRUD.
-   Academic period management.
-   Course offerings.
-   Faculty workload records.

## Phase 3: Scheduling

-   Build schedule creation and editing.
-   Add FullCalendar weekly time-grid.
-   Support Monday--Saturday.
-   Add multiple faculty assignment.
-   Support fixed and unit-based duration configuration.
-   Add lecture/laboratory and delivery-mode fields.
-   Add date-range handling.

## Phase 4: Conflict detection

-   Faculty overlap validation.
-   Room overlap validation.
-   Section overlap validation.
-   Self-exclusion during edits.
-   Transaction and concurrency protection.
-   Human-readable conflict details.
-   Automated tests for edge cases.

## Phase 5: Generated modules

-   Room Utilization.
-   Student Program.
-   Faculty Program.
-   Official Time Records.
-   Faculty other assignments and workload summaries.

## Phase 6: Documents

-   Create official PDF templates.
-   Create modern digital print views.
-   Add PDF download.
-   Add Excel export.
-   Verify output against school forms.

## Phase 7: Quality assurance and deployment

-   Functional testing.
-   Security testing.
-   Data integrity testing.
-   User acceptance testing with school personnel.
-   Backup and restore testing.
-   Production deployment.
-   Administrator handover and documentation.

## Suggested first vertical slice

Build one complete workflow before building every module:

1.  Create one academic period.
2.  Add one faculty member, room, subject, and section.
3.  Create a course offering.
4.  Schedule one class.
5.  Attempt to create an overlapping class.
6.  Confirm the conflict is blocked.
7.  Display the saved class in a weekly calendar.

This proves the core architecture early.

## Git workflow

Use feature branches, for example: - `feature/master-data` -
`feature/schedule-management` - `feature/conflict-checker` -
`feature/document-generation`

Commit small, reviewable changes. Keep secrets and `.env` files out of
Git.
