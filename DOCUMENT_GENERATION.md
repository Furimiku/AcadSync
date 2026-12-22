# Document Generation Specification

## 1. Output principle

The system shall provide: 1. Modern digital views for day-to-day use. 2.
Printable PDF documents that reproduce the institution's approved form
layout.

Generated documents must read from centralized schedule and workload
data. Do not maintain separate manually edited copies.

## 2. Room Utilization

Inputs: - Academic period - Room

Output fields: - Institution and campus heading - Academic year and
semester - Room number - Monday through Saturday columns - Time rows in
30-minute increments - Subject code and name - Section - Faculty
member - Session classification where needed - Prepared by, verified by,
and approved by areas

## 3. Official Time

Inputs: - Academic period - Faculty member

Output fields: - Faculty name - Position - Day - AM IN and OUT - PM IN
and OUT - Daily total hours - Weekly total hours - Certification and
signature areas

Important: The supplied sample appears to be a teaching-time schedule.
Generate values from approved teaching assignments according to the
institution's rules. Do not represent this as actual attendance without
a separate attendance source.

If one faculty member has multiple classes in a day, determine how to
derive AM/PM IN and OUT values. Confirm whether gaps between classes are
included, whether split sessions are allowed, and how overnight or
extended sessions are treated.

## 4. Student Program

Inputs: - Academic period - Program - Year level - Section

Output fields: - Institution and campus heading - Academic year and
semester - Course, year, and section - Monday through Saturday columns -
Time grid - Subject code and name - Faculty member(s) - Room -
Lecture/laboratory designation - Hybrid or other delivery mode

## 5. Faculty Program / Faculty Teaching Load

Inputs: - Academic period - Faculty member

Output fields: - Faculty name - Employment status - Field of
specialization - Weekly timetable - Subject code and name - Section -
Room - Lecture/laboratory designation - Other assignments such as
research, extension, consultation, accreditation, and
supervision/monitoring - Course code, units, and total hours/units
summary as required by the official form

## 6. PDF implementation

Use HTML/CSS templates rendered to PDF using Dompdf.

Create one template per document type. Use print-specific CSS, explicit
page sizes, margins, table widths, and page-break rules.

Keep signature areas blank. Do not insert or imitate signatures or
approvals.

## 7. Spreadsheet exports

Offer Excel exports where useful. Spreadsheet exports should contain the
same approved data as the web and PDF views.

## 8. Verification

Before release, compare generated output with the institution's current
blank forms and have authorized school personnel verify: - Labels and
field order - Time-grid boundaries - Orientation and page size -
Calculated totals - Signature and approval areas - Whether official
logos and letterheads are approved for use
