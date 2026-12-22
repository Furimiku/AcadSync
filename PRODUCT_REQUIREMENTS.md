# Product Requirements

## 1. Purpose

Replace manual preparation and coordination of academic schedules with a
centralized web application that validates schedules and generates the
institution's academic documents.

## 2. Users and permissions

### Administrator

The administrator is the only role authorized to modify scheduling data.

Capabilities: - Manage faculty, rooms, subjects, programs, sections, and
academic periods. - Create and edit course offerings and faculty
assignments. - Create, edit, delete, validate, and publish schedules. -
Generate and download documents. - View audit logs and schedule change
history. - Manage relevant system settings.

### Faculty and program heads

Read-only access may be introduced later if approved by the institution.
They must not be able to modify schedules under the current requirement.

## 3. Functional requirements

### FR-01 Master data

The system shall manage faculty, rooms, programs, sections, subjects,
and academic periods.

### FR-02 Course offerings

The system shall associate a subject with a section and academic period.

### FR-03 Faculty assignments

A course offering or scheduled session shall support one or more
assigned faculty members. Each faculty member shall be validated
independently for conflicts.

### FR-04 Schedule management

The administrator shall create and edit schedules with: - Academic
period - Course offering / section - Room - One or more faculty
members - Day of week - Start and end time - Applicable date range -
Session type (for example, lecture or laboratory) - Delivery mode (for
example, onsite or hybrid), if applicable

### FR-05 Conflict prevention

The system shall block overlapping schedules for: - The same faculty
member - The same room - The same section

### FR-06 Room Utilization

The system shall display room occupancy from Monday to Saturday and
generate a printable room utilization document.

### FR-07 Official Time

The system shall generate faculty daily AM/PM IN and OUT times and total
hours based on approved teaching schedules, subject to institutional
rules.

### FR-08 Student Program

The system shall display and generate a timetable by academic period,
program, year level, and section.

### FR-09 Faculty Program

The system shall display and generate each faculty member's teaching
assignments, days, times, rooms, sections, and workload summary.

### FR-10 Other assignments

The system shall record non-teaching assignments such as research,
extension, consultation, accreditation, and supervision/monitoring where
required by the official form.

### FR-11 Document generation

The system shall provide modern web views and printable PDF versions of
the four document types. Official templates shall retain institutional
headings, timetable structure, and signature areas.

### FR-12 Audit history

The system shall record who changed a schedule, when it changed, and the
before-and-after values.

### FR-13 Publishing

The system should support draft and published schedule states. Only
authorized administrators can publish.

## 4. Non-functional requirements

-   Validate all important data on the server.
-   Use database transactions for schedule writes.
-   Use role-based authorization.
-   Protect forms against CSRF.
-   Use PDO prepared statements for database operations.
-   Keep an audit trail for schedule changes.
-   Support database backup and restoration.
-   Produce readable PDFs suitable for printing.
-   Use responsive layouts for desktop and tablet.
-   Avoid duplicate schedule data across modules.

## 5. Acceptance criteria

A release is acceptable when: - Faculty, room, and section overlaps are
blocked. - Multiple faculty can be assigned to one session. - Editing a
schedule does not conflict with itself. - All four modules show
consistent data from the same schedule records. - Faculty weekly
teaching hours are calculated correctly under approved school rules. -
PDF documents contain the required information and signature spaces. -
Only administrators can modify schedules.
