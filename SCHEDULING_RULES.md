# Scheduling Rules and Conflict Detection

## 1. Timetable rules

-   Regular teaching days: Monday through Saturday.
-   Visual timetable increment: 30 minutes.
-   Store exact start and end times.
-   A schedule is weekly recurring within its applicable date range.
-   A schedule must have an end time later than its start time.
-   Subject duration may be fixed or unit-based.
-   Unit-based duration must use an institution-approved conversion
    rule.
-   Lecture, laboratory, hybrid, online, and other session
    classifications should be configurable as required.

## 2. Overlap condition

Two time intervals overlap when:

``` sql
existing.start_time < new.end_time
AND existing.end_time > new.start_time
```

The records must also match on the applicable day and have overlapping
date ranges.

Date-range overlap can be checked using:

``` sql
existing.start_date <= new.end_date
AND existing.end_date >= new.start_date
```

Handle null end dates explicitly if the system permits open-ended
schedules.

## 3. Required conflict checks

### Faculty conflict

For every faculty member assigned to the proposed schedule, check
whether that faculty member is assigned to another schedule that
overlaps on the same day and applicable dates.

### Room conflict

Check whether the same room is occupied by another schedule during the
overlapping interval.

### Section conflict

Check whether the same section has another course offering scheduled
during the overlapping interval.

## 4. Editing rules

When updating an existing schedule, exclude that schedule's own ID from
conflict queries. Otherwise, it will conflict with itself.

When faculty assignments are changed, validate all newly assigned
faculty members and ensure removed assignments are recorded in the audit
history.

## 5. Transaction and concurrency rules

Perform validation and persistence within a database transaction. Use an
agreed locking strategy so two administrators cannot simultaneously pass
validation and insert conflicting records.

## 6. Other validations

-   End time must be later than start time.
-   Schedule date range must fall within the selected academic period
    unless an authorized exception is supported.
-   Room capacity should be sufficient where enrolment data is
    available.
-   Room type should be compatible with the class requirement.
-   A faculty member must be active and eligible for the assignment.
-   A section must belong to the selected program.
-   Cancelled schedules should not block availability.
-   Draft schedules should be checked against other drafts if the
    institution expects drafts to be conflict-free.

## 7. Conflict response

Return a structured result that identifies: - Conflict type -
Conflicting schedule ID - Subject and section - Faculty or room
involved - Existing time - Proposed time

Do not return only a generic "conflict" message.

## 8. Suggestions

Alternative time suggestions are a later enhancement. A suggested slot
must pass the same faculty, room, section, date, and duration checks as
a normal schedule submission.
