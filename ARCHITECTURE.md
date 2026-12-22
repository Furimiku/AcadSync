# System Architecture

## 1. Architecture style

Use a modular monolith written in normal PHP (no framework). The
application is deployed as one web application, with clear separation
between request handlers, services, repositories/models, authorization,
and reusable PHP templates.

A separate frontend application or microservices architecture is not
required for the initial release.

## 2. Logical architecture

```mermaid
flowchart TD
    A[Administrator Browser] --> B[Front Controller and Routes]
    B --> C[Request Handlers and Controllers]
    C --> D[Application Services]
    D --> E[Scheduling Validation Service]
    D --> F[Workload Calculation Service]
    D --> G[Document Generation Service]
    D --> H[Repositories and PDO Queries]
    E --> H
    F --> H
    G --> H
    H --> I[(MySQL Database)]
    C --> J[PHP Templates and Partials]
    J --> K[Bootstrap CSS and JavaScript]
    J --> L[FullCalendar]
```

## 3. Suggested application layers

### Front controller and routes

Route requests to handlers, initialize shared configuration and sessions,
apply authentication/authorization middleware, and provide consistent
error handling.

### Request handlers/controllers

Receive HTTP requests, authorize the user, validate input, call services,
and render templates or responses.

Suggested handlers/controllers: ScheduleController,
FacultyController, RoomController, SubjectController,
SectionController, CourseOfferingController, ReportController,
and DocumentController.

### Services

Keep business rules out of request handlers.

Suggested services: ScheduleService, ConflictChecker,
WorkloadCalculator, OfficialTimeGenerator, DocumentGenerator, and
SchedulePublicationService.

### Repositories/models

Represent database records and relationships. Repositories should use
PDO prepared statements and contain database access and query logic.

### Authorization

Enforce administrator-only schedule modification on the server.
Authorization checks must not rely on hiding interface controls.

### Views

Use reusable PHP templates for dashboards, forms, calendar pages, and
printable document templates.

## 4. Scheduling write flow

1.  Administrator submits a schedule.
2.  The front controller routes the request and applies authentication
    middleware.
3.  The request handler validates required fields and time ranges.
4.  The application authorizes the administrator.
5.  ScheduleService begins a database transaction.
6.  ConflictChecker checks faculty, room, and section overlaps.
7.  If any conflict exists, the transaction is rolled back and a useful
    error is returned.
8.  If no conflict exists, the schedule and faculty assignments are
    saved.
9.  An audit record is written.
10. Relevant PHP views retrieve the updated schedule data.

## 5. Frontend approach

-   PHP templates and partials: page structure and server-rendered screens.
-   Bootstrap: layout, responsive styling, forms, modals, and navigation.
-   Vanilla JavaScript: menus, filters, modals, and other lightweight
    interactions.
-   FullCalendar: weekly time-grid schedule view.
-   Use server-side validation even when JavaScript performs preliminary
    checks.

## 6. Deployment considerations

Use a supported PHP runtime, MySQL, HTTPS, environment configuration,
scheduled backups, and a production web server. Do not expose database
credentials or private configuration files publicly.

The exact hosting configuration should be selected after the institution
confirms its hosting, network, budget, and data-retention requirements.
