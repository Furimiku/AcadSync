# Centralized Academic Scheduling and Faculty Workload Management System

**Institution:** NEUST Peñaranda Off-Campus\
**Project type:** Web-based academic scheduling and document generation
system\
**Status:** Planning / initial development specification

## Overview

The system centralizes weekly academic schedules and uses one approved
schedule dataset to produce Room Utilization, Official Time, Student
Program, and Faculty Program outputs.

Its primary purpose is to reduce manual encoding errors and prevent
overlapping faculty, room, and section schedules before a schedule is
saved.

## Recommended technology stack

-   Normal PHP 8.3 or newer (no PHP application framework)
-   MySQL 8
-   PDO with prepared statements
-   Server-rendered PHP templates and partials
-   Bootstrap
-   Vanilla JavaScript for lightweight interactions
-   FullCalendar for weekly timetable views
-   Dompdf for PDF generation
-   PhpSpreadsheet for spreadsheet exports
-   PHPUnit or project-specific tests
-   Git and GitHub for version control

## Core modules

1.  Dashboard
2.  Schedule Management
3.  Room Utilization
4.  Official Time Records
5.  Student Program
6.  Faculty Program
7.  Master Data Management
8.  Document Center
9.  Audit and Schedule Change History

## Important business rules

-   The regular timetable runs Monday through Saturday.
-   The visual timetable uses 30-minute increments.
-   Each schedule stores exact start and end times.
-   A subject may have multiple faculty members.
-   Faculty, room, and section overlaps must be blocked.
-   Only authorized administrators can create, edit, delete, and publish
    schedules.
-   Schedules recur weekly within an academic period unless a future
    requirement introduces exceptions.
-   Subject duration can be fixed or calculated using an
    institution-approved unit conversion policy.
-   Official time records are generated from approved teaching
    schedules; they are not proof of actual attendance unless an
    attendance feature is separately implemented.

## Documentation index

-   [Product requirements](PRODUCT_REQUIREMENTS.md)
-   [Architecture](ARCHITECTURE.md)
-   [Database design](DATABASE_DESIGN.md)
-   [Scheduling and conflict rules](SCHEDULING_RULES.md)
-   [Document generation](DOCUMENT_GENERATION.md)
-   [Development plan](DEVELOPMENT_PLAN.md)
-   [Testing plan](TESTING_PLAN.md)

## Development principle

Encode a class schedule once. Every timetable and report should read
from the centralized schedule data rather than maintaining separate
copies.
