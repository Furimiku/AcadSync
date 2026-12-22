# Testing Plan

## 1. Scheduling conflict tests

  -----------------------------------------------------------------------
  Scenario                            Expected result
  ----------------------------------- -----------------------------------
  Same faculty, exact same time       Block

  Same faculty, partial overlap       Block

  Same room, exact same time          Block

  Same room, partial overlap          Block

  Same section, overlapping subjects  Block

  Different faculty, different rooms, Allow
  different sections                  

  Adjacent classes, one ends when the Allow
  next begins                         

  Schedule edited without changing    Allow
  its time                            

  Schedule overlaps itself during     Must be excluded
  edit query                          

  Faculty member in a multi-faculty   Block
  session already has a conflict      

  Cancelled schedule                  Must not block, according to agreed
                                      policy

  Different non-overlapping academic  Allow
  date ranges                         
  -----------------------------------------------------------------------

## 2. Duration tests

-   Fixed duration produces the configured number of minutes.
-   Unit-based duration uses the approved institutional conversion.
-   End time is later than start time.
-   Actual saved start and end times remain the source for timetable
    display and teaching-hour calculations.

## 3. Workload tests

-   One faculty member with one class.
-   One faculty member with multiple classes in a day.
-   Multiple faculty assigned to one class.
-   Separate lecture and laboratory sessions.
-   Research and extension assignments included in the appropriate
    summary.
-   Gaps between sessions handled according to the school's official
    time policy.
-   Daily and weekly totals match manually verified examples.

## 4. Authorization tests

-   Administrator can create and edit schedules.
-   Unauthenticated user cannot access protected pages.
-   Non-admin user cannot create, edit, delete, or publish schedules.
-   Direct HTTP requests are protected, not merely hidden in the UI.
-   Audit records identify the authenticated administrator.

## 5. Document tests

-   Room Utilization contains the correct room and weekly assignments.
-   Student Program contains only the selected section's schedules.
-   Faculty Program contains all relevant assigned sessions.
-   Official Time reflects approved schedule-derived values and approved
    calculation rules.
-   PDF page orientation, margins, grid, headings, and signature spaces
    are correct.
-   Excel and PDF exports agree with the web view.

## 6. Concurrency tests

Simulate two schedule submissions that attempt to use the same faculty
member, room, or section at overlapping times. Only a valid
non-conflicting result should be committed.

## 7. Acceptance testing

Have the administrator or designated school representative verify the
generated documents and workload rules before the system is treated as
an official source.
