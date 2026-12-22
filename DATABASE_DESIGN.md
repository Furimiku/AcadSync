# Database Design

This is the proposed logical schema. Final migrations should be reviewed
against institutional forms and workload policies before production use.

## 1. Tables

### users

-   id
-   name
-   email
-   password
-   role
-   is_active
-   timestamps

### faculty

-   id
-   employee_number (nullable if not available)
-   full_name
-   position
-   employment_status
-   field_of_specialization
-   is_active
-   timestamps

### programs

-   id
-   code (BSIT, BSBA, BSED)
-   name
-   timestamps

### sections

-   id
-   program_id
-   year_level
-   section_name
-   timestamps

### rooms

-   id
-   room_code
-   building (nullable)
-   capacity (nullable)
-   room_type (classroom, laboratory, etc.)
-   is_active
-   timestamps

### subjects

-   id
-   subject_code
-   subject_name
-   units (decimal)
-   duration_mode (fixed or unit_based)
-   default_duration_minutes (nullable)
-   session_type (lecture, laboratory, or other)
-   timestamps

### academic_periods

-   id
-   academic_year_label
-   semester
-   start_date
-   end_date
-   status
-   timestamps

### course_offerings

Represents a subject offered to a section during an academic period. -
id - subject_id - section_id - academic_period_id - offering_code
(optional) - timestamps

### faculty_loads

-   id
-   faculty_id
-   academic_period_id
-   required_hours (nullable)
-   maximum_hours (nullable)
-   approved_hours (nullable)
-   timestamps

### schedules

-   id
-   course_offering_id
-   room_id (nullable for approved offsite/online cases)
-   day_of_week
-   start_time
-   end_time
-   start_date
-   end_date
-   session_type
-   delivery_mode
-   status (draft, published, cancelled)
-   notes (nullable)
-   timestamps

### schedule_faculty

Pivot table supporting multiple faculty members per schedule. - id -
schedule_id - faculty_id - assignment_role (nullable) - timestamps -
unique constraint on schedule_id + faculty_id

### faculty_other_assignments

-   id
-   faculty_id
-   academic_period_id
-   assignment_type (research, extension, consultation, accreditation,
    supervision_monitoring, other)
-   description
-   units_or_hours (nullable; define meaning with institution)
-   start_date (nullable)
-   end_date (nullable)
-   timestamps

### official_time_records

-   id
-   faculty_id
-   academic_period_id
-   status (draft, reviewed, approved)
-   generated_at (nullable)
-   generated_by (nullable user id)
-   timestamps

### official_time_entries

-   id
-   official_time_record_id
-   day_of_week
-   am_in (nullable)
-   am_out (nullable)
-   pm_in (nullable)
-   pm_out (nullable)
-   total_hours
-   timestamps

### schedule_change_logs

-   id
-   schedule_id
-   changed_by
-   action
-   before_data (JSON)
-   after_data (JSON)
-   created_at

### document_generations

-   id
-   document_type
-   academic_period_id
-   subject_reference (nullable: room, faculty, section)
-   reference_id (nullable)
-   file_path
-   generated_by
-   generated_at

## 2. Relationships

-   Program has many Sections.
-   Section has many CourseOfferings.
-   Subject has many CourseOfferings.
-   AcademicPeriod has many CourseOfferings.
-   CourseOffering has many Schedules.
-   Room has many Schedules.
-   Schedule belongs to one CourseOffering.
-   Schedule belongs to one Room where a physical room is required.
-   Schedule has many Faculty through ScheduleFaculty.
-   Faculty has many Schedules through ScheduleFaculty.
-   Faculty has many FacultyLoads and FacultyOtherAssignments.
-   OfficialTimeRecord has many OfficialTimeEntries.

## 3. Important design notes

-   Store exact start and end times, not one database row per 30-minute
    cell.
-   Store a day-of-week value for recurring weekly schedules.
-   Store applicable date ranges so schedules from different academic
    periods do not collide.
-   Use foreign keys and indexes on academic_period_id, day_of_week,
    room_id, course_offering_id, and faculty assignment foreign keys.
-   Do not store calculated totals as the only source of truth.
    Recalculate them from schedule data and approved policies.
-   Consider a separate `schedule_sessions` or session-component table
    if lecture and laboratory portions have different faculty, rooms, or
    times.
-   Decide whether a room is mandatory for hybrid, online, or offsite
    classes before making room_id non-nullable.

## 4. Multiple faculty

Use the `schedule_faculty` pivot table. Each faculty member attached to
a schedule must independently pass faculty conflict validation.

If two faculty members teach different portions of a subject at
different times, represent those as separate schedule records rather
than attaching both to one shared session.

## 5. Data integrity

Use database transactions for schedule creation and updates. The
application must check conflicts within the transaction. For concurrent
administrators, use a reliable locking strategy around the relevant
academic-period scheduling operation; ordinary pre-save checks alone can
race.
