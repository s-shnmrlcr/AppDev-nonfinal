# MSWDO Kabacan Payout Verification System

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Community Need and Problem Identification](#2-community-need-and-problem-identification)
3. [Intended Users and Stakeholders](#3-intended-users-and-stakeholders)
4. [System Features and Functionalities](#4-system-features-and-functionalities)
5. [Complete System Workflow](#5-complete-system-workflow)
6. [Frontend Documentation](#6-frontend-documentation)
7. [Backend Documentation](#7-backend-documentation)
8. [API and Route Documentation](#8-api-and-route-documentation)
9. [Database Documentation](#9-database-documentation)
10. [Authentication, Authorization, and Security](#10-authentication-authorization-and-security)
11. [System Architecture](#11-system-architecture)
12. [Dependencies and Development Tools](#12-dependencies-and-development-tools)
13. [Installation and Setup](#13-installation-and-setup)
14. [Testing and Quality Assurance](#14-testing-and-quality-assurance)
15. [Error Handling and System Limitations](#15-error-handling-and-system-limitations)
16. [Design and Technical Decision Justification](#16-design-and-technical-decision-justification)
17. [Evaluation Against Project Objectives](#17-evaluation-against-project-objectives)
18. [Future Enhancements and Recommendations](#18-future-enhancements-and-recommendations)
19. [Project Directory Structure](#19-project-directory-structure)
20. [Conclusion](#20-conclusion)
21. [References and Technical Resources](#21-references-and-technical-resources)

---

## 1. Project Overview

**Official name:** MSWDO Kabacan Payout Verification System

The application is a Laravel-based web portal for recording beneficiaries, verifying applicant identities and documents, assigning assistance under municipal social-welfare programs, and tracking partial or complete payout releases. It is presented as **“MSWDO Kabacan”** in the interface and uses the **MSWDO Payout Verification** workspace label.

The system replaces or supplements manual masterlists and spreadsheets with a centralized database and authenticated staff workflow. It combines:

- Beneficiary and household masterlists;
- Document and in-person identity review;
- Assistance program and budget management;
- Beneficiary assignments to programs;
- Payout release history;
- Barangay and verification reports;
- Transaction and identity-review audit logs.

### Main objectives

1. Maintain one centralized beneficiary record per registered applicant.
2. Require staff review before a beneficiary is eligible for program assignment.
3. Prevent duplicate assignments and program budget overruns.
4. Record partial and complete assistance releases without exceeding the assigned amount.
5. Preserve staff-attributed audit records for registration, verification, assignments, releases, updates, and deletions.
6. Generate spreadsheet exports for beneficiaries, payouts, and barangay reports.
7. Provide local, on-device face-comparison assistance for identity review without treating the result as final proof.

### Expected benefits

- Faster search and filtering of beneficiary data;
- A traceable record of who performed important actions;
- Improved control over assistance allocation;
- Reduced duplicate beneficiary assignments;
- Clear remaining balances for each assigned payout;
- Readily downloadable reports for administrative use.

---

## 2. Community Need and Problem Identification

Municipal social-welfare operations handle sensitive beneficiary identities, barangay data, assistance programs, and financial payouts. A manual process can make it difficult to determine whether an applicant is verified, whether they already received an assignment, how much of an allocation remains, or who approved a particular action.

The application addresses these needs by maintaining structured records and enforcing implemented business rules:

- Beneficiaries are organized by barangay and sector.
- Verification states distinguish Pending, Verified, Needs Correction, and Rejected applicants.
- Assignment is limited to beneficiaries with `Verified` status.
- A beneficiary cannot be assigned twice to the same program.
- Assignment totals cannot exceed the program budget.
- Payout releases cannot exceed the beneficiary payout balance.
- Confirmation checklists and an available ID document are required for successful verification.
- Transaction logs preserve the responsible staff name and subject record.

This is a practical administrative tool for authorized social-welfare personnel. It does not replace legal identity verification, official disbursement procedures, or external beneficiary eligibility determinations.

---

## 3. Intended Users and Stakeholders

| User or stakeholder | Implemented access | Responsibilities |
|---|---|---|
| Authorized MSWDO administrator/staff | All operational routes inside the `auth` middleware | Log in, manage beneficiaries, review applications, manage programs, record releases, view reports and audit logs |
| Registered user with non-`Admin` role | Login denied by application logic | None: an account must match both an approved email and the `Admin` role |
| Database/system administrator | Server and database setup, not a separate UI role | Configure `.env`, migrations, storage, backups, credentials, and deployment |
| Beneficiary | No direct public account or web interface | Provides data and documents; applicant/claimant identity is acted on by staff |

The implemented role model is not a set of independent Staff/Admin permissions. Login requires:

1. The submitted email to match `MSWD_ADMIN_EMAIL`;
2. Valid account credentials;
3. The authenticated user’s `role` to equal `Admin`.

No public registration, self-service account creation, password reset page, or role management action is implemented. The User Management page is read-only.

---

## 4. System Features and Functionalities

### 4.1 Authentication and sessions

**Purpose:** Restrict every operational page to an authorized administrator.

- `GET /login` displays the login form.
- `POST /login` normalizes email casing and whitespace, validates required fields, checks `MSWD_ADMIN_EMAIL`, runs Laravel `Auth::attempt`, and verifies the `Admin` role.
- Successful login rotates the session ID.
- `POST /logout` logs out, invalidates the session, and rotates the CSRF token.
- Every route except login and logout is protected by the `auth` middleware.
- The login form provides a “Remember me” checkbox.

Relevant files:

- [`AuthController.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/app/Http/Controllers/AuthController.php)
- [`login.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/auth/login.blade.php)

### 4.2 Dashboard

**Purpose:** Provide a live summary of beneficiaries and payouts.

The dashboard calculates:

- Total beneficiaries;
- Verified beneficiaries;
- Pending beneficiaries;
- Released payouts;
- Beneficiary status chart: Verified, Pending, Needs Correction, Rejected;
- Payout status chart: Released, Partially Released, Pending;
- Top eight barangays with beneficiary totals and relative bars;
- Eight latest transaction activity records.

Unknown database statuses are also preserved with a neutral chart color.

Relevant files:

- [`DashboardController.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/app/Http/Controllers/DashboardController.php)
- [`dashboard/index.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/dashboard/index.blade.php)

### 4.3 Beneficiary masterlist

**Purpose:** Centralize applicant demographics, location, sector, family-head data, and verification state.

Implemented actions:

- Search all table text in the browser;
- Filter by barangay, sector, and verification status;
- Add a beneficiary;
- Edit a beneficiary;
- View full beneficiary details;
- Delete an unlinked beneficiary;
- Import a CSV masterlist;
- Export a beneficiary CSV.
- View a restricted uploaded ID document.

The browser filters operate on already loaded table rows; they do not issue server requests or paginate results.

Registration validates:

- Required names and date of birth;
- Male/Female sex;
- Civil status;
- Barangay foreign key;
- Sector value;
- Boolean family-head designation;
- Optional JPG/JPEG/PNG/PDF ID under 10 MB;
- Family-head household and income fields only when `is_familyhead` is true.

Deleting a beneficiary is blocked when linked payout records exist. A beneficiary deleted without payouts is removed, its allowed private ID file is removed, and a transaction audit record is created.

Relevant files:

- [`BeneficiaryController.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/app/Http/Controllers/BeneficiaryController.php)
- [`beneficiaries/index.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/beneficiaries/index.blade.php)
- [`beneficiaries/create.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/beneficiaries/create.blade.php)
- [`beneficiaries/show.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/beneficiaries/show.blade.php)

### 4.4 Family Heads management

**Purpose:** Centralize the `Beneficiary` records that represent registered family heads, including their existing household and economic details.

Family heads are not stored in a duplicate table and are not added through a separate Family Heads form. The module reuses `beneficiaries.is_familyhead = true` and the existing `family_heads` one-to-one relationship. Selecting **Yes** for “Is Family Head” in Add/Edit Beneficiary automatically makes the record appear here. Implemented actions are:

- Server-side search and pagination;
- Barangay, sex, and verification-status filters;
- Review, edit through the Beneficiary form, and remove the family-head designation;
- Filtered CSV export;
- Dynamic barangay options from the `barangays` table.

Deleting a family-head designation does not delete the underlying beneficiary. The controller deletes the optional `family_heads` row and sets `is_familyhead` to false. Deletion is blocked when linked payout records exist.

Relevant files:

- [`FamilyHeadController.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/app/Http/Controllers/FamilyHeadController.php)
- [`family-heads/index.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/family-heads/index.blade.php)
- [`family-heads/show.blade.php`](/C:/Users/Admin/Downloads/AppDev-nonfinal/AppDev/MSWD-System/resources/views/family-heads/show.blade.php)

### 4.5 CSV beneficiary import

The required CSV headers are:

```text
first_name,last_name,date_of_birth,sex,barangay,sector
```

Optional supported headers are `middle_name`, `suffix`, `civil_status`, `contact_number`, `purok`, and `is_familyhead`.

The implementation:

1. Removes a UTF-8 BOM from the first header.
2. Normalizes header and cell whitespace.
3. Maps the barangay name to a barangay ID.
4. Rejects family-head CSV rows; family heads must use the registration form.
5. Validates every row before insertion.
6. Rejects column-count mismatches and more than 5,000 accepted rows.
7. Inserts all rows and audit logs in one database transaction.

CSV formula-like leading characters are prefixed with `'` during export.

### 4.6 Beneficiary verification

A beneficiary initially uses `Pending` status. The detail page allows staff to submit:

- `Verified`;
- `Needs Correction`;
- `Rejected`;
- Personal information, address, classification, and document confirmations.

Remarks are required for `Needs Correction` and `Rejected`. Verification to `Verified` additionally requires an existing private ID file in `beneficiary-ids`.

Only Pending or Needs Correction records can be reviewed. A verified or rejected record cannot be changed by this endpoint. The successful decision and audit entry are saved in one transaction.

### 4.7 Identity verification center

**Purpose:** Record manual, in-person claimant identity review.

Staff workflow:

1. Select a registered applicant.
2. Enter staff name.
3. Start the camera and capture the claimant.
4. Choose a JPG or PNG ID image under 10 MB.
5. Let an advisory local face comparison run.
6. Choose `Matched` or `Not Matched`.

The browser uses `@vladmandic/face-api` and local model files under `public/models/face-api`. It requests exactly one detectable face in each image and uses a Euclidean distance threshold of `0.6`. The interface clearly labels the result as advisory and still requires manual staff selection.

The server validates staff name, beneficiary ID, decision, JPG/JPEG/PNG captured photo, and JPG/JPEG/PNG ID image. Both uploads are stored in `identity-reviews`, and the record plus audit entry are inserted atomically. Image-serving routes are authenticated and require the exact private folder and existing file.

### 4.8 Payout programs

Each program contains:

- Name and description;
- Budget;
- Optional start and end dates;
- Status: `Draft` or `Active`.

Implemented actions are create, edit, delete, search/filter, card/list view, and beneficiary assignment.

A program cannot be deleted while payout records reference it. The management page lists already assigned payouts and only offers verified, unassigned beneficiaries.

Assignment:

1. Validates staff name, fixed assistance amount, and selected beneficiary IDs.
2. Confirms every beneficiary is currently `Verified`.
3. Rejects duplicates within the selected program.
4. Computes existing allocations plus the new allocation.
5. Rejects the operation if the program budget would be exceeded.
6. Creates one payout record per beneficiary with status `Pending`.
7. Generates unique `PAY-YYYYMMDD-<6 chars>` references.
8. Writes one or more transaction audit entries.

### 4.9 Payout release tracking

A payout belongs to one beneficiary and one program and starts as `Pending`. Staff enter a staff name and a positive release amount.

The release controller:

- Locks the payout row for update;
- Summarizes only releases with `Released` status;
- Calculates the remaining balance;
- Rejects amounts above that balance;
- Generates `REL-YYYYMMDD-<6 chars>` references;
- Creates a release with the signed-in user ID;
- Changes the payout to `Partially Released` or `Released`;
- Writes a transaction audit entry.

The application does not implement release cancellation or status changes after creation. A route named `payout-releases.update-status` exists, but no corresponding controller method or UI action currently exists.

### 4.10 Payout list, filtering, and export

The payout page lists reference, beneficiary, barangay, program, amount, status, and a link to release history. Search, program, and status filters run in the browser.

Payout export supports a `program_id` query parameter and streams a CSV containing reference, beneficiary, barangay, program, amount, status, and release date. The page’s program dropdown is client-side; the export button does not append the selected program ID.

### 4.11 Reports

The report page summarizes:

- Total beneficiaries;
- Verified beneficiaries;
- Released payouts;
- Total released amount;
- Per-barangay beneficiary count;
- Per-barangay released payout count.

`GET /reports/export` streams `report-masterlist.csv` with barangay, beneficiaries, verified, released, pending, and percentage release-rate values.

### 4.12 Audit logs

The audit page combines:

- Identity-verification decisions, account, applicant, timestamp, and stored-image links;
- Transaction logs for the latest 500 actions.

Staff can delete an identity audit row and both of its private images. The beneficiary record remains unchanged. The deletion and transaction audit entry are in one database transaction.

### 4.13 User and settings pages

**User Management** is a read-only list of database users. It does not create, edit, disable, assign, or delete accounts.

**Settings** is also read-only. It displays system name, configured email domain, barangay count, and disabled payout-rule indicators.

---

## 5. Complete System Workflow

### 5.1 Initial access

1. `GET /` redirects to `/login`.
2. The staff member enters email and password.
3. Laravel validates required fields and email format.
4. The controller compares the email to `MSWD_ADMIN_EMAIL`.
5. Laravel attempts password authentication.
6. The role must be `Admin`.
7. The session ID is regenerated and the user is sent to the dashboard.

### 5.2 Core workflows

#### Register and verify a beneficiary

```text
Beneficiary form → POST /beneficiaries → validation → optional ID storage
→ beneficiaries + optional family_heads insert → transaction log
→ beneficiary detail page → staff review → PATCH verification
→ status update + remarks + verification audit → eligibility for programs
```

#### Record an identity review

```text
Select applicant and capture/upload images → browser face comparison
→ POST /verification/review → server validation and private file storage
→ identity_verification_logs insert + transaction log
→ audit log and protected image review
```

#### Assign and release assistance

```text
Create Active/Draft program → select verified beneficiaries
→ POST assignment → eligibility, duplicate, and budget checks
→ one payout per beneficiary → payout list
→ open payout → enter amount and staff name
→ POST release → balance lock/check → payout_release insert
→ payout status update + audit log
```

### 5.3 End-to-end flow

```mermaid
flowchart TD
    A[Staff opens site] --> B[Login]
    B -->|authorized Admin| C[Dashboard]
    B -->|invalid or unauthorized| B
    C --> D[Beneficiary Masterlist]
    C --> E[Identity Verification]
    C --> F[Payout Programs]
    C --> G[Payout Releases]
    C --> H[Reports and Audit Logs]
    D --> I[Create or edit beneficiary]
    D --> J[Import or export CSV]
    I --> K[ID document and household data]
    K --> L[Beneficiary review page]
    L -->|Verified| M[Verified beneficiary]
    L -->|Needs Correction| N[Correction required]
    L -->|Rejected| O[Rejected application]
    E --> P[Capture claimant and ID]
    P --> Q[Advisory face comparison]
    Q --> R[Staff decides matched or not matched]
    R --> S[Identity audit record]
    F --> T[Create/update program]
    T --> U[Select verified beneficiaries]
    U --> V[Budget and duplicate checks]
    V --> W[Payout assignments]
    W --> G
    G --> X[Lock payout and check balance]
    X --> Y[Record release]
    Y --> Z[Update payout status]
    Z --> H
```

### 5.4 Exception workflows

- Missing or invalid form fields produce Laravel validation errors and redirect back with old input.
- Records missing by route-model binding or explicit lookup return 404.
- Unauthorized users are redirected to login.
- A verification action on a Verified or Rejected record returns HTTP 409.
- Verification to `Verified` fails if no usable ID exists.
- Program deletion is refused while payout rows reference it.
- Beneficiary deletion is refused while payout rows reference it.
- Duplicate assignments and over-budget allocations return field-specific errors.
- Releases over the remaining balance raise a validation exception.
- CSV import validates every row before any row is inserted.
- Database/file failures are handled by transactions or explicit file cleanup where implemented.
- Identity audit deletion cannot remove the beneficiary, and missing private images do not change the beneficiary.

---

## 6. Frontend Documentation

### 6.1 Frontend technologies

- Blade server-rendered templates;
- HTML5 and JavaScript;
- Tailwind CSS integration through Vite;
- Custom CSS in `resources/css/app.css`;
- Vite 7 and Laravel Vite Plugin;
- Axios package (declared, but no application usage was found);
- `@vladmandic/face-api`;
- Google Fonts DM Sans (network font loading);
- SVG icons embedded in Blade templates.

### 6.2 Frontend architecture

This is server-driven Blade rendering rather than a separate SPA. Controllers read data and return Blade views. Small JavaScript modules implement table filtering, alerts, local timestamps, mobile navigation, and identity review. Page navigation uses named Laravel routes and full HTTP requests.

The shared layout contains the sidebar and navbar. Blade components provide status badges. Page CSS is primarily in the global stylesheet, with a few page-specific style blocks.

### 6.3 UI pages

| Page | Intended user | Main actions |
|---|---|---|
| Login | Authorized Admin | Sign in, remember session |
| Dashboard | Staff/Admin | Review totals and recent activity |
| Beneficiary masterlist | Staff/Admin | Search, filter, add, edit, review, delete, import, export |
| Beneficiary form | Staff/Admin | Register/edit personal and household data |
| Beneficiary detail | Staff/Admin | View data and ID, submit verification decision |
| Family Heads | Staff/Admin | Search, paginate, filter, add, review, edit, remove designation, import, and export |
| Identity verification | Staff/Admin | Select applicant, capture photo, choose ID, decide match |
| Identity review record | Staff/Admin | Inspect saved captured photo and ID image |
| Programs | Staff/Admin | Search/filter, switch view, create/edit/delete |
| Program assignment | Staff/Admin | Assign verified beneficiaries and view assigned payouts |
| Payout releases | Staff/Admin | Search/filter payouts and open release history |
| Payout detail | Staff/Admin | Record partial/full release |
| Reports | Staff/Admin | Review totals and export barangay summary |
| Audit logs | Staff/Admin | Review and delete identity audit logs |
| User Management | Staff/Admin | View read-only account list |
| Settings | Staff/Admin | View read-only configuration summary |

### 6.4 Design and responsive behavior

The interface uses a left sidebar, top navbar, card-based sections, tables, status badges, forms, empty states, and confirmation dialogs. At widths above 900 px the sidebar is fixed in normal layout; JavaScript adds an open sidebar state and backdrop for mobile navigation.

Global layout styling enlarges text for staff readability. The palette is implemented through the CSS classes rather than a separate design system. Loading and success/error feedback use alerts and inline status text.

Accessibility features include semantic forms, labels, `aria-label`, button status text, live/role alerts, alt text for meaningful images, and keyboard-operable controls. Some controls are intentionally read-only or disabled.

### 6.5 Frontend data handling

- Blade receives server-loaded arrays/models.
- Form POST/PUT/PATCH/DELETE submissions include `@csrf`.
- Validation errors render at page level or beside relevant fields.
- Session status messages are shown as success alerts and auto-dismissed after 6.5 seconds.
- Identity review uses `DataTransfer` and canvas-generated JPEG blobs for file submission.
- Table filters operate by setting `row.hidden`.
- Timestamps marked `data-local-datetime` are converted to the browser locale.

### 6.6 Frontend file structure

```text
resources/
├── css/app.css
├── js/app.js
├── js/identity-match.js
└── views/
    ├── auth/
    ├── beneficiaries/
    ├── verification/
    ├── programs/
    ├── payouts/
    ├── payout-releases/
    ├── reports/
    ├── dashboard/
    ├── audit/
    ├── users/
    ├── settings/
    ├── layouts/app.blade.php
    └── components/
```

---

## 7. Backend Documentation

### 7.1 Technologies

- PHP 8.2 or newer;
- Laravel 12;
- Laravel Eloquent;
- Blade;
- SQLite by default;
- Laravel migration and seeder systems;
- Laravel sessions and queue/cache database tables;
- PHPUnit 11.

### 7.2 Request lifecycle

```text
Browser/Blade form
→ web.php route
→ auth middleware when applicable
→ controller
→ Laravel request validation
→ Eloquent/query builder
→ database transaction and/or private file storage
→ transaction audit record
→ redirect or Blade view/file response
→ browser rendering
```

### 7.3 Controllers

| Controller | Responsibility |
|---|---|
| `AuthController` | Login/logout and session regeneration |
| `DashboardController` | Dashboard aggregates and recent activity |
| `BeneficiaryController` | CRUD, document serving, verification, CSV import/export |
| `FamilyHeadController` | Family-head filtering/pagination, review/edit redirection, designation removal, and CSV export |
| `VerificationController` | Manual identity review, private image storage and serving |
| `ProgramController` | Program CRUD and beneficiary payout assignments |
| `PayoutController` | Payout listing and CSV export |
| `PayoutReleaseController` | Payout balance and release creation |
| `ReportController` | Barangay report aggregates and export |
| `AuditController` | Identity and transaction audit display/deletion |
| `UserController` | Read-only user list |
| `SettingsController` | Read-only settings summary |

### 7.4 Important business rules

- A document must exist in `beneficiary-ids` before a beneficiary can become `Verified`.
- Beneficiary verification status changes from Pending/Needs Correction only through the implemented review endpoint.
- Program assignments only include Verified beneficiaries.
- Assignments cannot duplicate for a program/beneficiary pair.
- New program allocations cannot exceed the configured budget.
- Payout release amounts must be positive and cannot exceed the remaining balance.
- Payout status is derived from released/partial totals.
- Beneficiary and program deletions are prevented if payout dependencies exist.
- Beneficiary, family-head, and audit operations use transactions where the controller has related writes.

---

## 8. API and Route Documentation

All “APIs” below are internal Laravel web routes. They use Laravel sessions and CSRF protection rather than bearer/API tokens. Pages are HTML responses or streamed CSV/file responses.

| Method | Route | Purpose | Auth |
|---|---|---|---|
| GET | `/` | Redirect to login | Public |
| GET | `/login` | Login form | Public |
| POST | `/login` | Authenticate Admin | Public |
| POST | `/logout` | End session | Authenticated |
| GET | `/dashboard` | Dashboard summary | Auth |
| GET | `/beneficiaries` | Masterlist | Auth |
| GET | `/beneficiaries/create` | Add form | Auth |
| POST | `/beneficiaries` | Create beneficiary | Auth |
| GET | `/beneficiaries/{beneficiary}/edit` | Edit form | Auth |
| PUT | `/beneficiaries/{beneficiary}` | Update beneficiary | Auth |
| DELETE | `/beneficiaries/{beneficiary}` | Delete beneficiary | Auth |
| POST | `/beneficiaries/import` | CSV import | Auth |
| GET | `/beneficiaries/export` | CSV export | Auth |
| GET | `/beneficiaries/{beneficiary}` | Beneficiary detail | Auth |
| GET | `/beneficiaries/{beneficiary}/document` | Private ID file | Auth |
| PATCH | `/beneficiaries/{beneficiary}/verification` | Review verification | Auth |
| GET | `/family-heads` | Paginated family-head masterlist | Auth |
| GET | `/family-heads/{beneficiary}` | Family-head detail | Auth |
| GET | `/family-heads/{beneficiary}/edit` | Redirect to the beneficiary edit form | Auth |
| DELETE | `/family-heads/{beneficiary}` | Remove family-head designation while preserving beneficiary | Auth |
| GET | `/family-heads/export` | Export family heads with active filters | Auth |
| GET | `/verification` | Identity review page | Auth |
| POST | `/verification/review` | Save identity review/images | Auth |
| GET | `/verification/reviews/{log}` | Saved identity review | Auth |
| GET | `/verification/reviews/{log}/capture` | Captured claimant image | Auth |
| GET | `/verification/reviews/{log}/id-image` | Submitted ID image | Auth |
| GET | `/programs` | Program list | Auth |
| GET | `/programs/create` | Program form | Auth |
| POST | `/programs` | Create program | Auth |
| GET | `/programs/{program}/edit` | Program edit form | Auth |
| PUT | `/programs/{program}` | Update program | Auth |
| DELETE | `/programs/{program}` | Delete program | Auth |
| GET | `/programs/{program}/beneficiaries` | Assignment page | Auth |
| POST | `/programs/{program}/beneficiaries` | Assign beneficiaries | Auth |
| GET | `/payouts` | Payout list | Auth |
| GET | `/payouts/export?program_id=ID` | Payout CSV | Auth |
| GET | `/payouts/{payout}/releases` | Release history | Auth |
| POST | `/payouts/{payout}/releases` | Record release | Auth |
| PATCH | `/payout-releases/{release}/status` | Declared route, no implemented method | Auth |
| GET | `/reports` | Report summary | Auth |
| GET | `/reports/export` | Report CSV | Auth |
| GET | `/audit-logs` | Audit log | Auth |
| DELETE | `/audit-logs/{log}` | Delete identity audit log | Auth |
| GET | `/users` | Read-only users | Auth |
| GET | `/settings` | Read-only settings | Auth |

### Representative request/response behavior

**Create beneficiary**

```http
POST /beneficiaries
Content-Type: multipart/form-data
```

Main fields: `staff_name`, `first_name`, `middle_name`, `last_name`, `suffix`, `date_of_birth`, `sex`, `civil_status`, `contact_number`, `purok`, `barangay_id`, `sector`, `is_familyhead`, optional `id_document`, and family-head fields.

Success: redirect to `/beneficiaries` with status `Beneficiary registered successfully.` Validation: redirect to the form with errors and old input.

**Review beneficiary**

```http
PATCH /beneficiaries/{id}/verification
```

Fields: `verification_status`, `personal_info_checked`, `address_checked`, `classification_checked`, `documents_checked`, and conditionally `remarks`.

Success: redirect to the beneficiary detail page. Status 409: status transition is not allowed.

**Record identity review**

```http
POST /verification/review
Content-Type: multipart/form-data
```

Fields: `staff_name`, `beneficiary_id`, `decision` (`matched` or `not_matched`), `captured_photo`, `id_image`.

Success: redirect to `/verification`. Validation: redirect to the form with errors.

**Assign beneficiaries**

```http
POST /programs/{program}/beneficiaries
```

Fields: `staff_name`, `amount`, `beneficiary_ids[]`.

Success: payout rows and logs are committed; the page displays assignment success. Error: duplicate, unverified, or budget-exceeding input.

**Record payout release**

```http
POST /payouts/{payout}/releases
```

Fields: `staff_name`, `amount`.

Success: redirect to payout release history. Validation: release exceeds balance or amount is invalid.

**Third-party and external integrations**

- No external HTTP API integration is implemented.
- Face recognition models are served locally from the application.
- Google Fonts is a browser-side external font resource.
- Local storage handles private ID and identity review files.

---

## 9. Database Documentation

### 9.1 Database technology

The `.env.example` configures SQLite with database-backed sessions, cache, and queues. Laravel migrations are the source of schema structure. The application can also be configured for another Laravel-supported SQL database through environment settings.

The SQLite file is present at `database/database.sqlite`.

### 9.2 Tables

| Table | Purpose | Important columns |
|---|---|---|
| `users` | Staff accounts | id, name, email unique, password, role, timestamps, remember token |
| `sessions` | Database session storage | id, user_id, IP, user agent, payload, last_activity |
| `password_reset_tokens` | Laravel reset-token storage | email, token, timestamps |
| `cache`, `cache_locks` | Laravel cache storage | key, value/owner, expiration |
| `jobs`, `job_batches`, `failed_jobs` | Queue storage | queue payload, attempts, reservation and failure data |
| `barangays` | Beneficiary location master | id, unique name |
| `beneficiaries` | Applicant masterlist | identity fields, barangay_id, sector, family-head flag, verification status, ID path, review remarks |
| `family_heads` | Optional household/economic data | unique beneficiary_id, household counts, occupation, income, employment |
| `programs` | Assistance programs | name/description, budget, dates, status, legacy compatibility fields |
| `payouts` | Beneficiary-program allocations | unique reference, beneficiary_id, program_id, amount, status, released_at |
| `payout_releases` | Individual release history | payout_id, unique reference, amount, release date, released_by, status |
| `identity_verification_logs` | Identity-review decisions and private image paths | user_id, beneficiary_id, applicant name, decision, image paths |
| `transaction_logs` | Staff-attributed audit trail | user_id, staff_name, action, subject type/id, details |

### 9.3 Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ TRANSACTION_LOGS : creates
    USERS ||--o{ PAYOUT_RELEASES : releases
    USERS ||--o{ IDENTITY_VERIFICATION_LOGS : performs
    BARANGAYS ||--o{ BENEFICIARIES : contains
    BENEFICIARIES ||--o| FAMILY_HEADS : has
    BENEFICIARIES ||--o{ PAYOUTS : receives
    BENEFICIARIES ||--o{ IDENTITY_VERIFICATION_LOGS : is-reviewed
    PROGRAMS ||--o{ PAYOUTS : funds
    PAYOUTS ||--o{ PAYOUT_RELEASES : has-history
```

### 9.4 Relationships and constraints

- `barangays` to `beneficiaries`: one-to-many; deleting a barangay is restricted if beneficiaries exist.
- `beneficiaries` to `family_heads`: one-to-zero-or-one, cascades on beneficiary deletion.
- `beneficiaries` to `payouts`: one-to-many; payout deletion is prevented through beneficiary payout checks/application behavior and migration restrict relation.
- `programs` to `payouts`: one-to-many; program deletion is restricted by application validation.
- `payouts` to `payout_releases`: one-to-many; payout deletion is restricted.
- `users` to payout releases: one-to-many; release account deletion sets `released_by` to null.
- `users` to identity verification logs: one-to-many; user deletion is restricted.
- `beneficiaries` to identity verification logs: one-to-many with nullable applicant reference; deleting a beneficiary nulls the reference.
- `users` to transaction logs: one-to-many; deleting a user nulls `user_id`.
- Payout and release references are unique.
- Barangay names are unique.

The transaction log uses a polymorphic-style pair (`subject_type`, `subject_id`) but is not implemented as Laravel polymorphic Eloquent relations.

### 9.5 Data handling

- Most creation/update operations use Eloquent fillable fields.
- CSV operations use Laravel validation and database transactions.
- Payout release uses `lockForUpdate()` and a database transaction.
- Private files are stored on Laravel’s `local` disk:
  - `beneficiary-ids/<file>`;
  - `identity-reviews/<file>`.
- ID and identity paths are not served unless the exact file folder exists and the file exists.
- Export uses streamed downloads to avoid constructing the entire file in memory.
- CSV exports apply spreadsheet formula protection.

---

## 10. Authentication, Authorization, and Security

### Implemented protections

- Session authentication and `auth` middleware;
- `Admin` role check;
- Approved email check against `MSWD_ADMIN_EMAIL`;
- Password hashing through Laravel Hash and the model password cast;
- Session ID regeneration after login;
- Session invalidation and CSRF token regeneration after logout;
- CSRF tokens on Blade mutating forms;
- Laravel request validation;
- Eloquent parameter binding and query-builder foreign-key validation;
- Blade escaping for rendered values;
- Local private storage for ID/review files;
- Authenticated image/document routes;
- Strict private-folder checks and whitelist for review image columns;
- Cache headers `private, no-store` on identity review images;
- `X-Content-Type-Options: nosniff` on private review images;
- CSV formula injection protection;
- Payout row locking for concurrent balance protection;
- No public registration/self-service account creation.

### Limitations

- There is no role middleware beyond the login check; every authenticated valid Admin can access every route.
- A user who is not in the approved email path cannot log in even if an account exists.
- User Management has no account creation/edit/deletion controls.
- The seeder contains a development password that must be changed before deployment.
- No password-reset UI is implemented.
- `.env.example` does not document `MSWD_ADMIN_EMAIL` or `MSWD_AUTHORIZED_EMAIL_DOMAIN`.
- The face comparison is advisory and uncalibrated, not biometric identity proof.
- Private file deletion cleanup is not guaranteed for every possible post-storage exception.
- No rate limiting is visible on authentication routes.
- No dedicated audit for login/logout is implemented.

---

## 11. System Architecture

```mermaid
flowchart LR
    U[Authorized staff browser] --> L[Login and session]
    U --> V[Blade views and CSS]
    V --> J[JavaScript filters and identity review]
    J -->|HTML form or fetch-free navigation| R[Laravel web routes]
    L --> R
    R --> M[Auth middleware]
    M --> C[Controllers]
    C --> Q[Validation and business rules]
    Q --> E[Eloquent and query builder]
    E --> D[(SQLite/database)]
    C --> S[(Laravel local disk)]
    S --> C
    C --> V
    P[public/models/face-api] --> J
```

The architecture is a conventional monolithic Laravel MVC application:

- Blade is the view and presentation layer;
- routes and controllers handle HTTP;
- Eloquent/query builder handle persistence;
- SQLite/database-backed services provide storage;
- private Laravel filesystem storage holds documents;
- browser JavaScript enhances filtering and identity review.

This is appropriate for the project’s administrative scope because it keeps routes, views, validation, and data relationships together while avoiding unnecessary separate frontend/backend deployments. It also means that server-side authorization and data validation remain central.

---

## 12. Dependencies and Development Tools

### Backend

| Dependency | Version constraint | Purpose |
|---|---|---|
| PHP | `^8.2` | Runtime |
| `laravel/framework` | `^12.0` | MVC, routing, auth, validation, ORM, Blade |
| `laravel/tinker` | `^2.10.1` | Interactive Laravel shell |

### Frontend/build

| Dependency | Version | Purpose |
|---|---|---|
| Vite | `^7.0.7` | Frontend build and development server |
| Laravel Vite Plugin | `^2.0.0` | Integrates Blade assets with Vite |
| Tailwind CSS | `^4.0.0` | CSS tooling/integration |
| `@tailwindcss/vite` | `^4.0.0` | Vite plugin for Tailwind |
| Axios | `^1.11.0` | HTTP package declared by package manifest |
| `@vladmandic/face-api` | `^1.7.15` | In-browser face descriptors and local comparison |
| Concurrently | `^9.0.1` | Runs the combined development processes |

`@vladmandic/face-api` is loaded only when the identity review page initializes face comparison.

### Development and testing

| Dependency | Purpose |
|---|---|
| PHPUnit `^11.5.50` | Automated test runner |
| Faker `^1.23` | Test fixture and factory data |
| Laravel Pail `^1.2.2` | Tail log viewer |
| Laravel Sail `^1.41` | Optional Docker development environment |
| Laravel Pint `^1.24` | PHP formatter |
| Collision `^8.6` | Improved command-line test/error output |
| Mockery `^1.6` | PHP test mocking |

---

## 13. Installation and Setup

### Prerequisites

- PHP 8.2+ with extensions commonly required by Laravel and SQLite;
- Composer;
- Node.js and npm;
- SQLite support in PHP;
- A browser with camera support for the identity review page;
- HTTPS or `localhost` for browser camera access.

### Setup

```bash
git clone <repository-url>
cd MSWD-System
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

For the combined development servers:

```bash
composer run dev
```

This Composer script starts Laravel’s server, queue listener, Pail, and Vite.

### Environment configuration

The default `.env.example` uses SQLite and database-backed sessions, cache, and queues. Create the SQLite database if it does not already exist:

```bash
php artisan migrate
```

Add values for the application-specific login configuration:

```dotenv
MSWD_ADMIN_EMAIL=your-authorized-admin@example.com
MSWD_AUTHORIZED_EMAIL_DOMAIN=@gmail.com
```

If no `MSWD_ADMIN_EMAIL` is configured, seeding falls back to `mswdo.kabacan@gmail.com` but that account should not be considered production-ready. Change the seeded password after first deployment.

### Database seeding

`php artisan db:seed`:

- Creates or repairs the default Admin account;
- Sets the account role to `Admin`;
- Seeds 17 barangay records.
- Uses `admin123` in the current implementation.

The seeder is not recommended as a production credential setup. Replace or remove the hard-coded credential and add a secure account provisioning process.

### Frontend build

```bash
npm run dev
npm run build
```

The Vite input assets are `resources/css/app.css` and `resources/js/app.js`.

---

## 14. Testing and Quality Assurance

### Existing automated tests

- `tests/Feature/BeneficiaryVerificationTest.php`
  - Authenticated beneficiary detail/document access;
  - Registration staff-name requirement;
  - Verified status with document confirmation;
  - Edit/delete audit behavior;
  - Verification route protection;
  - Status transition restrictions;
  - Checklist and available-document requirements;
  - Signed-in staff attribution.
- `tests/Feature/FamilyHeadManagementTest.php`
  - Family-head masterlist excludes ordinary beneficiaries;
  - Registering a beneficiary with “Is Family Head = Yes” creates household data and appears in the family-head masterlist;
  - Removing a family-head designation preserves the beneficiary record.
- `tests/Feature/ExampleTest.php`
  - Basic root login redirect behavior.

Run tests:

```bash
php artisan test
composer test
```

The route map was verified with `php artisan route:list --except-vendor`. The feature suite currently passes the beneficiary test file and 31 of 32 tests in `tests/Feature/ExampleTest.php`. One existing identity-page test fails because it expects the text `No facial recognition`, while the implemented view presents the current live claimant/ID comparison interface.

Running `php artisan test` without a test-suite filter is currently blocked by PHPUnit configuration because `tests/Unit` is not present. Run `php artisan test --testsuite=Feature` to execute the existing feature suite.

No reliable coverage report is present.

### Testing gaps

Automated coverage does not include all modules. Recommended additional feature tests include:

- Login email/role/session behavior;
- Program CRUD and deletion restrictions;
- Budget and duplicate assignment checks;
- Partial and full release overpayment protection;
- CSV import rollback and malformed-header behavior;
- Private file serving and cleanup;
- Identity review image validation;
- Audit deletion;
- Reports and CSV exports;
- Role/middleware authorization;
- Concurrent payout release locking.

---

## 15. Error Handling and System Limitations

### Existing limitations

- The route `/payout-releases/{release}/status` has no `updateStatus` method.
- Payout program filtering is browser-only and loaded rows are not server-paginated.
- Payout export’s `program_id` parameter is functional, but the payout page export button does not include the selected dropdown value.
- User Management and Settings are informational/read-only.
- No public beneficiary registration or beneficiary-facing account exists.
- No registration, password reset, account edit, role assignment, or account disable interface exists.
- The face result is not calibrated or treated as identity proof.
- CSV import excludes family heads, so those records must use the form.
- The current seeder has a known default password.
- No automated test coverage report is available.
- No dedicated background jobs are used by implemented workflows.
- No API resource/JSON API is exposed.
- No pagination is implemented for the beneficiary, program, payout, or audit tables.

### Browser/device limitations

- Camera access requires supported browser permission, HTTPS, or localhost.
- Face comparison requires local models and browser JavaScript.
- The app may fail to compare if the selected images do not contain exactly one detectable face.
- PDF ID documents are accepted for beneficiary registration, but the identity comparison center accepts only JPG/PNG.

### Performance and scaling

- Beneficiary lists and several reports load complete result sets and filter in the browser.
- SQLite is convenient for development and small installations but may need migration and tuning for higher concurrency.
- Private files are on the local filesystem, so replicas or distributed hosts need shared storage.

### Security concerns

- The default seeded credential must be changed immediately.
- Add explicit role middleware for defense in depth.
- Add login throttling/rate limits.
- Use secure, environment-specific secrets and deployment HTTPS.
- Document and secure backup/retention policies for biometric-adjacent captured images.

---

## 16. Design and Technical Decision Justification

### Laravel monolith

**Chosen:** Laravel MVC with Blade.

**Why appropriate:** Laravel provides routing, validation, sessions, migrations, Eloquent, and CSRF protection out of the box, reducing custom infrastructure for an administrative portal.

**Trade-off:** A separate React/Vue front end could offer richer client state, but it would add API and deployment complexity that the current server-rendered workflow does not require.

### SQLite

**Chosen:** SQLite in `.env.example`.

**Why appropriate:** It is easy to install and migrate for academic/local use and already includes a database file.

**Trade-off:** Heavy concurrent write workloads or multi-server deployment may require a server database and shared storage.

### Server-side validation plus browser filtering

**Chosen:** Laravel validation for writes and JavaScript filtering for visible lists.

**Why appropriate:** Mutations remain protected server-side while list navigation remains fast.

**Trade-off:** Browser filtering does not reduce server-loaded row volume and has no pagination.

### Local face assistance

**Chosen:** `@vladmandic/face-api` with locally stored model files.

**Why appropriate:** It allows staff to receive advisory feedback without sending claimant images to a third-party API.

**Trade-off:** It is uncalibrated and can produce false matches/mismatches; it is not a replacement for human review.

### Transaction logs

**Chosen:** Custom `TransactionLog::record()` audit entries.

**Why appropriate:** Domain actions can add staff names and subject references consistently.

**Trade-off:** Subject references are string/integer pairs rather than enforced polymorphic foreign keys.

### Read-only settings and users

**Chosen:** Existing pages display state but do not mutate it.

**Why appropriate:** The current scope includes visibility and prepared control labels without inventing account-management operations.

**Trade-off:** Future maintainers must add forms and authorization before these pages become management tools.

---

## 17. Evaluation Against Project Objectives

### A. Community need and practical value

**Evidence:** Beneficiary, barangay, program, payout, and audit modules connect staff data flows.

**Strength:** Centralizes records that would otherwise be stored in separate lists.

**Weakness:** The system is staff-only and does not provide public beneficiary status or account access.

**Assessment:** It provides practical internal administrative value, but it should not yet be described as a complete public assistance portal.

### B. Core feature completeness

**Evidence:** Full beneficiary registration/review, program assignment, release history, reports, identity review, and audit workflows exist.

**Strength:** Important allocation and balance rules are enforced.

**Weakness:** The settings/user pages are read-only and one payout status route is incomplete.

**Assessment:** Core MSWDO staff workflows are substantially implemented; account-management and full release status management remain incomplete.

### C. Technical implementation

**Evidence:** Laravel routes map to controllers, migrations define relationships, Blade renders views, and key state-changing operations use validation and transactions.

**Strength:** CSRF, auth middleware, password hashing, private file checks, row locking, and CSV export protections are present.

**Weakness:** Authorization is limited to one Admin login rule, account management is absent, and test coverage is narrow.

**Assessment:** A sound academic/prototype foundation exists, with production hardening still required.

---

## 18. Future Enhancements and Recommendations

1. Implement and test the payout release status route or remove it.
2. Add role middleware and separate Staff/Admin capabilities.
3. Implement secure account creation, editing, disabling, and password reset.
4. Remove the hard-coded seed password and force secure credential provisioning.
5. Add server-side pagination and query-based search/filtering.
6. Add login throttling and security event logs.
7. Configure explicit file retention, backup, and deletion policies.
8. Add session timeout and permission checks to sensitive private documents.
9. Add more automated tests for every controller and validation branch.
10. Test face models for a documented, calibrated threshold or replace the advisory with a clearly non-biometric feature.
11. Add export date filters and make the payout UI pass `program_id` to export.
12. Add `.env.example` entries for `MSWD_ADMIN_EMAIL` and `MSWD_AUTHORIZED_EMAIL_DOMAIN`.
13. Improve mobile table handling and keyboard/assistive behavior.
14. Add database backup and restore procedures.
15. Consider PostgreSQL/MySQL for scalable concurrent deployment.
16. Add per-record soft deletes if audit/legal retention requires preserving deleted records.
17. Add privacy notices and authorization controls for stored claimant images.

---

## 19. Project Directory Structure

```text
MSWD-System/
├── app/
│   ├── Http/Controllers/        # Web request and business logic
│   └── Models/                  # Eloquent models and relationships
├── bootstrap/                   # Laravel bootstrapping
├── config/
│   ├── mswd.php                 # Approved Admin email/domain
│   ├── auth.php
│   └── filesystems.php
├── database/
│   ├── database.sqlite          # Default local database
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
│   ├── build/                   # Compiled assets when built
│   ├── images/                  # Branding and UI images
│   └── models/face-api/         # Local face comparison models
├── resources/
│   ├── css/app.css
│   ├── js/app.js
│   ├── js/identity-match.js
│   └── views/                   # Blade pages and components
├── routes/web.php               # Internal web route map
├── tests/Feature/               # PHPUnit feature tests
├── .env.example
├── composer.json
├── package.json
├── phpunit.xml
└── vite.config.js
```

Important directories should not be exposed as public web roots:

- `storage/` and private uploaded files;
- `vendor/`;
- `.env`;
- database configuration.

---

## 20. Conclusion

The MSWDO Kabacan Payout Verification System provides an authenticated staff workflow for centralized beneficiary management and assistance tracking. It connects beneficiary registration, verification, program assignment, payout release, reporting, and audit functions in a Laravel/SQLite application.

The strongest implemented controls are beneficiary verification, assignment duplicate/budget checks, release balance locking, private document handling, transaction audit entries, and CSV export protections. The application does not provide a public beneficiary portal and is not currently complete as a full identity or account-management platform.

Before production use, maintainers should replace seeded credentials, add complete role/account management, resolve the incomplete payout status route, increase test coverage, and establish secure backup, storage, and privacy procedures.

---

## 21. References and Technical Resources

- Laravel 12 Documentation: https://laravel.com/docs
- Laravel Blade: https://laravel.com/docs/blade
- Laravel Authentication: https://laravel.com/docs/authentication
- Laravel Eloquent: https://laravel.com/docs/eloquent
- Laravel Migrations: https://laravel.com/docs/migrations
- Laravel Validation: https://laravel.com/docs/validation
- Laravel File Storage: https://laravel.com/docs/filesystem
- Laravel Sessions: https://laravel.com/docs/session
- Laravel CSRF: https://laravel.com/docs/csrf
- Laravel Testing: https://laravel.com/docs/testing
- Vite: https://vite.dev/
- Tailwind CSS: https://tailwindcss.com/docs
- `@vladmandic/face-api`: https://github.com/vladmandic/face-api
- PHPUnit: https://phpunit.de/documentation.html
