# SEERA ERP
# Current System User Guide

| | |
|---|---|
| **Version** | 1.28 (2 January 2027, saved documents on the equipment, customer and supplier edit forms can be changed, renewed with a replacement file or deleted on save; 1.27 added monthly attendance entry: the whole month of one employee on one screen as hours or check-in / check-out, with its rules; 1.26 added rental contracts and rental timesheets with customer invoicing; 1.25 added attendance pay rules; 1.24 added HR dates, exit / re-entry visas and the attendance sheet) |
| **System state** | Latest guide supplement: 10 November 2026 client-feedback candidate (photos, documents, party-code preview, annual-balance clarification, My Leave and individual permissions). See the November instructions and issue/fix table below. These changes await deployment and client acceptance. Earlier release history follows: Feature branch `feature/seera-connected-workspaces-2026-09-23`, 24 October 2026. ZATCA production-readiness gate: bilingual printable Customer Invoice (FIN-AR-011) sharing the note print layout, with the stored ZATCA QR drawn as a scannable code; certificate-expiry readiness check; production controls verified by tests; Finance VAT-rounding decision document and production-readiness checklist prepared; official SDK still NOT RUN (portal access), company simulation NOT RUN (owner inputs), production NOT ONBOARDED. Earlier, 23 October 2026. Customer Credit Resolution Phase 1 (chapter 9, FIN-AR-010, WF-028): the unapplied credit of a posted credit note is applied to another open invoice of the same customer (AR sub-ledger only, no journal) or refunded from bank / cash (Dr Accounts Receivable, Cr bank / cash), partially and repeatedly, with controlled reversals; no revenue, VAT or ZATCA effect; Customer Credits register, net customer position. Earlier, 22 October 2026. Customer Credit / Debit Notes Phase 1 (chapter 9, FIN-AR-006 … 009, WF-027): AR correction documents against posted customer invoices with their own journal, signed VAT correction, balance application, immutable snapshots, bilingual print view and ZATCA 381 / 383 e-documents on the shared chain; standard and simplified credit and debit notes CLEARED / REPORTED on the ZATCA Developer Portal sandbox on 22 October 2026 (SDK still NOT RUN, production NOT ONBOARDED). Earlier, 17 October 2026. ZATCA e-invoicing Phase 2, sprint 1 and official-validation gate (chapter 14): compliant UBL XML, local validation, cryptographic stamp, Phase-2 QR, hash chain, explicit sandbox / simulation / production environments, owner-controlled onboarding, clearance and reporting client with a truthful state machine (FIN-ZAT-001 … 003, WF-026); ZATCA sandbox submission, SDK validation and production onboarding NOT RUN / NOT YET OPERATIONAL. Earlier, 15 October 2026. Offline Mobile Sync Foundation Phase 1 (chapter 23): GPS check-in / check-out and site expense entry can be captured without a connection and synchronised later through server-validated, replay-safe receipts (MOB-001, WF-025). Earlier state, 12 October 2026: Wave 2 Batches A/B add connected User, Site, Item and Warehouse View/Manage workspaces; Batch C makes the Customer Invoice View a read-only finance document workspace (customer, project, VAT, accounting, receipts, balance / ageing, local e-invoice record, activity, return-to-context); Batch D makes the Employee View an employee-centred HR context page (contract / IQAMA summary, attendance, leave balance, overtime, salary, payroll and activity, each by permission, with register links and return-to-context). GPS Attendance + Geofence Runtime Phase 1 (online mobile web) adds location-validated check-in / check-out for the signed-in employee's own site (HR-ATT-004, WF-020). Payroll → GL Phase 1 (10 October 2026) posts approved payroll runs through the Finance-configured Payroll posting rule (salary expense per employee, payroll payable, deductions), adds the accounting state with Post / Retry / Reverse on the run and a printable payslip (HR-PAY-005, WF-021). Payroll Phase 2 (11 October 2026) adds the salary payment of a posted run from a bank / cash account (Dr payroll payable, Cr bank / cash) with replay protection and reversal, a generic bank transfer export frozen at generation, IBAN validation and masking (WF-022). The Project BOQ / Detailed Budget Engine Phase 1 (11 October 2026) adds budget versions and BOQ lines per project, Set as Current / revisions and Budget vs Actual on the posted ledger (MST-PRJ-006 / 007, WF-023). Equipment & Vehicles Phase 1 (12 October 2026) adds the asset register, project / site assignment history, fuel logs, maintenance records, private documents and Finance posting of equipment cost into the project ledger (EQP-001 … 004, WF-024). Offline attendance, an official Saudi WPS / Mudad file, GOSI, live GPS tracking, budget approval runtime and project scheduling remain NOT YET OPERATIONAL. Approval Runtime supports Purchase Requests, Site Expenses and Supplier Bills. Project Phase B remains PARTIAL beyond expenses. Other modules retain their existing approval behavior. This describes code, not production deployment. |
| **Prepared** | 17 October 2026 |
| **Status** | Current implemented system only. Planned features are not described as available. |
| **Companion files** | [Screen Index](SCREEN-INDEX.md) · [Workflow Index](WORKFLOW-INDEX.md) · [November Instructions](CLIENT-ENTRY-UPDATES-2026-11-10.md) · [Client Issues and Fixes](CLIENT-FEEDBACK-RESOLUTIONS-2026-11-10.md) |

This guide is written for the people who use Seera every day: the Super Admin, the Finance Manager, the HR Manager, Project Managers, Site In-Charges, purchasing and warehouse staff, trainers and new employees. It uses simple English and fictional example data. Every screen has a permanent Screen ID (for example **FIN-AP-002**) so that training material, support requests and later PDF versions can refer to the same page.

## Client entry update — 10 November 2026

Start with [Client Feedback: Issues, Fixes and Screens](CLIENT-FEEDBACK-RESOLUTIONS-2026-11-10.md) for an easy-English table of every reported point, the change made, its screen and how to check it. Follow [November Entry Instructions](CLIENT-ENTRY-UPDATES-2026-11-10.md) for the updated controls and Arabic explanations.

- **Employees and Users:** working private photo upload, preview, replacement and removal. Their photos are managed separately.
- **Customers and Suppliers:** automatic-code preview with an optional manual code; documents can be attached while creating or managing the record. View stays read-only.
- **Equipment:** documents can be attached on Create/Edit; a blank initial meter saves as 0 instead of causing the logged save error.
- **Leave:** only approved Annual Leave reduces the annual balance for its calendar year. My Leave lets a linked employee request leave and see their own history; approval remains separate.
- **Individual permissions:** Super Admin can set reasoned, audited Inherit/Allow/Deny exceptions in User Manage. Deny takes priority; record scope still applies.
- **Still pending:** exact client IBAN confirmation and live review/cleanup of old accounts and master data. The software candidate has not been deployed by this work. Earlier screenshots and release notes below retain their original dates.

## Release candidate changes — 27 October 2026

These changes describe the local candidate. They have not been deployed by this closure sprint.

- **Purchase Order VAT:** VAT-applicable items default to 15%. Items configured as non-VAT use zero. Purchasing and Finance users cannot type a different rate or bypass this restriction through a request. A Super Admin can override the header or line rate by entering **VAT override reason**. The reason, document number, actor and requested/configured rates are recorded in Activity Logs when the order is saved. Saving a nonstandard draft again requires Super Admin review and a reason. An approved order cannot be edited.
- **Received goods and bills:** a receipt linked to an order calculates expected VAT from its approved PO lines. A bill line matched to received goods inherits the PO line rate; a standalone legacy receipt supplies its saved rate. Changing the bill default does not change matched-line VAT. Mixed rates remain separate in the VAT register, with VAT posted once when the bill is approved. Unmatched service lines continue to use the bill default. This change does not extend the PO override policy to Site Expenses, equipment or sales, and does not recalculate historical posted documents.
- **Tax treatment:** the current item catalogue has a VAT-applicable switch, not a separate zero-rated/exemption classification catalogue. Do not use an ordinary user's typed zero as evidence of exemption. Configure the legitimate item treatment through authorised master-data access, or ask the Super Admin to review an exception.
- **Arabic and mobile:** the Dashboard, Employee and Customer workspaces use Arabic labels, shared actions and messages. At narrow widths the top bar and save actions wrap; wide tables scroll inside their own panel. Keep using the existing tabs, previous-section button and save options. Switching language does not translate or change names, codes, entered notes or historical audit text.
- **Scope:** English and Arabic remain the two interface languages. Other ERP modules may still have untranslated labels; this candidate does not certify every screen or replace client Arabic-language review.

Status labels used in this guide:

| Label | Meaning |
|---|---|
| AVAILABLE | Built and usable today. |
| PARTIAL | Usable, but part of the expected function is missing. The text says what is missing. |
| FOUNDATION ONLY | Data or configuration exists, but the process that uses it is not built. |
| NOT YET OPERATIONAL | A menu item or plan exists; nothing usable exists. |

## Training dataset used in the examples

All examples in this guide use the same fictional data. None of it is real.

| Item | Example value |
|---|---|
| Company | Seera Construction Company |
| Customer | Al Noor Development Co. (code CUS-021) |
| Supplier | Gulf Steel Trading (code SUP-014) |
| Project | Riyadh Commercial Tower (code PRJ-RCT-01) |
| Site / Location | Riyadh Tower - Main Site |
| Warehouse | Riyadh Site Warehouse |
| Employee | Ahmed Hassan (code EMP-0042) |
| Material | Reinforcement Steel 16mm (code ITM-0031) |
| Purchase Request | PR-2026-0010 |
| Purchase Order | PO-2026-0012 — 10,000 kg of Reinforcement Steel 16mm at SAR 3.00 per kg (SAR 30,000 + VAT 4,500 = 34,500) |
| Goods Receipts | GRN-2026-0008 (6,000 kg) and GRN-2026-0009 (4,000 kg) |
| Supplier Bill | GST-INV-1045 (invoices GRN-2026-0008: SAR 18,000 + VAT 2,700 = 20,700) |
| Customer Invoice | INV-2026-0031 |
| VAT rate | 15% |

## Table of contents

1. [About Seera ERP](#1-about-seera-erp)
2. [Login and Navigation](#2-login-and-navigation)
3. [Dashboard](#3-dashboard)
4. [Users, Roles and Permissions](#4-users-roles-and-permissions)
5. [Master Setup](#5-master-setup)
6. [HR & Payroll](#6-hr--payroll)
7. [Customers](#7-customers)
8. [Suppliers](#8-suppliers)
9. [Accounting & Finance](#9-accounting--finance)
10. [Inventory & Purchasing](#10-inventory--purchasing)
11. [Projects](#11-projects)
12. [Marketing](#12-marketing)
13. [Activity Logs / Audit](#13-activity-logs--audit)
14. [ZATCA E-Invoicing (Phase 2)](#14-zatca-e-invoicing-phase-2)
15. [Reports](#15-reports)
16. [Common Tasks](#16-common-tasks)
17. [End-to-End Workflows](#17-end-to-end-workflows)
18. [Troubleshooting](#18-troubleshooting)
19. [Glossary](#19-glossary)
20. [Current Limitations / Not Yet Operational](#20-current-limitations--not-yet-operational)
21. [Quick Start by Role](#21-quick-start-by-role)
22. [Equipment & Vehicles](#22-equipment--vehicles)
23. [Mobile & Offline Sync](#23-mobile--offline-sync)

---

## 1. About Seera ERP

| | |
|---|---|
| **Chapter number** | 1 |
| **Chapter name** | About Seera ERP |
| **Purpose** | What Seera is, how this guide is organised, the Connected Workspace Standard and the standard form buttons. |
| **Primary roles** | All users |
| **Screens in this chapter** | — (no screens; reference chapter) |

Seera is the construction ERP of Seera Construction Company. It runs in the web browser. Everyone signs in with their own account, and every account has a role that decides which screens and buttons the person can use.

What Seera covers today:

- **Administration**: users, roles, permission matrix, role hierarchy, approval workflow configuration, activity logs.
- **Master Setup**: company profile, branches, departments, designations, projects, locations (sites), warehouses, expense categories, suppliers, customers.
- **Equipment & Vehicles**: asset register, project / site assignment with history and operator, fuel and maintenance records, private documents, Finance posting into project cost (live GPS not connected).
- **HR & Payroll**: employees with a connected workspace, documents and IQAMA register, shifts, attendance (manual entry and mobile check-in), leaves, overtime, salary structures, payroll runs with accounting posting and payslips, end of service.
- **Accounting & Finance**: chart of accounts, journal entries, general ledger, accounts payable, accounts receivable, VAT periods, ZATCA e-invoicing (Phase 2 records, onboarding), cost centers, posting rules, financial reports.
- **Inventory & Purchasing**: items, categories, units, stock on hand, purchase requests, purchase orders, goods receipts, stock issues, transfers, adjustments, stock ledger, inventory reports.
- **Marketing**: leads, visits, visit report, conversion to customer.

What Seera does not cover yet is listed honestly in chapter 20.

### The three ways you work with a record

Seera follows one standard for the main business records (Employee, Supplier, Customer):

```
List  →  View (read-only)  →  Edit / Manage (connected workspace)
```

- **List**: search, filter and choose a record.
- **View**: read everything about the record and its related information. Nothing on a View page changes data.
- **Edit / Manage**: the *connected workspace*. The record's identity stays at the top of the page. Tabs show the profile and the related information (for a supplier: projects, purchase orders, goods receipts, bills, payments, accounting, activity). Each tab saves on its own. There is no "Save All".

Business actions such as **Approve**, **Post**, **Pay**, **Receive**, **Finalize**, **Process** and **Dispatch** are always separate buttons on the document itself. Saving a profile never approves or posts anything.

### The Save buttons

Every form that has been moved to the new standard shows the same buttons:

| Button | What it does |
|---|---|
| Save | Saves and keeps the record open. On a document (bill, invoice, journal) you land on its details page, where Approve or Post is. |
| Save & new | Saves and opens an empty form for the next record. |
| Save & close | Saves and returns to the list, or to the page you came from. |
| Cancel | Leaves without saving. |

Forms that still use the older layout show **Save** or **Update** plus **Cancel** (chapter 20 lists them).

### Unsaved changes protection

If you change something and then try to leave the page, Seera shows a dialog with **Keep editing**, **Discard & leave** and **Save current form**. This works on every form in the system.

---

## 2. Login and Navigation

| | |
|---|---|
| **Chapter number** | 2 |
| **Chapter name** | Login and Navigation |
| **Purpose** | Sign in, change your password and find your way around the menu. |
| **Primary roles** | All users, All new users |
| **Screens in this chapter** | ADM-001, ADM-002, ADM-003, ADM-004 |

### [ADM-001] Login

Web address: `https://seera.tech-brit.co.uk/login`

Purpose:
Sign in to Seera with your email address and password.

Who uses it:
All users.

Navigation:
Open the Seera address in your browser. The login page appears.

Permission required:
None. The account must be active.

What you see:
The Seera logo, the email and password fields, a "remember me" box, a **Sign In** button and a **Forgot password** link.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Email Address | Your work email | ahmed.hassan@example.sa | Yes | Given to you by the administrator |
| Password | Your password | (hidden) | Yes | After five wrong attempts in one minute you must wait |

Buttons:

| Button | What it does |
|---|---|
| Sign In | Checks the details and opens the Dashboard |
| Forgot password | Opens ADM-002 |

Important:
A new account created without a password uses a temporary default password that the administrator gives you. Seera then forces you to set your own password before you can do anything else (ADM-004).

What happens after Sign In:
The Dashboard (ADM-010) opens. If your account is new, the "Set Your Password" page opens first.

Common mistakes:
- Typing the username instead of the email address.
- Trying to sign in with an inactive account. Ask the administrator to activate it.
- Leaving "remember me" ticked on a shared computer.

Related screens:
ADM-002 Forgot Password, ADM-004 Set Your Password, ADM-010 Dashboard.

### [ADM-002] Forgot Password and [ADM-003] Reset Password

Web address: `https://seera.tech-brit.co.uk/forgot-password` (ADM-002) · `https://seera.tech-brit.co.uk/reset-password/{token}` (ADM-003)

Purpose:
Get a link by email to choose a new password.

Who uses it:
All users.

Navigation:
Login → Forgot password.

Permission required:
None.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Email Address | Your work email | ahmed.hassan@example.sa | Yes | The same message is shown whether or not the address exists |
| New Password / Confirm New Password (ADM-003) | A new password, twice | (hidden) | Yes | At least 8 characters |

Buttons:

| Button | What it does |
|---|---|
| Send Reset Link | Sends the email |
| Reset Password | Saves the new password and signs you in |

Important:
Status: **PARTIAL**. The email is only delivered when the server's mail settings have been configured. If you do not receive the email, ask the Super Admin to set your password from the Users screen (USR-004) instead.

Related screens:
ADM-001 Login.

### [ADM-004] Set Your Password (first sign-in)

Web address: `https://seera.tech-brit.co.uk/admin/set-password`

Purpose:
Replace the temporary password with your own the first time you sign in.

Who uses it:
Every new user.

Navigation:
Shown automatically after the first sign-in. You cannot open other pages until you finish it.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Current Password | The temporary password you were given | (hidden) | Yes | |
| New Password | Your own password | (hidden) | Yes | At least 8 characters, different from the current one |
| Confirm New Password | The same password again | (hidden) | Yes | |

Buttons:

| Button | What it does |
|---|---|
| Save Password and Continue | Saves and opens the Dashboard |
| Sign out instead | Signs out without changing anything |

### Navigation basics

- The **left menu** is grouped: Main, Administration, Master Setup, Operations, HR Registers & Approvals, Finance, Inventory, Marketing, Reports, Settings. You only see the groups and items your role allows.
- The **top bar** shows the language switch (English / Arabic, the whole screen turns right-to-left in Arabic) and your name with **Sign out**.
- Numbers next to menu items are queues: pending leaves, unposted journals, follow-ups due, purchase requests waiting, low-stock rows.
- Lists have a **filter bar** (search box and drop-downs) and a **Reset** button. Lists show 10 rows per page.
- **View** opens a read-only page. **Edit** or **Edit / Manage** opens the form or the workspace. **Delete** or **Deactivate** asks for confirmation first.
- Menu items marked "Coming Soon" open an information page only (chapter 20).
- Every screen in this guide shows its **Web address** under the heading. `{id}` stands for the record number you see in the browser's address bar after opening a record from its list (for example `/admin/master/suppliers/14/edit`). The Screen Index lists all addresses in one table.

---

## 3. Dashboard

| | |
|---|---|
| **Chapter number** | 3 |
| **Chapter name** | Dashboard |
| **Purpose** | Read the company figures on the home page. |
| **Primary roles** | All users |
| **Screens in this chapter** | ADM-010 |

### [ADM-010] Dashboard

Web address: `https://seera.tech-brit.co.uk/admin/dashboard`

Purpose:
A quick picture of the company: staff, roles, projects, sites, recent activity.

Who uses it:
All users (the cards depend on your permissions).

Navigation:
Main → Dashboard.

Permission required:
Dashboard — view.

What you see:
Cards for Total Staff, Active Roles, Pending Approvals, Inactive Users, Total Projects, Active Sites and Geo-Fenced Sites; a table of Active Projects (code, project, client, manager, budget, status) and Recent Activity with a link to the Activity Logs.

Important:
"Pending Approvals" counts approval workflow definitions plus users waiting for activation; it is not a queue of documents waiting for approval. Use the Accounting Dashboard (FIN-DASH-001), HR Dashboard (HR-DASH-001) and Inventory Dashboard (INV-DASH-001) for real work queues.

Related screens:
FIN-DASH-001, HR-DASH-001, INV-DASH-001, ADM-020.

---

## 4. Users, Roles and Permissions

| | |
|---|---|
| **Chapter number** | 4 |
| **Chapter name** | Users, Roles and Permissions |
| **Purpose** | Create logins, roles, the permission matrix and access scope. |
| **Primary roles** | Super Admin |
| **Screens in this chapter** | USR-001, USR-002, USR-003, USR-004, ROL-001, ROL-002, ROL-003, ROL-004, ROL-005, ROL-006, ROL-007, ROL-008, ROL-009, ROL-010, APR-001, APR-002 |

How access works in Seera:

1. A **Role** is a named set of permissions (for example Accounts Manager). Each permission is a module plus an action: view, create, edit, delete, approve, reject, export, mobile access, post, process, retry, receive, issue, transfer, adjust.
2. A **User** has a primary role and may have additional permanent or dated temporary assignments. Permissions and effective scope use current active assignments, not reporting-parent inheritance. Project scope includes the assigned project and projects the user manages; Site and Warehouse scopes use their stored assignments. Branch is profile metadata, not an implemented access-scope dimension.
3. Every screen and button checks the module and action. A user without "Accounts Payable — approve" does not see the Approve button and cannot approve by any other route.

### [USR-001] Users List

Web address: `https://seera.tech-brit.co.uk/admin/users`

Purpose:
Find, open, edit and deactivate user accounts.

Who uses it:
Super Admin.

Navigation:
Administration → Users.

Permission required:
Users — view.

What you see:
Cards (Total Users, Active Users, Mobile App Users, Locked / Inactive), filters (search, department, role, status) and the list: Employee ID, Name, Email / Phone, Department, Primary Role, Assigned Project/Site, Mobile Access, Last Login, Status, Actions (View, Edit / Manage, Deactivate), each subject to permission. Counts use the same scoped User dataset.

Related screens:
USR-002, USR-003, USR-004.

### [USR-002] Add User

Web address: `https://seera.tech-brit.co.uk/admin/users/create`

Purpose:
Create a sign-in account, optionally from an existing employee.

Who uses it:
Super Admin.

Navigation:
Administration → Users → + Add New User.

Permission required:
Users — create.

What you see:
Sections: Role & Quick Capabilities, Profile Identity, Employment Information, Access & Security, Project / Site / Warehouse Scope. At the top you can search an existing employee and copy their details.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Primary Role | The role for this account | Site In-Charge | Yes | "+ New" creates a role without leaving the form |
| Full Name | The person's name | Ahmed Hassan | Yes | |
| Employee ID | The employee code | EMP-0042 | No | Filled automatically when you pick an employee |
| Email Address | Work email, used to sign in | ahmed.hassan@example.sa | Yes | Must be unique |
| Phone Number | Mobile number | +966 50 123 4567 | No | |
| Language | English or Arabic | English | No | |
| Username | Short login name | ahmed.hassan | No | |
| Department, Designation | Organisation position | Site Operations / Site In-Charge | No | "+ New" dialogs available |
| Employee Classification, Joining Date, Contract Type, Iqama Number, Iqama Expiry Date | Employment details | Sponsorship / 01-Mar-2024 / Full Time | No | Copied from the employee when linked |
| Account Status | active, inactive, locked, pending | active | Yes | |
| Mobile App Access | Yes / No | Yes | No | Stored on the account; the mobile app itself is not built yet |
| Access Start Date / Access End Date | Temporary access window | 01-Oct-2026 to 31-Dec-2026 | No | Informational on the user; enforced dates are set on ROL-007 |
| Assigned Branch / Project / Site / Warehouse | Explicit assignments; Branch is profile metadata | Riyadh Commercial Tower | No | Project/Site/Warehouse affect their supported scope; linking an employee does not select access scope for you |
| Upload Profile Photo | Picture | photo.jpg | No | |

Buttons:

| Button | What it does |
|---|---|
| Save | Saves and opens/stays in Edit / Manage |
| Save & Close | Saves and returns to the safe origin or Users list |
| Save & New | Saves and opens a blank Add User form, if Users create is allowed |
| Cancel | Leaves without saving |

Important:
If you save without a password, the account gets the temporary default password and the user must change it at first sign-in.

What happens after Save:
The user appears in the list. If you linked an employee, the employee's record shows the linked account (HR-EMP-004, tab System Account).

Common mistakes:
- Giving a Project Level role without choosing the Assigned Project: the user will see empty lists.
- Creating a user for an employee who already has an account: link instead, from the employee workspace.
- Forgetting to tell the user their temporary password.

Related screens:
USR-001, USR-004, HR-EMP-004, ROL-002.

### [USR-003] User Details and [USR-004] Edit User

Web address: `https://seera.tech-brit.co.uk/admin/users/{id}` (USR-003) · `https://seera.tech-brit.co.uk/admin/users/{id}/edit` (USR-004)

USR-003 is a read-only connected workspace; GET does not update business records and no profile/assignment write forms appear. USR-004 is Edit / Manage, with independent small saves. The persistent header shows name, email, code reference, status, primary/current effective roles, current temporary roles, Mobile Access and the authorized actual linked Employee.

| Section | What is available | Additional permission / safety |
|---|---|---|
| Profile | Name, email, phone, username, English/Arabic | Users edit; Save stays, Save & Close returns, Save & New opens a blank User if Users create is allowed |
| Employment information | Existing department/designation/branch, dates, contract and Iqama metadata | Users view/edit; classification editing additionally needs HR view/edit and preserves existing linked-employee classification synchronization |
| Linked Employee | Search, reference preview, View/Manage Employee, explicit Link or Unlink | HR view; changing/searching needs Users edit and HR edit; Employee must be visible and active for linking |
| Roles & Permissions | Assigned roles, reporting parents, actual role permissions, permanent/temporary and effective state | Roles view; changes require Users edit + Roles process |
| Temporary Access | Grant/change dates; End temporary access now | Same role permissions; inclusive start/end on user_roles, not account metadata |
| Access Scope | Effective scope and assigned Project/Site/Warehouse; controlled changes/clear | Users view/edit; visible IDs and Project→Site→Warehouse consistency checked on server |
| Mobile Access | Existing online access flag | Users view/edit; no native app, offline sync or GPS attendance implied |
| Security / Account Status | Status, last login, forced-password-change flag; optional new password | Users view/edit; new password requires confirmation and change on next sign-in; no hash shown, no mail/2FA verification claim |
| Activity | Recorded actions performed by this login | Activity Logs view and existing visibility rules; not an invented security-event feed |

All read panels require Users view and the child permission. Manage writes additionally require Users edit. Related rows load on demand, ten per page. Save/Save & Close and Cancel apply to each editable section; there is no giant Save All or Save & Next. Previous section is navigation, not a save. Tab changes warn on the currently edited form; leaving the page checks all dirty forms. A failed save keeps inputs. Browser refresh/close uses the browser's native warning.

The actual relationship is **employees.user_id**. **users.employee_id is only a readable code reference**. New Users lookup copies identity/employment reference fields, not Project/Site/Warehouse, roles or mobile rights. Linking an existing User changes only the FK/code, never grants access. Unlink keeps the code for reference; re-link search permits that same user's code. Existing ambiguous links are not guessed/repaired automatically. A second link, foreign-scope Employee or another user's code is rejected. The older HR System Account provisioning workflow remains separate and must be reviewed for its explicit access choices.

The historical destructive User-edit role sync is fixed: profile saves leave assignments untouched, and changing primary preserves all other permanent/temporary rows. The old primary remains an additional permanent role until explicitly removed. Do not assume changing primary revokes the old role. Existing global Assign Users bulk-replacement behavior is unchanged. A temporary assignment cannot silently become permanent. Future/expired temporary assignments do not grant permissions; End retains the row and sets its inclusive end to yesterday, with before/after audit. For a scheduled grant this can put the end before its original start: it means revoked, not a new grant. User-level temporary flags/dates remain metadata, not login expiry enforcement.

### [ROL-001] Roles List, [ROL-002] Create Role, [ROL-003] Role Details, [ROL-004] Edit Role

Web address: `https://seera.tech-brit.co.uk/admin/roles` (ROL-001) · `https://seera.tech-brit.co.uk/admin/roles/create` (ROL-002) · `https://seera.tech-brit.co.uk/admin/roles/{id}` (ROL-003) · `https://seera.tech-brit.co.uk/admin/roles/{id}/edit` (ROL-004)

Purpose:
Define what each job may do.

Who uses it:
Super Admin.

Navigation:
Administration → Roles → + Add New Role (or View / Edit / Assign on a row).

Permission required:
Roles — view / create / edit.

What you see (Create / Edit):
Sections Basic Role Information and Access Scope, then the permission grid (one row per module, one column per action, with "All", "Select all visible" and "Clear visible").

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Role Name | Job name | Site Accountant | Yes | |
| Role Code | Short code | SITE_ACCOUNTANT | No | Generated when left blank; cannot be changed later |
| Department | Owning department | Accounts | No | "+ New" available |
| Role Type | Type list | Operational | No | |
| Primary reporting parent | Role above this one in the primary hierarchy | Accounts Manager | No | Preserves the existing activity visibility hierarchy; permissions are not inherited |
| Additional reporting parents | Tick one or more additional roles | Purchase Manager and Project Manager | No | Saved reporting links only: no additional data access, permissions or automatic approval authority. Duplicate, self and cyclic links are rejected. |
| Role Level | 1 (highest) to 5 | 3 | Yes | |
| Status | active / inactive | active | Yes | |
| Default Dashboard | Landing page label | Accounting Dashboard | No | Label only |
| Access Scope | All Company, Company Level, Project Level, Site Level, Warehouse Level | Project Level | Yes | Decides what data the role's users see |
| Mobile App Access | Yes / No | No | No | Stored only |
| Can Approve Child Requests? | Yes / No | No | No | Stored only; approvals are not routed by this |
| Start with permissions of | Copy another role's grid | Account Assistant | No | |
| Permission grid | Tick module × action | Accounts Payable: view, create, edit | No | Only the visible rows are changed when you save |

Buttons:

| Button | What it does |
|---|---|
| Save Role / Update Role | Saves the role and its permissions |
| Cancel | Leaves without saving |

Important:
A system role, a role that still has users, or a role with child roles cannot be deleted.
This also protects a role used as an additional reporting parent. Listing, View, Edit and Hierarchy show the saved parents. Removing all additional checkboxes and saving clears only those extra reporting links. These links do not automatically route approvals. For Purchase Requests, configure each required approving role/user as a required workflow step: the runtime enforces **all required steps approve**. Other modules are not connected yet.

Related screens:
ROL-005 Permission Matrix, ROL-007 Assign Users.

### [ROL-005] Permission Matrix

Web address: `https://seera.tech-brit.co.uk/admin/roles/permission-matrix`

Purpose:
Edit the permissions of one role across all modules on one page.

Navigation:
Administration → Permission Matrix → choose the role and, optionally, a module group → Apply.

Permission required:
Roles — edit to save.

Buttons: Apply (load the role), Select all visible, Clear visible, Save Permissions, Reset. Only the rows shown on screen are changed by Save; hidden rows keep their current permissions.

### [ROL-006] Role Hierarchy

Web address: `https://seera.tech-brit.co.uk/admin/roles/hierarchy`

Purpose:
See the tree of roles and the selected role's details.

Status: **PARTIAL**. The tree shows the primary hierarchy, with named cross-links for additional reporting parents and all parents in the details card. Permissions are not inherited from a parent role. Additional links do not change access scope or implement all-required-parent approval processing.

Buttons: Add Child Role (opens ROL-002 with the parent preset), Edit Selected Role.

### [ROL-007] Assign Users to Role

Web address: `https://seera.tech-brit.co.uk/admin/roles/assign-users`

Purpose:
Move users into or out of a role, with an optional temporary access window.

Navigation:
Administration → Assign Users → choose the role → Apply Filter.

Permission required:
Roles — edit to save.

What you see:
Two lists (available users, assigned users) with arrow buttons, Add All and Remove All, and a Temporary Access Option section (Temporary Access, Access Start Date, Access End Date, Applies To, Reason).

Important:
Temporary dates are applied to every user you submit in that save, and the role is only active inside the dates. The user's own Edit form resets extra roles to the primary role (see USR-004).

### [ROL-008] Approval Workflows, [ROL-009] Create, [ROL-010] Edit

Web address: `https://seera.tech-brit.co.uk/admin/roles/approval-workflows` (ROL-008) · `https://seera.tech-brit.co.uk/admin/roles/approval-workflows/create` (ROL-009) · `https://seera.tech-brit.co.uk/admin/roles/approval-workflows/{id}/edit` (ROL-010)

Purpose:
Record who should approve what, step by step.

Status: **AVAILABLE for Purchase Request, Site Expense and Supplier Bill runtime; PARTIAL for other modules**. The builder saves configuration; actual decisions are separate per-document runtime history. Configuration includes name, module, trigger, department, scope, auto posting, notify requester, lock after approval, and ordered role/user steps with required, amount limit, SLA, escalation, can reject and can send back.

For PR runtime choose module **Purchase Request**, trigger **Request Created**, an appropriate requester department (or none), scope **All Company** or **All Projects / Assigned Project/Site** (the latter two require a project), **No Auto Posting**, at least one required active role and **blank amount limits**. Branch Level and amount-limit routing are not executed. Existing sample workflows with amounts will fail submission with an explanation until an administrator reviews their policy; no silent configuration rewrite occurs.

Steps run in order. An optional step is retained as informational/skipped, not an approval task. A required role slot can be satisfied by one eligible assigned member; to require multiple actors configure multiple required steps, optionally with explicit users. An explicit user must also hold that role. All required slots must approve. Current schema has no parallel groups. Reporting parents, free-text names/notes, SLA, escalation, send-back and notification flags do not create additional actors or jobs. Requester and submitting editor cannot self-approve. The role and current document permissions/scope must still be valid at decision time. No automatic posting is performed by PR approval.

Buttons: + New Workflow, Preview, Edit, Delete, + Add Step, Save Workflow, Cancel.

For Supplier Bills choose **Supplier Bill / Bill Submitted / Create Accounting Entry**, a supported scope and sequential required reviewers. Active unsupported amount limits or duplicate step numbers are refused, not ignored. Every required step needs an eligible non-requester/non-submitter/non-last-editor reviewer. Workflow configuration does not grant Finance permissions. Site Expenses use **Site Expenses / Expense Submitted / Create Accounting Entry**. Finance's Auto Post setting remains separate: an off/missing active rule creates a review journal, which must be posted before payment.

### [APR-001] My Approvals

Web address: `https://seera.tech-brit.co.uk/admin/my-approvals`

Navigation: Main → My Approvals. Permission: Purchase Requests, Site Expenses or Accounts Payable — view to open; an eligible current step plus the source module's approve/reject permission and document scope to see a task. Workflow configuration rights do not confer approval authority.

Columns: Document, Module, Requested By, Project / Site, Submitted, Current Step, Status, Actions. Filter Module, Pending status, Project, Submitted from/to. Only currently actionable tasks appear, not previously completed decisions. **View**, **Review & approve** and **Review & reject** open the source document's Approvals panel; no decision is made from a list click.

Supplier Bill tasks additionally show Supplier, Total and Submitted By. Choose **Supplier Bills** in the module filter. The link opens FIN-AP-003 at its Approval section; completed/rejected tasks leave this queue but remain in the source history.

### [APR-002] Embedded approval history and decisions

Web address: `https://seera.tech-brit.co.uk/admin/inventory/purchase-requests/{id}#approvals`

Status: AVAILABLE for PR only. The panel shows current status, requester, submitted time and current role/step. Full attempt history (required steps, role/user, decisions, actor, timestamps and comments) additionally requires **Approval History — view**. Existing PR-view roles receive that permission on migration; the administrator can revoke it independently. Source-document view and scope are always required. Activity Logs is a separate audit permission, not a substitute for either.

Save a new PR, then **Submit for approval** and choose its configured workflow. Saving with Status pending is not submission. During approval, editing/deletion is blocked. Authorized current actors see **Approve step** or **Reject request**; reject needs a reason and stops all later steps. After all required steps approve, Create Purchase Order is available to authorized purchasing users. Approval does not post accounting.

For a runtime rejection: **Edit** the request and save corrections, then **Resubmit for approval**. A new attempt is created; old decisions/configuration are retained. Exact retries do not duplicate decisions; conflicting retries are refused. Documents with runtime history cannot be deleted. A new role member is not silently substituted into an existing attempt; there is no delegation/reassignment feature yet. If all snapshotted approvers lose eligibility, ask an administrator to review existing assignments—do not bypass approval.

Legacy approved/converted records retain their original actor/date without fabricated runtime history. Legacy draft/pending records keep their old authorized single-action behavior, clearly labelled; authorized owners/editors may explicitly enrol an editable record. Once enrolled it uses the runtime. No automatic historical enrolment occurs. See WF-017.

---

## 5. Master Setup

| | |
|---|---|
| **Chapter number** | 5 |
| **Chapter name** | Master Setup |
| **Purpose** | Company, organisation, projects, sites, warehouses and expense categories that every document refers to. |
| **Primary roles** | Super Admin, HR Manager, Inventory Manager, Finance Manager |
| **Screens in this chapter** | MST-COM-001, MST-ORG-001, MST-BR-001, MST-BR-002, MST-BR-003, MST-BR-004, MST-DEP-001, MST-DEP-002, MST-DEP-003, MST-DEP-004, MST-DES-001, MST-DES-002, MST-DES-003, MST-DES-004, MST-WH-001, MST-WH-002, MST-WH-003, MST-WH-004, MST-EXP-001, MST-EXP-002, MST-EXP-003, MST-EXP-004 |

Master Setup holds the records every other module refers to. Set these up first, in this order: Company Profile → Organization Structure (branches, departments, designations) → Projects and Locations → Warehouses → Expense Categories → Suppliers and Customers.

Most master forms still use the older button set (**Save** / **Update** and **Cancel**). Suppliers and Customers use the full standard (chapters 7 and 8).

### [MST-COM-001] Company Profile

Web address: `https://seera.tech-brit.co.uk/admin/master/company-profile`

Purpose:
Company identity used on screens and, later, on invoices.

Who uses it:
Super Admin.

Navigation:
Master Setup → Company Profile.

Permission required:
Company Profile — edit to save.

What you see:
Sections Basic Company Information, Saudi Compliance & ZATCA, Address & Fiscal Settings.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Company Name / Arabic Company Name | Legal names | Seera Construction Company | Yes / No | |
| Company Logo | Image file | logo.png | No | |
| Email, Phone, Website | Contact details | info@example.sa | Email and Phone yes | |
| CR Number, VAT Number | Registration numbers | 1010123456 / 300123456700003 | Yes | |
| ZATCA Registration Number, Invoice Mode, Digital Certificate Status | Legacy compliance labels | — | No | Labels only. The real ZATCA seller data is the national address and seller identification section below, read by ZATCA Settings (chapter 14) |
| Default VAT Rate (%) | Standard rate | 15 | No | |
| Country, City, Default Currency, Fiscal Year Start / End, Full Address | Location and fiscal settings | Saudi Arabia / Riyadh / SAR / 01-Jan / 31-Dec | No | |
| Status | active / inactive | active | No | |

Buttons: Save Company Profile, Cancel.

### [MST-ORG-001] Organization Structure

Web address: `https://seera.tech-brit.co.uk/admin/master/organization`

Purpose:
One hub for Branches, Departments and Designations. Each card shows the recent records, an **+ Add** dialog and an **Open full list** link.

Who uses it:
Super Admin, HR Manager.

Navigation:
Master Setup → Organization Structure.

Permission required:
View on any of Branches, Departments or Designations.

### Branches [MST-BR-001 … 004], Departments [MST-DEP-001 … 004], Designations [MST-DES-001 … 004]

Web address: `https://seera.tech-brit.co.uk/admin/master/branches` (MST-BR-001) · `https://seera.tech-brit.co.uk/admin/master/branches/create` (MST-BR-002) · `https://seera.tech-brit.co.uk/admin/master/branches/{id}` (MST-BR-003) · `https://seera.tech-brit.co.uk/admin/master/branches/{id}/edit` (MST-BR-004) · `https://seera.tech-brit.co.uk/admin/master/departments` (MST-DEP-001) · `https://seera.tech-brit.co.uk/admin/master/departments/create` (MST-DEP-002) · `https://seera.tech-brit.co.uk/admin/master/departments/{id}` (MST-DEP-003) · `https://seera.tech-brit.co.uk/admin/master/departments/{id}/edit` (MST-DEP-004) · `https://seera.tech-brit.co.uk/admin/master/designations` (MST-DES-001) · `https://seera.tech-brit.co.uk/admin/master/designations/create` (MST-DES-002) · `https://seera.tech-brit.co.uk/admin/master/designations/{id}` (MST-DES-003) · `https://seera.tech-brit.co.uk/admin/master/designations/{id}/edit` (MST-DES-004)

Each has a List (search, cards, table with View / Edit / Delete), an Add form, a Details page and an Edit form.

Fields:

| Record | Fields (required marked *) | Example |
|---|---|---|
| Branch | Branch Name *, Branch Code *, City *, Branch Manager, Phone, Email, Address, Status * | Riyadh Head Office, BR-RYD, Riyadh |
| Department | Department Name *, Department Code *, Department Head, Description, Status * | Site Operations, SITE |
| Designation | Designation Name *, Department *, Grade / Level, Default Role, Mobile App Access Default, Status *, Description | Site In-Charge, Site Operations, L3 |

Buttons: Save / Update, Cancel. Details pages show the related projects, warehouses, designations, users or employees.

Important:
Branches, departments and designations can also be created without leaving the User and Employee forms through the "+ New" dialogs.

### Projects [MST-PRJ-001 … 005] and Locations [MST-SITE-001 … 004]

Web address: `https://seera.tech-brit.co.uk/admin/master/projects` (MST-PRJ-001) · `https://seera.tech-brit.co.uk/admin/master/projects/create` (MST-PRJ-002) · `https://seera.tech-brit.co.uk/admin/master/projects/{id}` (MST-PRJ-003) · `https://seera.tech-brit.co.uk/admin/master/projects/{id}/edit` (MST-PRJ-004) · `https://seera.tech-brit.co.uk/admin/master/project-classifications` (MST-PRJ-005) · `https://seera.tech-brit.co.uk/admin/master/sites` (MST-SITE-001) · `https://seera.tech-brit.co.uk/admin/master/sites/create` (MST-SITE-002) · `https://seera.tech-brit.co.uk/admin/master/sites/{id}` (MST-SITE-003) · `https://seera.tech-brit.co.uk/admin/master/sites/{id}/edit` (MST-SITE-004)

Described in chapter 11.

### Warehouses [MST-WH-001 … 004]

Web address: `https://seera.tech-brit.co.uk/admin/master/warehouses` (MST-WH-001) · `https://seera.tech-brit.co.uk/admin/master/warehouses/create` (MST-WH-002) · `https://seera.tech-brit.co.uk/admin/master/warehouses/{id}` (MST-WH-003) · `https://seera.tech-brit.co.uk/admin/master/warehouses/{id}/edit` (MST-WH-004)

Purpose:
Physical stores that hold stock. Stock always belongs to a warehouse.

Who uses it:
Inventory Manager, Super Admin.

Navigation:
Master Setup → Warehouses → + Add Warehouse.

Permission required:
Warehouses — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Warehouse Name | Store name | Riyadh Site Warehouse | Yes | |
| Warehouse Code | Short code | WH-RCT-01 | Yes | |
| Branch | Owning branch | Riyadh Head Office | Yes | |
| Project (optional) / Site (optional) | Where the store is | Riyadh Commercial Tower / Riyadh Tower - Main Site | No | Project and site users see only their own warehouses' stock |
| Warehouse Incharge | Responsible user | Ahmed Hassan | No | |
| Inventory Valuation Method | Choice | Average | Yes | Stock is valued by weighted average in the current system, whatever is chosen here |
| Status | active / inactive | active | Yes | |
| Location / Address | Free text | Gate 2, Riyadh Tower | No | |

View (MST-WH-003) is a read-only, location-centric workspace. Manage (MST-WH-004) edits master data only. The persistent header shows code/name, status, valuation setting, permitted Project/Site, incharge and authorized stock summaries. **Save** (stay), **Save & Close**, **Save & New** (with create permission) and **Cancel** use the shared save workflow and safe origin. Back returns to the origin/list; panel Back returns to the previous section. Unsaved master changes are guarded before switching sections or leaving.

| Section | What it shows | Additional permission |
|---|---|---|
| Overview | Master details; profile fields in Manage | Warehouses edit to change |
| Stock On Hand | Item/unit, quantity, reorder/minimum, low-stock state, stored warehouse average/value | Warehouse Stock view |
| Stock Ledger | Stored movement rows/balances and filtered global ledger link | Stock Ledger view; Warehouse Stock view for cost/value |
| Goods Receipts | Receipt lines into this warehouse, quantities, posting state, permitted PO/supplier context | Goods Receipts view; AP view for F04 invoiced/uninvoiced quantities |
| Material Issues | Posted issue lines leaving this warehouse, item/unit and Project/Site | Stock Issues view; Warehouse Stock view for cost |
| Transfers | Authorized inbound/outbound lines, From/To, dispatch/receive dates and state | Stock Transfers view |
| Adjustments | This warehouse's existing adjustments, quantity change and reason | Stock Adjustments view; Warehouse Stock view for value |
| Project / Site Context | Links to existing connected workspaces, not duplicate editors | Projects / Sites view respectively |
| Activity | Exact warehouse-tagged activity visible to your role | Activity Logs view |

Every panel also requires Warehouses view. Lists load on demand, ten rows at a time; **View all matching rows** opens the standalone paginated panel. Global inventory registers remain available. Stock value is the sum of the same authorized `WarehouseStock.total_value` rows, not a new valuation formula. Stocked-item count uses positive balances; quantities are grouped by unit (KG and pieces are not added together). No stock balance can be edited here.

For a new warehouse, the selected Site must belong to its visible Project. Existing Project/Site ownership is fixed, including on direct requests, so master editing cannot relocate historical stock. Use the existing reviewed stock transfer process to move stock. **Deactivate** preserves stock, movements and documents; it does not delete or reverse them. Inactive status is not a newly implemented stock-posting lock.

Transfers retain existing scope: Project/Site access is source-scoped; Warehouse access covers either endpoint. An inaccessible counterpart is labelled **Outside permitted scope**. Receive remains a separate existing action with its own permission, absent from standard seeded roles. This workspace neither grants Receive nor changes transfer scope. Historical name-only activity is omitted because it cannot be attributed safely.

### Expense Categories [MST-EXP-001 … 004]

Web address: `https://seera.tech-brit.co.uk/admin/master/expense-categories` (MST-EXP-001) · `https://seera.tech-brit.co.uk/admin/master/expense-categories/create` (MST-EXP-002) · `https://seera.tech-brit.co.uk/admin/master/expense-categories/{id}` (MST-EXP-003) · `https://seera.tech-brit.co.uk/admin/master/expense-categories/{id}/edit` (MST-EXP-004)

Purpose:
Categories used on supplier bill lines and Site Expenses. Site Expense posting requires an explicit active expense-account mapping; legacy account text is not used to guess an account.

Who uses it:
Finance Manager, Super Admin.

Navigation:
Master Setup → Expense Categories → + Add Expense Category.

Permission required:
Expense Categories — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Category Name / Category Code | Name and code | Fuel, EXP-FUEL | Yes | |
| Linked Chart of Account | Expense account | 5300 - Fuel Expense | Yes | |
| Approval Required, Mobile App Visible, Allowed Payment Type, Invoice Photo Required, Default VAT Treatment | Site Expense configuration | Yes / Yes / Cash / Yes / VAT 15% | No | All Site Expenses require a runtime workflow regardless of Approval Required. Cash/Bank restriction applies to those paid channels. Required receipt is checked at submit; non-Finance mobile staff use mobile-visible categories. Category VAT default is server-calculated. |
| Status, Description | | active | Status yes | |

Buttons: Save / Update, Cancel.

### Payment Terms [SUP-005] and Project Classifications [MST-PRJ-005]

Web address: `https://seera.tech-brit.co.uk/admin/master/payment-terms` (SUP-005) · `https://seera.tech-brit.co.uk/admin/master/project-classifications` (MST-PRJ-005)

Small lists with an inline "Add" section and inline Save / Delete per row. Payment terms (name and days from bill date) decide the due date of supplier bills saved without one. Project classifications label projects.

---

## 6. HR & Payroll

| | |
|---|---|
| **Chapter number** | 6 |
| **Chapter name** | HR & Payroll |
| **Purpose** | Employees, documents, shifts, attendance, leave, overtime, salary structures, payroll runs and end of service. The Employee View (HR-EMP-003) is the employee-centred entry point to all of them. Status truth for this chapter: attendance is recorded manually by HR or by the employee's own location-validated mobile check-in / check-out (online; the server compares the device position with the site's pin and radius); offline attendance is NOT YET OPERATIONAL; payroll runs calculate pay, an approved run is posted to accounting through the Payroll posting rule (salary expense and payroll payable; Finance can retry or reverse) and each row has a printable payslip; Finance records the salary payment from a bank / cash account and can generate a generic bank transfer file; an official Saudi WPS / Mudad file, GOSI, loans and proration are NOT YET OPERATIONAL; leave, overtime and payroll approvals are single explicit actions (no approval runtime). |
| **Primary roles** | HR Manager, Site In-Charge, Finance Manager |
| **Screens in this chapter** | HR-DASH-001, HR-EMP-001, HR-EMP-002, HR-EMP-003, HR-EMP-004, HR-DOC-001, HR-SHF-001, HR-SHF-002, HR-SHF-003, HR-ATT-001, HR-ATT-002, HR-ATT-003, HR-ATT-004, HR-ATT-005, HR-ATT-006, HR-ATT-007, HR-LV-001, HR-LV-002, HR-LV-003, HR-LV-004, HR-OT-001, HR-OT-002, HR-OT-003, HR-SAL-001, HR-SAL-002, HR-SAL-003, HR-SAL-004, HR-PAY-001, HR-PAY-002, HR-PAY-003, HR-PAY-004, HR-PAY-005, HR-EOS-001, HR-EOS-002, HR-EOS-003, HR-EOS-004 |

### [HR-DASH-001] HR Dashboard

Web address: `https://seera.tech-brit.co.uk/admin/hr/dashboard`

Purpose:
Today's HR picture and the queues that need action.

Who uses it:
HR Manager.

Navigation:
Operations → HR Dashboard.

Permission required:
HR — view.

What you see:
Cards (Total Employees, Active Employees, Present Today, Late Today, Absent Today, On Leave Today, Pending Leaves, Pending Overtime, Expiring IQAMAs (60 days), Expiring Documents (60 days), Pending EOSB); tables Today's Attendance Summary, Pending HR Approvals, IQAMA Expiring Soon, Latest Leave Requests; buttons + Manual Attendance, + Add Employee, Open Attendance, Open (per queue), View All.

December 2026 additions: two more cards, **Expiring Work Permits (60 days)** and **Expiring Visas (60 days)**, and the table **Upcoming HR Dates (60 days)**: probation ends, non-renewal notice dates (contract end minus 60 days), work permit expiries and exit / re-entry visa expiries due in the next 60 days (dates up to 30 days past stay listed), each linking to the employee. The same dates arrive as reminders in the notification bell when the operator has enabled HR date reminders.

Important:
The attendance summary is for today only. There is no monthly attendance report yet (chapter 20).

### [HR-EMP-001] Employees List

Web address: `https://seera.tech-brit.co.uk/admin/hr/employees`

Purpose:
Find employees and open View or the Employee Workspace.

Who uses it:
HR Manager.

Navigation:
Operations → Employees.

Permission required:
HR — view.

What you see:
Cards (Total Employees, Active Employees, Mobile App Access, Expiring IQAMAs), filters (search, department, project, classification, document status, status), the table (Code, Name, Department, Designation, Project / Site, Classification, IQAMA Expiry, Basic Salary, Mobile, Status) and per row **View**, **Edit**, **Deactivate**.

Important:
Employees are deactivated, never deleted, so payroll history stays intact.

### [HR-EMP-002] Add Employee

Web address: `https://seera.tech-brit.co.uk/admin/hr/employees/create`

Purpose:
Create an employee record with personal, employment, payroll, document and access details in one form.

Who uses it:
HR Manager.

Navigation:
Operations → Employees → + Add Employee.

Permission required:
HR — create.

What you see:
Five sections shown as tabs: A. Personal Information, B. Employment Information, C. Payroll Information, D. Documents & Attachments, E. Access. A "Show all sections" button shows them on one page.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| First Name / Last Name | Names | Ahmed / Hassan | First name yes | |
| Nationality | From the list, "+ New" to add | Egyptian | Yes | |
| Email, Phone, Emergency Contact | Contacts | ahmed.hassan@example.sa | No | |
| Employee Code | Shown automatically (next number); tick "Enter my own code" to type one | EMP-0042 | Yes on edit | The number series depends on the classification |
| Department, Designation, Branch | Position ("+ New" dialogs) | Site Operations / Site In-Charge / Riyadh Head Office | No | |
| Project / Site | Where the person works | Riyadh Commercial Tower / Riyadh Tower - Main Site | No | Decides which project or site data the person's account can see |
| Manager, Joining Date | | Fatimah Al-Zahrani / 01-Mar-2024 | No | |
| Contract Type, Employee Classification | Lists | Full Time / Sponsorship | Yes | Classification changes the code series |
| Contract Start / Contract End | Dates | 01-Mar-2024 / 28-Feb-2026 | No | Start date cannot be in the future |
| Annual Leave Entitlement (days / year) | Number | 21 | No | Used for the leave balance |
| Status | active / inactive | active | Yes | |
| Basic Salary (SAR) | Monthly basic | 6,500 | Yes | |
| Housing, Transport, Food, Fuel, Other Allowance | Monthly amounts | 1,500 / 500 / 300 / 0 / 0 | No | |
| Payment Method, Bank Name, IBAN | How salary is paid | Bank Transfer / Al Rajhi / SA00... | Payment method yes | |
| Documents & Attachments | Rows of Document Type *, profession / class, Number, Issue Date, Expiry Date, File | IQAMA, 2412345678, expiry 15-Jun-2027, PDF | No | PDF or image up to 5 MB; stored privately |
| Link User Account, Mobile App Access | Access section | — / No | No | |

Buttons:

| Button | What it does |
|---|---|
| Save & stay | Saves and stays on this employee (Edit workspace) |
| Save & next | Saves and opens the next section |
| Back / previous section | Returns to the preceding visible section without saving or discarding. Typed entries and selected files remain in this workspace; Back is disabled on the first section. Customer and Supplier Edit related panels offer the same Back control. Leaving the page still checks for unsaved changes. |
| Save & new | Saves and opens an empty employee form |
| Save & close | Saves and returns to the list |
| Cancel | Leaves without saving |

What happens after Save:
The employee is created. When payroll information is complete, the first salary structure is created automatically from it, effective from the joining date. The status message tells you.

Common mistakes:
- Contract start date in the future (refused).
- Uploading a document larger than 5 MB.
- Forgetting the Project / Site for a site employee, so their account sees nothing.

Related screens:
HR-EMP-004 Employee Workspace, HR-SAL-001, USR-002.

### [HR-EMP-003] Employee View (read-only)

Web address: `https://seera.tech-brit.co.uk/admin/hr/employees/{id}`

Purpose:
Read everything about one employee without changing anything.

Navigation:
Employees → View.

Permission required:
HR — view.

Permission required (per section):
HR — view opens the page (Overview, Contract & IQAMA, Documents, Leaves). Attendance needs Attendance — view; Overtime, Salary Structures, Payroll Information and Payroll need Payroll — view; Activity needs Activity Logs — view. A section your role may not read is absent from the page and from the section bar; HR — view alone never shows pay figures.

What you see:
A persistent header: employee code and name, status, designation, project / site, classification, department, manager, contract type and period, IQAMA number, expiry and validity, attendance this month (present / recorded; Attendance view), remaining annual leave of the current year, pending leave / overtime counts and, with Payroll view, the basic salary. Alerts appear when the IQAMA has expired or expires within 60 days and when the contract end date is past or within 60 days. A section bar links to Overview · Documents · Attendance · Leaves · Overtime · Salary Structures · Payroll · Activity.

| Section | What it shows | Actions (each by its own permission) |
|---|---|---|
| Overview | Employment Information (with contract status, annual entitlement, **Probation End** and **Non-renewal Notice Due**, December 2026), Contract & IQAMA (contact, IQAMA, passport, **Work Permit**, insurance and driving-license numbers with validity, documents on file / expiring / expired), Payroll Information (Payroll view) | — |
| Documents | Every document with issue, expiry, validity and private View / Download | + Attach Document (HR edit), View register (HR-DOC-001 filtered to this employee) |
| Exit / Re-entry Visas | Every visa: type (single or multiple entry), duration, start, end, the date the reminder starts (half the visa length before expiry, at most 30 days), visa number and status | Manage visas (HR edit, opens the Visas panel of the workspace) |
| Attendance | Latest 10 records: date, check in / out, shift, status, late and overtime minutes, project, site, source and the stored geo-fence label; paged; **Monthly sheet** opens HR-ATT-005 | Add attendance (Attendance create; employee preselected), Edit (Attendance edit), View register (HR-ATT-001 filtered to this employee) |
| Leaves | Annual balance of the current year (entitlement, used, awaiting approval, remaining — the existing balance rule) and the latest 10 requests: type, from, to, days, status, reason, decided by; paged | Create leave (HR create; employee preselected), View (HR-LV-003), Edit (pending only; HR edit), View register (HR-LV-001 filtered) |
| Overtime | Latest 10 records: date, hours, rate, amount (hours × rate as recorded), linked attendance date, status, reason; approved hours total; paged | Add overtime (Payroll create), Edit (pending only; Payroll edit), View register (HR-OT-001 filtered) |
| Salary Structures | Every structure with basic, allowances, deductions, net and status; mismatch warning when the profile and the active structure differ | + New Structure From Profile (Payroll create), View register |
| Payroll | Latest 10 payroll rows: run, period, basic, allowances, overtime, deductions, net, present / leave days, run status, accounting state, salary payment state; paged | Open payroll run (HR-PAY-003), Payslip (HR-PAY-005; returns to this section), View register |
| Activity | Latest HR, attendance, payroll and account entries that name this employee, limited to the users your role may see | View all |

Return-to-context: Add / Edit links opened from this page carry the employee as the origin. On those forms Cancel, Save & close and the Back to origin button return to the same section of this page; Save stays on the record.

What this page does not do: it never records attendance, leave, overtime or pay itself; it does not calculate payroll or leave balances anew; it shows the stored geo-fence and source labels of each attendance row; the Payslip link opens the stored payroll row (HR-PAY-005) for Payroll viewers, and nothing on this page posts, pays or reverses accounting. Bank name and a masked IBAN appear in Payroll Information for Payroll viewers; the full IBAN is only on the edit form.

### [HR-EMP-004] Employee Workspace (Edit)

Web address: `https://seera.tech-brit.co.uk/admin/hr/employees/{id}/edit`

Purpose:
Manage the employee and all related records from one page.

Who uses it:
HR Manager (each tab checks its own permission).

Navigation:
Employees → Edit.

Permission required:
HR — edit to open; tabs need Payroll, Attendance, HR or Users permissions.

What you see:
The five profile sections plus related tabs:

```
Employee
 ├─ A. Personal · B. Employment · C. Payroll · D. Documents · E. Access   (the profile form)
 ├─ Salary Structures     (Payroll)
 ├─ Attendance            (Attendance)
 ├─ Leaves                (HR)
 ├─ Overtime              (Payroll)
 ├─ Shift Assignments     (HR)
 ├─ End of Service        (Payroll)
 ├─ Payroll History       (Payroll, read-only)
 └─ System Account        (Users)
```

Each related tab has its own small form and its own saved-records table (10 rows per page) with Edit here, Approve, Reject or Delete where allowed, plus a **View register** link to the matching register already filtered to this employee. Attendance rows show shift, check in / out, late and overtime minutes, project, site, status and source; Leave rows show the leave type; Overtime rows show the linked attendance date; Payroll History rows show the run, period, amounts and run status. Saving a tab keeps you on the employee and on that tab. A linked user card at the top links to the user account (USR-003 / USR-004) when you may open it.

Important:
- Leave and Overtime saved here are always *pending*; approval is a separate button.
- Salary Structures here create a new effective-dated structure; old structures and past payroll are never overwritten.
- System Account creates or edits the login for this employee; identity fields come from the employee.

December 2026 additions: the Employment section carries **Probation End** (blank = joining date plus 180 days; the HR dashboard and the notification bell remind HR 14 days before) and the related panels gain **Exit / Re-entry Visas** (type, duration 30 to 180 days, start, end, visa number, status, notes; the end date defaults to start plus duration and reminders start half the visa length before expiry, at most 30 days). The **Work Permit** number and expiry come from a document of type Work Permit, exactly like IQAMA and Passport, and are reminded 30 days before expiry. The non-renewal notice date is calculated from the contract end date minus 60 days and is never typed in.

### [HR-DOC-001] Employee Documents / IQAMA

Web address: `https://seera.tech-brit.co.uk/admin/hr/documents`

Purpose:
Register of all employee documents with expiry status.

Navigation:
HR Registers & Approvals → Documents / IQAMA.

Permission required:
HR — view.

What you see:
Cards (Total Documents, Valid, Expiring Soon (60 days), Expired), filters (employee, type, status), table (Employee, Type, Number, Issue, Expiry, Validity, File, Status). Files open or download through Seera; they are not public links.

Important:
Documents are added and renewed on the Employee form (section D). This register has no add form of its own.

### [HR-SHF-001 … 003] Shifts

Web address: `https://seera.tech-brit.co.uk/admin/hr/shifts` (HR-SHF-001) · `https://seera.tech-brit.co.uk/admin/hr/shifts/create` (HR-SHF-002) · `https://seera.tech-brit.co.uk/admin/hr/shifts/{id}/edit` (HR-SHF-003)

Fields: Shift Name *, Shift Code *, Status *, Start Time *, End Time *, Break (minutes) *, Grace (minutes) *, Overtime After (minutes) *. Example: Day Shift, DAY, 07:00–16:00, break 60, grace 15, overtime after 540.

Important:
Grace and overtime-after minutes are stored but are not yet used to calculate late minutes or overtime automatically; those are typed on the attendance record.

### [HR-ATT-001 … 004] Attendance

Web address: `https://seera.tech-brit.co.uk/admin/hr/attendance` (HR-ATT-001) · `https://seera.tech-brit.co.uk/admin/hr/attendance/create` (HR-ATT-002) · `https://seera.tech-brit.co.uk/admin/hr/attendance/{id}/edit` (HR-ATT-003) · `https://seera.tech-brit.co.uk/admin/hr/attendance/mobile` (HR-ATT-004)

Purpose:
Record who was present, late or absent: by HR (manual entry) or by the employee from a phone (location-validated check-in / check-out).

Status: **AVAILABLE** — manual entry (HR) and online mobile check-in / check-out with server-side geofence validation (HR-ATT-004). **Offline check-in / check-out with later synchronisation is AVAILABLE (Phase 1, chapter 23, WF-025).** Location-validated means the server compares the position the phone reports with the site's stored pin and radius; it is not tamper-proof (a compromised device can report a false position) and there is no device attestation.

#### [HR-ATT-005] Attendance Sheet (monthly, per employee)

Web address: `https://seera.tech-brit.co.uk/admin/hr/attendance/sheet/{employee}?month=YYYY-MM`

Purpose:
See one employee's whole month at a glance before preparing salary (client request, 22 December 2026): one row per calendar day with check-in, check-out, **hours worked** (check-out minus check-in minus the shift break; a check-out before the check-in is read as the next day), late and overtime minutes, status and source, plus the month totals (present, late, absent, leave days, hours worked, overtime hours, late minutes).

Navigation:
Employee View → Attendance → Monthly sheet; Attendance register filtered to an employee → Monthly sheet; Payroll Run → the Sheet link on an employee row (opens the run's month).

Permission required:
Attendance — view (the employee must be inside your record scope).

What you see:
Month selector with Previous / Next month, seven summary cards, the daily table with a totals row, Print.

Important:
The sheet is read-only. The same totals are stored on the payroll item of that period (present, leave, absent days; late, worked and overtime minutes) for reference only: salary amounts still follow the approved rule basic + allowances + approved overtime − deductions. Automatic deductions or hourly pay from these figures need a written policy decision first.

#### [HR-ATT-006] Monthly Attendance (one employee, whole month on one screen)

Web address: `https://seera.tech-brit.co.uk/admin/hr/attendance/monthly?employee={employee}&month=YYYY-MM` (add `&mode=hours` or `&mode=times`)

Purpose:
Enter a whole month of attendance for one employee at once (client request, 30 December 2026) instead of one Manual Attendance entry per day: pick the employee and the month, every calendar day of that month is listed once, type each day and press **Save Month**.

Two ways to type a day, chosen with **Enter as** (the default comes from Monthly Entry Rules, HR-ATT-007):

| Enter as | Columns per day | What is stored |
|---|---|---|
| Hours per day (default) | Status · Regular Hours · Over Time (h) | Check-in = the day start of the rules (07:00), check-out = start + hours, overtime minutes = hours × 60. 10 hours → 07:00–17:00; 6.5 hours → 07:00–13:30. |
| Check-in and check-out | Status · Check In · Check Out · Over Time (h) | The typed times; hours worked = check-out − check-in. |

Both write ordinary attendance records, so the Attendance register (HR-ATT-001), the Attendance Sheet (HR-ATT-005), the HR dashboard and payroll (Attendance Pay Rules) read them unchanged. Typing hours or times on a day with no status marks it **Present**; **Absent** and **Leave** store no times. Fridays (or the weekly off day of the rules) are highlighted; hours may still be typed on them.

Navigation:
HR Registers → Attendance → **Monthly Entry** button; Manual Attendance → *Enter a whole month*; Attendance Sheet → *Monthly Entry* (opens the same employee and month).

Permission required:
Attendance — view to open and print the month; Attendance — edit to save it. The employee must be inside your record scope.

What you see:
Employee and month picker (future months are not offered), six summary cards (days present, absent, leave, hours worked, overtime, total hours including overtime), the day table whose last column and totals row show **Total Hours = regular + overtime** (10 + 2 = 12; a Friday with only 5 overtime hours shows 5:00), **Fill working days with 10 h** (or the day start–end times), **Clear empty-able days**, **Save Month**, **Print Month Sheet**.

Important:
* Fill only touches empty working days; a day set to **— none —** with no hours or times is removed when you save. Save reports how many days were saved and cleared.
* Days captured by Mobile Attendance (GPS) are shown locked and are never rewritten here; a day after today cannot be typed.
* Opening a month typed as times in hours mode shows the worked hours of those times; saving it in hours mode rewrites the times from the day start.
* **Print Month Sheet** opens the paper layout (days across, Regular Hours / Over Time / Status rows, No of Hour, Over Time, Total Hours, Days Present / Absent / Leave, Prepared By, Approved By, Signature, Date) for printing or Save as PDF. Pay amounts are not shown or changed here.

#### [HR-ATT-007] Monthly Entry Rules

Web address: `https://seera.tech-brit.co.uk/admin/hr/attendance/monthly/rules`

Purpose:
The company defaults the Monthly Attendance screen starts from, with a **Restore Default Rules** button.

| Rule | Shipped default | Meaning |
|---|---|---|
| Default entry | Hours per day | Hours (Regular Hours / Over Time) or Check-in and check-out |
| Users may switch | Yes | Shows the *Enter as* choice on the monthly screen |
| Weekly off day | Friday | Highlighted and skipped by Fill |
| Day starts at | 07:00 | Check-in written when hours are typed |
| Hours per working day | 10 | What Fill puts on every empty working day (8 for an 8-hour site) |

Permission required:
Attendance — view to read; Attendance — edit to change or restore. Changes are logged in Activity Logs and apply to the next monthly entry; saved records are not changed.
#### [HR-ATT-004] Mobile Attendance (Check In / Check Out)

Web address: `https://seera.tech-brit.co.uk/admin/hr/attendance/mobile`

Who uses it:
Any employee whose login is linked to their employee record, has Mobile Access on and holds Attendance — mobile (the seeded Site In-Charge, Mechanic, Operator and Site Worker roles). Opened from the Attendance list (Mobile Attendance button) or directly by address on the phone.

What you see:
Your employee code and name, project, site, shift (when assigned), the server time and today's state: *Not checked in yet* → **Check in**; *Checked in, not checked out* → **Check out**; *Checked in and out*; *Recorded by HR for today* (a manual record exists, no mobile action). If your account is not eligible the page says why (not linked to an employee, employee inactive, Mobile Access or permission missing, no site assignment, site inactive or not in your project).

How Check in works:
1. Tap **Check in**. The phone asks for location permission (first time) and the page shows "Getting your location…". Nothing is sent until a position exists.
2. The server receives latitude, longitude and accuracy, works out your site from your employee record (never from the phone), computes the distance to the site pin and applies the site's policy. The page shows Site, Allowed radius, Your location accuracy, Distance from site and Inside / Outside / Not enforced.
3. Tap **Confirm check-in**. The server records the attendance with its own clock (the phone clock is never used): date, check-in time, project, site, shift, source **GPS / Mobile**, the geofence result and the position evidence (coordinates, accuracy, distance, time).
4. Later, tap **Check out** and confirm: a fresh position is captured and judged again; the check-in position is kept separately from the check-out position.

Site policy (set on the site, MST-SITE-004): with *Geofence enabled* the distance is compared with the site radius exactly (no hidden tolerance). With *Attendance inside only* an outside position is **blocked** ("You are n m from the site; the allowed radius is r m") and the blocked attempt is logged. Without *Attendance inside only* an outside position is recorded as *Outside*. With *Geofence enabled* off the position is recorded as *Not enforced* (the distance is still kept as evidence). A site without coordinates blocks inside-only check-ins ("ask an administrator to set the site location") and records *Site location unavailable* otherwise. A reported accuracy worse than 2,000 m is refused as unusable; smaller accuracy values are recorded, not judged.

Lateness and overtime: if a shift assignment is in force, check-in later than the shift start plus its grace minutes marks the record *late* with the minutes late; without a shift the record is *present*. Overtime is not derived from check-out; overtime claims stay in the Overtime register and only approved ones reach payroll.

Safeguards: one record per employee per day — a second check-in or a retry after a network error is answered "already checked in"; a second check-out is refused; two simultaneous requests from the same phone produce one record (verified on MySQL with row locks). The request can carry no employee, project or site: those come from your own record, and foreign ids are refused.

Privacy: the position is captured only at the moment you check in or check out. There is no continuous tracking, route recording or background location.

Offline (Phase 1, chapter 23): when the server cannot be reached, the page still requires a location fix, shows an *indicative* result from the last cached site policy and offers **Save check-in on device** / **Save check-out on device**. The action is queued on the phone with a durable identifier, the captured position and the captured time, and appears in Pending Sync. When the connection returns (or on **Sync now**) the server validates it again: eligibility, assignment, geofence from the captured coordinates, captured-time window, one record per day. A synced record shows source **Offline GPS / Synchronized** with its captured time and the server's received time kept separately.

Errors you may see: location permission refused (allow it in the browser settings), location timed out (move to open sky, check location services are on), browser without location support (use a current mobile browser over HTTPS).

Manual attendance and corrections: HR records are marked **Manual** (source typed by HR, geo-fence label typed by HR, no evidence). A GPS / Mobile record opened by HR shows its *Location evidence* read-only; HR may correct times, status, remarks or minutes, but the source, geofence state, employee, site and the captured positions are kept and the correction is logged as "Corrected GPS attendance record".

Navigation:
HR Registers & Approvals → Attendance → + Manual Attendance.

Permission required:
Attendance — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Employee, Date | | Ahmed Hassan, 27-Sep-2026 | Yes | One record per employee per day |
| Shift, Project, Site | Context | Day Shift, Riyadh Commercial Tower, Riyadh Tower - Main Site | No | |
| Check In / Check Out | Times | 07:05 / 16:10 | No | |
| Late (minutes), Overtime (minutes) | Typed by hand | 5 / 0 | Yes | Not calculated automatically |
| Status | present, late, absent, leave, half day | present | Yes | |
| Source | manual / mobile / offline | manual | Yes | Typed labels for HR records. "GPS / Mobile" is written only by Mobile Attendance and cannot be typed |
| Geo-Fence Status | inside / outside / unknown | inside | Yes | Typed label for HR records; GPS / Mobile records carry the server-computed state instead |
| Remarks | Free text | — | No | |

Buttons: Cancel, Save (stays on the record), Save & close (returns to the employee page you came from, otherwise the list). The list offers **Mobile Attendance** (users with Mobile Access and Attendance — mobile), Edit and Delete per row, shows *GPS / Mobile* rows with their geofence state and distance, and can be filtered to one employee (`?employee={id}`, used by the Employee View's View register link, which also offers Back to employee / Show all).

### [HR-LV-001 … 004] Leaves

Web address: `https://seera.tech-brit.co.uk/admin/hr/leaves` (HR-LV-001) · `https://seera.tech-brit.co.uk/admin/hr/leaves/create` (HR-LV-002) · `https://seera.tech-brit.co.uk/admin/hr/leaves/{id}` (HR-LV-003) · `https://seera.tech-brit.co.uk/admin/hr/leaves/{id}/edit` (HR-LV-004)

Purpose:
Request, approve or reject leave and keep the balance.

Navigation:
HR Registers & Approvals → Leaves → + Add Leave.

Permission required:
HR — create / view / edit; HR — approve / reject for the decisions.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Employee, Leave Type | | Ahmed Hassan, Annual Leave | Yes | Leave types are managed by HR ("+ New") |
| Status | pending / approved / rejected | pending | Yes | New requests are pending; approve from the details page |
| Start Date, End Date | | 05-Oct-2026 to 09-Oct-2026 | Yes | |
| Total Days | Calculated from the dates, or an agreed exception | 5 | No | |
| Reason, Supporting Document | | Family visit, PDF | No | Document stored privately |
| Rejection Reason | Only when rejecting | — | Yes when rejecting | |

Buttons: Cancel, Save (opens the leave details, where Approve lives), Save & close (returns to the employee page you came from, otherwise the list); on details: **Approve**, **Reject Request** (asks for a reason), Edit, Attachment, Back to origin when opened from an employee. The list can be filtered to one employee.

What happens after Approve:
Status becomes approved and the days count against the annual entitlement shown on the employee.

### [HR-OT-001 … 003] Overtime

Web address: `https://seera.tech-brit.co.uk/admin/hr/overtime` (HR-OT-001) · `https://seera.tech-brit.co.uk/admin/hr/overtime/create` (HR-OT-002) · `https://seera.tech-brit.co.uk/admin/hr/overtime/{id}/edit` (HR-OT-003)

Fields: Employee *, Date *, Attendance Record (optional link), Hours *, Hourly Rate (SAR) *, Status *, Reason. Amount = hours × rate. Buttons: Cancel, Save, Save & close (returns to the employee page you came from, otherwise the list). **Approve** is a separate button; only approved overtime enters payroll. The list can be filtered to one employee. Permission module: Payroll (there is no separate Overtime module).

### [HR-SAL-001 … 004] Salary Structures

Web address: `https://seera.tech-brit.co.uk/admin/hr/salary-structures` (HR-SAL-001) · `https://seera.tech-brit.co.uk/admin/hr/salary-structures/create` (HR-SAL-002) · `https://seera.tech-brit.co.uk/admin/hr/salary-structures/{id}` (HR-SAL-003) · `https://seera.tech-brit.co.uk/admin/hr/salary-structures/{id}/edit` (HR-SAL-004)

Purpose:
Effective-dated salary definition used by payroll.

Fields: Employee *, Effective From *, Effective To, Basic Salary *, Housing / Transport / Food / Fuel / Other Allowance *, Fixed Deduction *, Status *, and Additional Salary Items (Type allowance/deduction, Name, Amount, Taxable).

Important:
Create a new structure for a change; do not edit history. The employee profile amounts and the active structure are compared and Seera warns when they differ.

### [HR-PAY-001 … 005] Payroll

Safety: Process, Edit, Delete and Approve require access to every stored employee row in the run, as do posting, reversal, settlement and bank export. An earlier open screen cannot overwrite approved payroll history: write actions recheck the current run under a lock. Salary settlement clears the payable identified in the original posted payroll journal, even if Finance changes the posting rule later.

Web address: `https://seera.tech-brit.co.uk/admin/hr/payroll` (HR-PAY-001) · `https://seera.tech-brit.co.uk/admin/hr/payroll/create` (HR-PAY-002) · `https://seera.tech-brit.co.uk/admin/hr/payroll/{id}` (HR-PAY-003) · `https://seera.tech-brit.co.uk/admin/hr/payroll/{id}/edit` (HR-PAY-004) · `https://seera.tech-brit.co.uk/admin/hr/payroll/{id}/items/{item}/payslip` (HR-PAY-005)

Purpose:
Calculate a month's pay for a set of employees, approve it, post it to accounting and print each employee's payslip.

Status: **AVAILABLE** for calculation, approval, accounting posting (Payroll → GL, Phase 1), salary payment from a bank / cash account with reversal, a generic bank transfer export and payslips (Phase 2). NOT YET OPERATIONAL: an official Saudi WPS / Mudad file, GOSI, employee loans, attendance-based proration, partial salary payment and a multi-step payroll approval runtime.

Lifecycle: **Process → Review → Approve → Accounting posting → Salary payment → Payslip.** Process never creates accounting; accounting starts only after approval; the salary payment is a separate Finance step after the posting (WF-022).

Navigation:
HR Registers & Approvals → Payroll → + Create Payroll Run; Run → Process Payroll; Run → Approve Payroll; Run → Accounting → Post to Accounting / Retry Posting / Reverse Posting; Run → employee row → Payslip.

Permission required:
Payroll — create / view / edit; Payroll — process (Process Payroll); Payroll — approve (Approve Payroll); Payroll — post (Post to Accounting, Retry Posting); Payroll — post **and** approve (Reverse Posting); Payroll — post **and** Accounts Payable — process (Record Salary Payment; plus Payroll — approve for Reverse Salary Payment); Payroll — export (Generate / download the bank transfer file); Journal Entries — view to open the journals and see their lines; Accounts Payable — view or Journal Entries — view to see the bank / cash account of a payment; HR — view to open the employee from a row. Post, Reverse, Record Salary Payment and Bank Export also require that you see **every** employee of the run (company scope, or a project-scoped user whose project covers all of them).

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Payroll Month, Payroll Year | Period | September, 2026 | Yes | The posting date of the journal is the period end |
| Period Start, Period End | Dates | 01-Sep-2026 to 30-Sep-2026 | No | Default: the calendar month |
| Branch, Project | Limit the run | Riyadh Head Office / Riyadh Commercial Tower | No | Only active employees of that branch / project are processed |
| Notes | | — | No | |

Buttons: Save (draft); on the run page **Process Payroll** (builds the employee rows; allowed until approval), **Approve Payroll** (processed run only; also triggers the accounting posting), **Post to Accounting** / **Retry Posting** (approved run whose accounting is not posted yet; repeating it never creates a second journal), **Reverse Posting** (posted run with no salary payment recorded; reason required), **Record Salary Payment** (posted, unpaid run; payment date, Cash / Bank account, reference), **Reverse Salary Payment** (paid run; reason required), **Generate bank transfer file** / **Download**, **View Journal**, **Payslip** on each employee row, Edit (until approval), Back.

Run page (HR-PAY-003) sections: header (code, run status, accounting state, period, scope, employees, approved by, gross, allowances / overtime, deductions, net, journal), **Summary**, **Employee rows** (25 per page: employee, department, project, present / leave days, basic, allowances, overtime, gross, deductions, net, Payslip), **Accounting** (state, journal number and status, posting date, debit / credit totals, posted at, posting error, reversal with reason, journal lines for Journal Entries viewers, Post / Retry), **Salary Payment** (payroll payable, paid, remaining, payment state, payment date, payment journal, bank / cash account and reference for Finance viewers, reversed payments, Record / Reverse Salary Payment), **Bank Export** (employee counts by payment method, net total, readiness with the employees to fix, generated files with download, Generate), **Activity** (payroll, accounting, payment and export entries of this run, limited to the users your role may see).

Accounting mapping (Finance configuration, FIN-PR-004): the Automatic Posting Rule **Payroll / Payroll Approved** decides every account; nothing is hard-coded or guessed by name.

| Rule field | Used for | Rule |
|---|---|---|
| Debit Account | Salary expense | One debit line per employee for the **gross** pay (basic + allowances + approved overtime + attendance overtime), carrying the employee's project, site and the project's single active project cost center. Must be an active expense account. |
| Credit Account | Payroll payable | One credit line for the total **net** pay. Must be an active liability account. Bank / Cash is never used: paying salaries is a later step. |
| Deduction Liability Account | Deductions | One credit line for the total deductions. Required whenever any employee row has deductions; must be an active liability account. |
| Auto Post | Posting mode | On: the journal is posted at approval (*Posted to accounting*). Off: a *draft* journal is created and the run shows *Approved — accounting review required* until Finance posts it from FIN-JE-003; a draft is never called posted. |

One original journal per run (source Payroll, reference = run code, posting date = period end, description "Payroll PR-… - September 2026"). No VAT line is ever created. The Project Cost Report (FIN-REP-007) reads payroll through these ledger lines only, so an employee's gross pay is counted once on the project and a reversal removes it.

Accounting states (separate from the run status): Not posted · Approved — not posted · Approved — accounting review required · Approved — posting failed (reason shown; Retry Posting) · Posted to accounting · Accounting reversed.

What blocks posting (the run stays approved and shows the reason; Finance fixes the configuration and uses Retry Posting): no active Payroll / Payroll Approved rule; debit, credit or deduction account missing, inactive or of the wrong type (VAT control accounts are refused); deductions present but no Deduction Liability Account; the salary expense account marked *Cost center required* while an employee's project has no single active project cost center (in the standard chart, 5100 Salary Expense requires a cost center, so every employee's project needs its cost center before posting); a row that does not reconcile (gross ≠ net + deductions).

Immutability: an approved run can no longer be edited, reprocessed or deleted; the payroll journal cannot be edited, cancelled or deleted from Accounting (source-controlled, like bills and invoices); a later salary-structure change never alters the stored rows, the journal or the payslip.

Reverse Posting (Payroll — post and approve): enter the reason; Seera posts an opposite journal dated today, keeps the original journal and the approved run in history and shows *Accounting reversed* with the reason. The run is not reposted automatically; a corrected month is a new payroll run. It is refused while a salary payment is recorded: reverse the salary payment first.

Salary Payment (Phase 2, Payroll — post and Accounts Payable — process): on a run that is *Posted to accounting* and *Not paid*, choose the payment date (server-checked, never in the future), the Cash / Bank account from the Finance payment catalogue (1110 Cash in Hand or 1120 Bank Account, active) and an optional reference, then **Record Salary Payment**. Seera posts one journal dated on the payment date: Dr the payroll payable account credited by the run's own journal for the full net, Cr the chosen bank / cash account. Salary expense is never posted again, no VAT row is created and the Project Cost Report does not move. The run shows *Paid* with Paid / Remaining, the payment journal, date and account; Employee View and payslip show *Paid*. Eligibility: approved, journal posted (a review draft is not enough), accounting not reversed, net payable above zero, not already paid, every employee of the run visible to you. Replay protection: the form carries a one-time key; the same request sent twice answers "already recorded; nothing was added", the same key with other details or for another run is refused, and a second payment on a paid run is refused — one run never clears its payable twice. **Reverse Salary Payment** (plus Payroll — approve; reason required) posts the opposite journal (Dr bank / cash, Cr payroll payable) dated today, keeps the original settlement and its journal in history, makes the run *Not paid* again and allows a new payment. Partial or batch salary payments are not supported in this phase.

Bank Export (Phase 2, Payroll — export): a **generic payroll bank transfer file** (CSV, UTF-8) built from the stored payroll rows — Payroll Period, Payroll Run, Employee Code, Employee Name, Payment Method, Bank Name, IBAN, Net Salary (SAR), Reference (run code / employee code). Only bank-transfer employees are included; cash employees are counted and excluded. The readiness check lists every bank-transfer employee whose bank name is missing or whose IBAN is missing or invalid, and the file is **not generated** until they are corrected on the employee record (HR-EMP-004; the IBAN field is checked for format and check digits and stored without spaces). Each generation freezes a numbered version (v1, v2 …) with its SHA-256; a download always returns exactly the frozen file, so a later change to an employee's bank details or salary never alters an earlier file. After the run is paid no new version is generated; the earlier file stays downloadable. Generation and downloads are logged (who, when, run, file name; never the IBANs). This file is **not** a verified Saudi WPS / Mudad format; an official format needs the bank's or Mudad's specification and a separate sprint.

Payslip (HR-PAY-005): a print-friendly page rendered from the **stored** row, never recalculated: company, period and run, employee (code, name, department, designation, project, branch, IQAMA, payment method / bank / masked IBAN), Basic Salary, Allowances, Approved Overtime, Gross, Deductions, Net Salary, present / leave days (informational), run status, accounting state and journal, salary payment state, generated time and reference. **Print / Save as PDF** uses the browser's print dialog; no PDF file is stored. Open it from the run's employee rows or from Employee View → Payroll; Back returns to where you came from. Permission: Payroll — view (HR — view alone does not open it); a project-scoped user opens only payslips of employees in scope. There is no employee self-service and no public link.

Statuses: draft → processed → approved (run); accounting state and salary payment state (Not paid / Paid) are shown separately. Attendance changes pay under the **Attendance Pay Rules** (HR-PAY-006) in force when the run is processed: absent days, half days, approved unpaid leave and late minutes are deducted and overtime minutes are paid; every row stores the amounts it was given, so a rule change never alters an existing run.

#### [HR-PAY-006] Attendance Pay Rules

Web address: `https://seera.tech-brit.co.uk/admin/hr/payroll-rules`

Purpose:
Decide once, for the whole company, how the attendance register changes the monthly pay (client request, 22 December 2026). The shipped defaults follow Saudi practice and apply from the first payroll run after this release; an administrator or any user with **Payroll — edit** changes them from the screen. Nothing is deducted or paid that the attendance records do not show, and every payroll row explains its own amounts (payslip and run page).

Navigation: HR Registers & Approvals → Pay Rules, or Payroll → Pay Rules button.

Permission required: Payroll — view (read the rules), Payroll — edit (Save Pay Rules, Restore Default Rules).

| Rule | Default | Options | Effect |
|---|---|---|---|
| Attendance affects pay | Yes | No | No: pay = basic + allowances + approved overtime − fixed deductions (the earlier behaviour) |
| Daily rate divisor | Monthly wage ÷ 30 | ÷ days in the month | Daily rate used for every absence deduction |
| Working hours per day | 8 | 1–24 | Hourly rate = daily rate ÷ hours |
| Deduct from | Basic + allowances | Basic salary only | The wage behind the daily and hourly rates |
| Absent day | Deduct one daily rate | No deduction | Attendance status *absent* |
| Half day | Deduct half a daily rate | No deduction | Attendance status *half day* |
| Unpaid leave | Deduct the approved unpaid leave days | No deduction | Approved leave requests whose leave type is marked unpaid (paid leave is never deducted) |
| Day without any attendance record | Ignore | Count as absent | Only switch when every day, including days off, is recorded for everyone |
| Late rule | Late minutes × minute rate | Every N late days = 1 absent day; No late deduction | Late minutes come from the attendance record (after the shift grace period) |
| Late days per absent day (N) | 3 | 1–31 | Used by the "every N late days" rule only |
| Overtime source | Overtime minutes from attendance | Approved overtime records only | With the attendance source, approved overtime records are still paid unless linked to an attendance day already counted |
| Overtime hourly rate from | Basic salary | Basic + allowances | Saudi Labour Law article 107 bases overtime on the basic wage |
| Overtime multiplier | 1.5 | 1–3 | Hourly rate × multiplier per overtime hour |

Worked example with the defaults (shown live on the screen): basic 3,000 + allowances 1,500; daily rate 4,500 ÷ 30 = 150.00; hourly 18.75; 2 absent days −300.00; 45 late minutes −14.06; 3 overtime hours at 12.50 × 1.5 = +56.25.

On the run page each employee row shows the absence and late amounts under Deductions and the attendance overtime under Overtime; the payslip lists *Absence Deduction (days)*, *Late Deduction (minutes)* and *Attendance Overtime (hours)* as separate lines and prints the daily rate used. Net pay never goes below zero: when deductions would exceed the gross, they are limited to the gross and the row says so for HR to review before approval. Accounting is unchanged: gross = net + deductions on every row, so the Payroll / Payroll Approved rule posts exactly as before (the absence and late amounts travel with the other deductions to the deduction liability account).

Buttons: Save Pay Rules; Restore Default Rules (shown only while a rule differs from the default); Back to Payroll. Every save and restore is written to the Activity Log with the rule summary.

### [HR-EOS-001 … 004] End of Service

Web address: `https://seera.tech-brit.co.uk/admin/hr/eosb` (HR-EOS-001) · `https://seera.tech-brit.co.uk/admin/hr/eosb/create` (HR-EOS-002) · `https://seera.tech-brit.co.uk/admin/hr/eosb/{id}` (HR-EOS-003) · `https://seera.tech-brit.co.uk/admin/hr/eosb/{id}/edit` (HR-EOS-004)

Purpose:
Calculate the end-of-service benefit (Saudi Labour Law bands) and approve the settlement.

Fields: Employee *, Termination Date *, Reason For Leaving *, Service Years *, Final Wage (SAR) *, Status, Gratuity Calculation (automatic or manual override), Gratuity Amount, Leave Salary, Other Dues, Deductions, Notes. The details page shows the calculation (first 5 years, after 5 years, entitlement percentage). **Approve** is a separate button. No accounting entry is created.

---

## 7. Customers

| | |
|---|---|
| **Chapter number** | 7 |
| **Chapter name** | Customers |
| **Purpose** | Customer master with contacts, notes, projects, invoices, receipts and ageing in one workspace. |
| **Primary roles** | Marketing Manager, Finance Manager, Any user with Customers — view |
| **Screens in this chapter** | CUS-001, CUS-002, CUS-003, CUS-004 |

Customers follow the Connected Workspace Standard:

```
Customers List  →  View Customer (read-only)  →  Edit / Manage Customer Workspace
```

```
Customer
 ├─ Profile
 ├─ Contacts
 ├─ Notes
 ├─ Projects
 ├─ Invoices
 ├─ Receipts & Balance
 ├─ Ageing
 ├─ Accounting
 ├─ ZATCA E-Invoices
 └─ Activity
```

### [CUS-001] Customers List

Web address: `https://seera.tech-brit.co.uk/admin/master/customers`

Purpose:
Find customers and open View or the workspace.

Who uses it:
Marketing Manager, Finance Manager, Account Assistant.

Navigation:
Master Setup → Customers.

Permission required:
Customers — view.

What you see:
Cards (Total Customers, Active Customers, Receivable Balance, Linked Projects), filters (search by name, code or VAT number; type; status), the table (Customer Code, Customer Name, Rating, Overdue, Contact Person, Total Projects, Receivable, Status) and per row **View**, **Edit / Manage** (only with Customers — edit) and **Delete** (only with Customers — delete; refused while the customer has projects).

### [CUS-002] Add Customer

Web address: `https://seera.tech-brit.co.uk/admin/master/customers/create`

Purpose:
Create a customer with its first contacts and a note in one go.

Who uses it:
Marketing Manager, Account Assistant.

Navigation:
Master Setup → Customers → + Add Customer.

Permission required:
Customers — create.

What you see:
Customer Information, then Office contacts, Site contacts and Shared notes sections.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Customer Name | Legal name | Al Noor Development Co. | Yes | |
| Customer Code | Code | CUS-021 | No | Generated (CUS-…) when left blank |
| Customer Type | Company, Individual or a type you add | Company | Yes | "+ New" adds a type |
| Accepted Payment Types | Cash, Bank or Both | Both | No | Limits which cash or bank account a receipt may use |
| Rating | Green / Amber / Red | Green | No | |
| VAT Number, CR Number | Registration numbers | 300987654300003 / 1010987654 | No | |
| Opening Receivable (SAR) | Balance brought forward as a note | 0 | No | Master data only; it is not posted to accounting |
| Contact Person, Phone, Email | Main contact | Khalid Al-Otaibi, +966 55 222 3333 | No | |
| Credit Limit (SAR) | Agreed limit | 500,000 | No | Informational |
| Linked Receivable Account | Text label | Accounts Receivable - Customers | No | Invoices post to the receivable control account 1200 |
| Status | active / inactive | active | Yes | |
| Billing Address | Address for invoices | King Fahd Road, Riyadh | No | |
| Office contact / Site contact | Contact name, title, phone, email, address (site contact also picks a site of this customer's projects) | Office: Khalid Al-Otaibi | No | A name is required when any contact detail is entered |
| Add a note with this save | Shared note | Gate opens at 7:00 | No | Needs Customers — create |

Buttons:

| Button | What it does |
|---|---|
| Save | Saves and opens the Customer Workspace |
| Save & new | Saves and opens an empty customer form |
| Save & close | Saves and returns to the list |
| Cancel | Leaves without saving |

What happens after Save:
The customer, its contacts and the note are saved together. If a contact is invalid, nothing is saved.

Common mistakes:
- Choosing a site that belongs to another customer's project for a site contact (refused).
- Typing an opening receivable and expecting it in the ledger; it is a note only.

Related screens:
CUS-003, CUS-004, FIN-AR-002.

### [CUS-003] Customer View (read-only)

Web address: `https://seera.tech-brit.co.uk/admin/master/customers/{id}`

Purpose:
Read the customer and all its related information without any risk of changing data.

Who uses it:
Anyone with Customers — view; each section appears only if you also have that section's permission.

Navigation:
Customers → View.

Permission required:
Customers — view (sections: Projects — view, Accounts Receivable — view, Journal Entries — view, ZATCA Invoicing — view, Activity Logs — view).

What you see:
The persistent header (code, name, status, type, rating, VAT and CR numbers, contact, payment channel and credit limit, receivable account, projects count, and, for finance users, outstanding receivable, open invoices and received to date). A tab strip for jumping to sections. The Customer Information table, then each permitted section with its latest 5 rows and a **View all** link. There are no forms and no save buttons.

### [CUS-004] Customer Workspace (Edit / Manage)

Web address: `https://seera.tech-brit.co.uk/admin/master/customers/{id}/edit`

Purpose:
Manage the customer and everything related to it from one page.

Who uses it:
Marketing Manager, Finance Manager.

Navigation:
Customers → Edit / Manage.

Permission required:
Customers — edit. Each tab: Contacts and Notes (Customers), Projects (Projects — view), Invoices, Receipts & Balance, Ageing (Accounts Receivable — view), Accounting (Journal Entries — view), ZATCA E-Invoices (ZATCA Invoicing — view), Activity (Activity Logs — view). Tabs you may not view are not shown.

What you see:
The same header, then tabs. **Profile** is the customer form with Save, Save & new, Save & close and Cancel. The other tabs load when you click them.

| Tab | What you can do |
|---|---|
| Contacts | Add contact (Customers — create), Edit here (Customers — edit), Remove (Customers — delete). Site contacts pick a site of this customer's projects. |
| Notes | Add note (Customers — create) with author and date; Remove (Customers — delete). |
| Projects | See this customer's projects (code, name, manager, budget, status) and open them. Only projects in your scope are listed. |
| Invoices | Invoice number, date, project, taxable, VAT, total, received, balance, status, ZATCA state; View, Edit draft, Record receipt (links to the invoice pages). |
| Receipts & Balance | Approved invoices, Received, Outstanding, Last receipt cards and the receipt list with journal links. Figures use only the invoices you may see. |
| Ageing | Current-state ageing as of today (Current, 1–30, 31–60, 60+ days) of the open invoices you may see, plus the invoice rows with days late. Not a historical as-of report. |
| Accounting | Linked receivable account and the journals created by this customer's invoices and receipts, with drill-through. |
| ZATCA E-Invoices | Invoice type, UUID, state (Not generated … Cleared / Reported), ZATCA status, attempts and last error per approved invoice; View record. Only a ZATCA response makes an invoice cleared or reported. |
| Activity | Recent activity entries for this customer, paged. |

Buttons on the page: View (read-only), Back to Customers.

Important:
- Approving or reopening an invoice and recording a receipt are done on the invoice (FIN-AR-003, FIN-AR-005), never from the customer profile. View, Edit draft and Record receipt from the Invoices tab open the invoice workspace and return to this customer page afterwards.
- Saving the Profile tab does not touch contacts, notes, invoices or projects.

What happens after Save (Profile):
Save keeps you in the workspace; Save & close returns to the list or the page you came from.

Common mistakes:
- Looking for the Add Contact form on the View page: it is only in the workspace.
- Expecting the header outstanding figure to include invoices from projects outside your scope: it never does.

Related screens:
CUS-003, FIN-AR-001, FIN-AR-003, FIN-ZAT-001.

---

## 8. Suppliers

| | |
|---|---|
| **Chapter number** | 8 |
| **Chapter name** | Suppliers |
| **Purpose** | Supplier master with projects, orders, receipts, bills and payments in one workspace. |
| **Primary roles** | Purchase Manager, Finance Manager, Any user with Suppliers — view, Super Admin |
| **Screens in this chapter** | SUP-001, SUP-002, SUP-003, SUP-004, SUP-005 |

Suppliers follow the Connected Workspace Standard:

```
Suppliers List  →  View Supplier (read-only)  →  Edit / Manage Supplier Workspace
```

```
Supplier
 ├─ Profile
 ├─ Projects
 ├─ Purchase Orders
 ├─ Goods Receipts
 ├─ Supplier Bills
 ├─ Payments & Balance
 ├─ Accounting
 └─ Activity
```

### [SUP-001] Suppliers List

Web address: `https://seera.tech-brit.co.uk/admin/master/suppliers`

Purpose:
Find suppliers and open View or the workspace.

Who uses it:
Purchase Manager, Finance Manager.

Navigation:
Master Setup → Suppliers.

Permission required:
Suppliers — view.

What you see:
Cards (Total Suppliers, Active Suppliers, Payable Balance from opening balances, Categories), filters (search by name, code, VAT number or city; category; rating; status), the table (Supplier Code, Supplier Name, City, Rating, Phone, Category, Payable Balance, Status) and per row **View**, **Edit / Manage** (Suppliers — edit) and **Deactivate** (Suppliers — delete).

Important:
Suppliers are deactivated, never deleted: bills, payments, orders and receipts must stay for audit and VAT.

### [SUP-002] Add Supplier

Web address: `https://seera.tech-brit.co.uk/admin/master/suppliers/create`

Purpose:
Create a supplier with its commercial, banking and project links.

Who uses it:
Purchase Manager.

Navigation:
Master Setup → Suppliers → + Add Supplier.

Permission required:
Suppliers — create.

What you see:
Sections Supplier Information, Payment & Banking, Projects this Supplier Works For.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Supplier Name | Legal name | Gulf Steel Trading | Yes | |
| Supplier Code | Code | SUP-014 | No | Generated (SUP-…) when blank |
| Supplier Category | From the list ("+ New") | Materials | No | |
| City / Location | | Dammam | No | |
| Supplier Rating | Green / Amber / Red | Green | No | |
| VAT Number, CR Number | | 300112233400003 / 2050112233 | No | |
| Opening Balance (SAR) | Balance brought forward as a note | 0 | No | Not posted to accounting |
| Contact Person, Phone, Email, Address | | Saleh Al-Amri | No | |
| Status | active / inactive | active | Yes | |
| Payment Terms | From the list ("+ New") | 30 Days | No | Bills saved without a due date fall due after these days |
| Accepted Payment Types | Cash, Bank, Both | Bank | No | Limits the accounts offered when paying this supplier |
| Linked Payable Account | Payables control account or a sub-account under it ("+ New") | 2100 - Accounts Payable | No | Bills and payments post to this account |
| Bank Name, Account Holder Name, IBAN | | Al Rajhi Bank / Gulf Steel Trading / SA03… | No | |
| Projects this Supplier Works For | Tick the projects | Riyadh Commercial Tower | No | Managed from the Projects tab once the supplier exists |

Buttons: Save (opens the Supplier Workspace), Save & new, Save & close, Cancel.

Common mistakes:
- Choosing an account outside the payables group as the linked account (refused).
- Setting "Cash" as the accepted payment type for a supplier you pay by bank transfer: the payment form will not offer the bank account.

### [SUP-003] Supplier View (read-only)

Web address: `https://seera.tech-brit.co.uk/admin/master/suppliers/{id}`

Purpose:
Read the supplier and its related records safely.

Navigation:
Suppliers → View.

Permission required:
Suppliers — view; sections need Purchase Orders, Goods Receipts, Accounts Payable, Journal Entries or Activity Logs view.

What you see:
The header (code, name, status, category, city, VAT and CR numbers, contact, payment terms and channel, payable account, projects count, and for finance users the outstanding payable and paid to date), a tab strip, the Supplier Information table, and each permitted section with the latest 5 rows and **View all**. No forms.

### [SUP-004] Supplier Workspace (Edit / Manage)

Web address: `https://seera.tech-brit.co.uk/admin/master/suppliers/{id}/edit`

Purpose:
Manage the supplier and work with its orders, receipts, bills and payments from one page.

Who uses it:
Purchase Manager, Finance Manager.

Navigation:
Suppliers → Edit / Manage.

Permission required:
Suppliers — edit. Tabs: Projects (Suppliers; linking needs Suppliers — edit and Projects — view), Purchase Orders (Purchase Orders — view), Goods Receipts (Goods Receipts — view), Supplier Bills and Payments & Balance (Accounts Payable — view), Accounting (Journal Entries — view), Activity (Activity Logs — view).

| Tab | What you can do |
|---|---|
| Profile | The supplier form with Save, Save & new, Save & close, Cancel. The project checklist is not on this tab; use Projects. |
| Projects | Link a project (drop-down of projects you can see) or Unlink. |
| Purchase Orders | PO number, date, project/site, amount, received / ordered with the outstanding quantity, status; View PO. |
| Goods Receipts | GRN number, PO, project/site, date, value, status, invoiced state (Invoiced / n uninvoiced); View GRN; **Create Supplier Bill** on a posted receipt with uninvoiced quantity (needs Accounts Payable — create). The bill form opens pre-filled and returns to this tab when closed. |
| Supplier Bills | Bill number, date, project/site, total, paid, balance, status, matched GRN lines; View, Edit draft, Record payment (links to the bill pages). |
| Payments & Balance | Approved bills, Paid, Outstanding, Last payment cards and the payment list with journal links. Only bills you may see are counted. |
| Accounting | Linked payable account and the journals created by this supplier's bills and payments. |
| Activity | Recent activity for this supplier, paged. |

Important:
Approve, Pay and Reopen a bill only on the bill itself (FIN-AP-003, FIN-AP-005). Post a goods receipt only on the receipt (INV-GRN-003).

Related screens:
INV-PO-001, INV-GRN-001, FIN-AP-001, WF-002, WF-010.

---

## 9. Accounting & Finance

| | |
|---|---|
| **Chapter number** | 9 |
| **Chapter name** | Accounting & Finance |
| **Purpose** | Chart of accounts, journals, ledger, supplier bills, customer invoices, VAT, cost centers and financial reports. |
| **Primary roles** | Finance Manager, Account Assistant, Finance Manager (company-level users only) |
| **Screens in this chapter** | FIN-DASH-001, FIN-COA-001, FIN-COA-002, FIN-COA-003, FIN-COA-004, FIN-JE-001, FIN-JE-002, FIN-JE-003, FIN-JE-004, FIN-GL-001, FIN-AP-001, FIN-AP-002, FIN-AP-003, FIN-AP-004, FIN-AP-005, FIN-AR-001, FIN-AR-002, FIN-AR-003, FIN-AR-004, FIN-AR-005, FIN-VAT-001, FIN-VAT-002, FIN-CC-001, FIN-CC-002, FIN-CC-003, FIN-CC-004, FIN-PR-001, FIN-PR-002, FIN-PR-003, FIN-PR-004 |

### How accounting works in Seera (read this first)

- Every financial document (supplier bill, customer invoice, payment, receipt, goods receipt, stock issue, stock adjustment) creates its **journal entry automatically** when you approve or post it. You do not type these journals.
- **Save** keeps a document as a *draft*. A draft has no accounting effect and no VAT effect.
- For new Supplier Bills, **all required runtime approvals** complete before existing bill posting is attempted. A failed accounting attempt preserves approval history and exposes **Retry Posting** to Finance. Legacy bills and Customer Invoices retain their explicitly labelled **Approve & Post** path; **Post** applies to journals/stock documents. Accounting failures roll back financial writes. A review journal is not payable until actually posted.
- **Pay** and **Record Receipt** create their own journals when you record them.
- A **finalized VAT period** is sealed: no document with VAT dated inside it can be approved, corrected or recalculated.
- Posted journals are never edited. Corrections are made by **Reopen** (which posts a reversing entry) or by a new manual journal.

Accounting entries created by the normal workflow (all amounts from the training dataset):

| Event | Debit | Credit |
|---|---|---|
| Goods receipt GRN-2026-0008 posted (6,000 kg Reinforcement Steel 16mm at 3.00) | 1400 Inventory Asset 18,000 | 2150 Goods Received Not Invoiced 18,000 |
| Supplier bill GST-INV-1045 approved, matched to that receipt (15% VAT) | 2150 GRNI 18,000 · 1300 Input VAT 2,700 | 2100 Accounts Payable 20,700 |
| Supplier bill approved, direct service line 500 | 5200 Material Expense (or chosen account) 500 · 1300 Input VAT 75 | 2100 Accounts Payable 575 |
| Supplier payment 20,700 by bank | 2100 Accounts Payable 20,700 | 1120 Bank Account 20,700 |
| Customer invoice approved, 2,000 + VAT | 1200 Accounts Receivable 2,300 | 4100 Project Revenue 2,000 · 2210 Output VAT 300 |
| Customer receipt 2,300 by bank | 1120 Bank Account 2,300 | 1200 Accounts Receivable 2,300 |
| Stock issue of 3 units to a project | 5200 Material Expense 300 | 1400 Inventory Asset 300 |

### [FIN-DASH-001] Accounting Dashboard

Web address: `https://seera.tech-brit.co.uk/admin/accounting/dashboard`

Purpose:
The finance picture and the action queue.

Who uses it:
Finance Manager.

Navigation:
Finance → Accounting Dashboard.

Permission required:
Accounting Dashboard — view.

What you see:
Cards Cash in Hand, Bank Balance, Accounts Payable, Accounts Receivable, VAT Payable (all-time output minus input), Unposted Journals, ZATCA Failed Invoices, Monthly Revenue; tables Current month (revenue and expenses), Finance Action Queue (draft bills, draft invoices, unposted journals, failed ZATCA), supplier and customer balances by days overdue, VAT Summary, ZATCA Status Summary, Recent Journal Entries; buttons + Journal Entry, Financial Reports, Open (per queue), Open VAT, Open ZATCA, View All.

### [FIN-COA-001 … 004] Chart of Accounts

Web address: `https://seera.tech-brit.co.uk/admin/accounting/chart-of-accounts` (FIN-COA-001) · `https://seera.tech-brit.co.uk/admin/accounting/chart-of-accounts/create` (FIN-COA-002) · `https://seera.tech-brit.co.uk/admin/accounting/chart-of-accounts/{id}` (FIN-COA-003) · `https://seera.tech-brit.co.uk/admin/accounting/chart-of-accounts/{id}/edit` (FIN-COA-004)

Purpose:
The list of ledger accounts, as a tree.

Who uses it:
Finance Manager.

Navigation:
Finance → Chart of Accounts → + Add Account.

Permission required:
Chart of Accounts — create / view / edit.

Fields (Add / Edit Account):

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Account Code | Number | 5310 | Add: no (next free code under the parent); Edit: yes | Must be unique |
| Account Name | Name | Diesel Expense | Yes | |
| Account Type | asset, liability, equity, revenue, expense | expense | Yes | |
| Parent Account | The account above it | 5300 - Fuel Expense | No | |
| Opening Balance (SAR) | Balance brought forward | 0 | Yes | Shown in the balance sheet, trial balance and ledger for company-level users |
| Normal Balance | debit / credit | debit | Yes | |
| VAT Applicable, Cost Center Required | Flags | No / Yes | No | Stored; not enforced today |
| Status | active / inactive | active | Yes | An inactive account refuses new postings |

Buttons: Cancel, Save, Save & new, Save & close. Delete on the list deactivates an account that has transactions or sub-accounts instead of deleting it.

Standard accounts used by the workflow: 1110 Cash in Hand, 1120 Bank Account, 1200 Accounts Receivable, 1300 Input VAT Receivable, 1400 Inventory Asset, 2100 Accounts Payable, 2150 Goods Received Not Invoiced, 2210 Output VAT, 2300 Salary Payable, 3100 Owner Equity, 4100 Project Revenue, 5200 Material Expense, 5600 Inventory Adjustment Expense.

### [FIN-JE-001 … 004] Journal Entries

Web address: `https://seera.tech-brit.co.uk/admin/accounting/journal-entries` (FIN-JE-001) · `https://seera.tech-brit.co.uk/admin/accounting/journal-entries/create` (FIN-JE-002) · `https://seera.tech-brit.co.uk/admin/accounting/journal-entries/{id}` (FIN-JE-003) · `https://seera.tech-brit.co.uk/admin/accounting/journal-entries/{id}/edit` (FIN-JE-004)

Purpose:
Record a manual, balanced accounting entry and post it to the ledger.

Who uses it:
Finance Manager.

Navigation:
Finance → Journal Entries → + Add Journal Entry.

Permission required:
Journal Entries — create / view / edit; Journal Entries — post to post.

What you see (Add / Edit):
Journal Header and Journal Lines (Account, Description, Debit, Credit, Cost Center, Project, Site, running Totals).

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Journal Date | Date of the entry | 27-Sep-2026 | Yes | A VAT account line inside a finalized VAT period is refused |
| Reference Number | Your reference | ADJ-09-2026 | No | |
| Source Module | Manual, or the module it relates to | Manual | Yes | |
| Cost Center | Default cost center | CC-RCT-01 | No | |
| Status | draft / approved / cancelled | draft | Yes | Posting is a separate action |
| Description | What the entry is for | Bank charges September | No | |
| Lines | At least two lines; each line one account with a debit or a credit; optional cost center, project, site | 5200 Material Expense Dr 100 / 1120 Bank Cr 100 | Yes | Debits must equal credits; accounts must be active; a project-scoped user may only use their own projects and sites |

Buttons: Cancel, Save (opens the journal's details), Save & new, Save & close; on details: **Post to Ledger**, **Cancel Entry** (unposted only), Edit.

What happens after Post:
The journal is posted with your name and time, appears in the General Ledger and the reports, and can no longer be edited, deleted or cancelled.

Common mistakes:
- Unequal totals (refused).
- Using an inactive account (refused with the account name).
- Expecting to reverse a posted manual journal with a button: post a new opposite journal instead.

### [FIN-GL-001] General Ledger

Web address: `https://seera.tech-brit.co.uk/admin/accounting/general-ledger`

Purpose:
See every posted line, with an opening and a running balance.

Navigation:
Finance → General Ledger.

Permission required:
General Ledger — view.

What you see:
Filters (account, cost center, project, site, source, from / to, posted only), cards Total Debit, Total Credit, Opening Balance, and the lines (Date, Voucher, Account, Description, Source, Cost Center, Debit, Credit, Balance). The Voucher opens the journal. Opening balance = the account's opening balance (company-level users only) plus all posted movement before the "from" date; the running balance continues across pages.

### [FIN-AP-001] Accounts Payable (Supplier Bills)

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-payable`

Purpose:
Register of supplier bills and the recent payments.

Who uses it:
Finance Manager, Account Assistant.

Navigation:
Finance → Accounts Payable.

Permission required:
Accounts Payable — view.

What you see:
Cards Outstanding Payable, Overdue Bills, Draft Bills, Paid This Month; filters (search, supplier, status, dates); the bills table (Bill Number, Supplier, Bill Date, Due Date, Taxable, VAT, Total, Paid, Balance, financial Status and separate Approval Status) with **View**, explicitly labelled legacy approval for eligible legacy drafts, and **Pay** only for payable bills with a posted journal. Recent Supplier Payments remain unchanged.

### [FIN-AP-002] Add Supplier Bill and [FIN-AP-004] Edit Supplier Bill

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-payable/create` (FIN-AP-002) · `https://seera.tech-brit.co.uk/admin/accounting/accounts-payable/{id}/edit` (FIN-AP-004)

Purpose:
Enter a supplier's invoice, either against goods already received or as a direct service bill.

Who uses it:
Account Assistant, Finance Manager.

Navigation:
Finance → Accounts Payable → + Add Supplier Bill. Or from a posted goods receipt (INV-GRN-003) or the supplier workspace: **Create Supplier Bill** (pre-filled).

Permission required:
Accounts Payable — create (edit for FIN-AP-004; drafts only).

What you see:
Bill Information and Bill Lines. Each line has Description, **Received Goods (GRN)**, **Invoiced Qty**, Expense Category, Expense Account, Qty, Unit Price, Cost Center.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Supplier | Select the supplier | Gulf Steel Trading | Yes | Supplier must already exist |
| Bill Number | The supplier's invoice number | GST-INV-1045 | Yes | The same number cannot be entered twice for one supplier |
| Reference Number | PO or delivery reference | PO-2026-0012 | No | |
| Bill Date | Invoice date | 27-Sep-2026 | Yes | Not in the future; decides the VAT period |
| Due Date | Payment due | 27-Oct-2026 | No | Filled from the supplier's payment terms when blank |
| VAT Rate (%) | VAT percentage | 15 | Yes | Applied to every line |
| Project, Site, Cost Center | Dimensions | Riyadh Commercial Tower / Riyadh Tower - Main Site / CC-RCT-01 | No | |
| Notes | | — | No | |
| Line: Description | What was billed | Reinforcement Steel 16mm | Yes (or filled from the receipt) | |
| Line: Received Goods (GRN) | The posted receipt line this bill line invoices | GRN-2026-0008 · Reinforcement Steel 16mm · 6,000 left @ 3.00 | No | Only this supplier's uninvoiced receipt lines are offered. Leave "Direct / service line" for services |
| Line: Invoiced Qty | Quantity of the receipt line invoiced now | 6,000 | Yes when a GRN line is chosen | Cannot exceed what is still uninvoiced |
| Line: Expense Category, Expense Account | Where a direct line is charged | Materials / 5200 - Material Expense | No | For a matched line the account only receives a price difference |
| Line: Qty, Unit Price | Invoice quantity and price | 6,000 × 3.00 | Unit price yes | Defaults from the receipt when a GRN line is chosen |
| Line: Cost Center | | CC-RCT-01 | No | |

Buttons: Cancel, Save (opens the bill details), Save & new, Save & close. When the form was opened from a goods receipt, the supplier workspace or a purchase order's Goods Receipts section, Cancel and Save & close return there.

Important:
Saving a bill never posts accounting. Rows without a description or unit price are ignored.

What happens after Save:
The bill is a draft with status *draft*. It appears in the supplier's workspace and in this register.

Common mistakes:
- Entering a bill for received goods without choosing the GRN line: the goods would be expensed a second time. Always match received goods.
- Asking for more Invoiced Qty than the receipt has left (refused with the remaining quantity).
- Choosing a receipt of another supplier (refused).

Related screens:
FIN-AP-003, INV-GRN-003, SUP-004, WF-010.

### [FIN-AP-003] Supplier Bill Details

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-payable/{id}`

Purpose:
Approve, pay, reopen or read a bill.

Who uses it:
Finance Manager.

Navigation:
Accounts Payable → View.

Permission required:
Accounts Payable — view always; create for the original creator's Submit or edit for an authorized editor's Submit; approve/reject plus current step eligibility for decisions; post AND retry for Retry Posting; process for Record Payment; edit for corrections. Reopen additionally requires Super Admin and approve. Project/site scope is checked on every server action.

What you see:
The bill is a **light document workspace**. A header stays at the top: Bill Number, Supplier (with a View link for Suppliers — view), status and payment state (Draft, not posted / Awaiting payment / Overdue / Partly paid / Paid in full), bill and due dates, Project / Site, the matched goods receipts and their purchase orders (links need Goods Receipts — view and Purchase Orders — view), **Total**, **Paid**, **Outstanding payment**, and the accounting journal (link needs Journal Entries — view). The header also shows separate approval status and actual accounting state. A section bar links to Bill Info · Lines · GRN Matches · VAT · Approval · Accounting Entry · Payments · Balance · Activity; a section is present only when your role may read it.

| Section | What it shows |
|---|---|
| Bill Info | Cards (taxable, VAT, total, balance) and Bill Information |
| Lines | Bill Lines with the Received Goods column (receipt number × quantity, accrued amount, or "Direct / service") |
| GRN Matches | One row per matched receipt line: goods receipt, purchase order, item, matched quantity, accrued amount (what the receipt posted to GRNI), billed amount, variance and match state — *Provisional (bill still draft)*, *Reserved for this approval (not invoiced)*, or *Invoiced (bill approved)* |
| VAT | VAT rate, taxable amount, input VAT, total and whether the VAT ledger row exists yet |
| Approval | Attempt number, submitter/time, current step, required role/user, decision actor/time/comment, rejected history, explicit Submit/Resubmit and eligible Approve/Reject actions |
| Accounting Entry | Actual journal state (including draft review mode), lines and link (Journal Entries — view). Approval-controlled snapshots cannot be independently edited, cancelled or deleted |
| Payments | Every payment with account, method, purpose, reference and journal; Record Payment for open bills |
| Balance | Bill total, paid to date, outstanding payment, due date with the overdue days, payment state |
| Activity | The latest entries that name this bill (Activity Logs — view), with View all |

Buttons:

| Button | What it does |
|---|---|
| Back | Returns to where you opened the bill from — the purchase order's Billing section, the goods receipt or the supplier workspace — otherwise to Accounts Payable |
| Submit for Approval / Resubmit for Approval | Explicitly creates a required sequential approval attempt. No supported workflow: blocked with administrator guidance, never silently falls back. Pending/approved fields and matches are frozen |
| Approve / Reject | Only the current eligible required step. Reject requires a reason. All required steps must approve before posting is attempted; conflicting retries cannot rewrite history |
| Retry Posting | Finance post + retry permissions. Rechecks approved authority under a bill lock and reuses existing accounting. Never creates a second journal or consumes GRN quantity/VAT/AP twice |
| Legacy Approve & Post | Existing legacy drafts only, before explicit runtime enrolment. Reuses existing accounting; old paid/posted history is not backfilled |
| Record Payment | Opens FIN-AP-005 only when financial status is unpaid/partially paid AND the bill journal is actually posted; approval completion or a review journal alone is insufficient |
| Reopen for Correction | Super Admin only, unpaid bills with no payments: posts a reversing journal, withdraws the VAT row, releases the receipt quantities and returns the bill to *draft* with your reason |
| Edit | Drafts only |

Financial statuses remain draft → unpaid → partially_paid → paid. Separate approval labels are Draft—not submitted, Pending Approval, Rejected, Approved—Posting Pending, Approved, and Correction—new approval required. Reopen preserves the old approved attempt and requires a new explicit submission before reposting. Failed posting retains approved history and a Finance-visible error; retry is source-locked. Review-mode journals keep payment blocked until Journal Entries → Post to Ledger.

Submission reserves matched GRN capacity without invoicing it or creating accounting. Competing bills cannot take it. Rejection retains the reservation; authorized correction replaces it atomically. Submitted history cannot be deleted. Source-linked Site Expense financial values remain immutable; bill approval is a separate Finance control. See [WF-019](#wf-019-supplier-bill-approval-and-payment).

### [FIN-AP-005] Record Supplier Payment

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-payable/{id}/payment`

Purpose:
Pay all or part of an open bill.

Navigation:
Supplier Bill Details → Record Payment, or Purchase Order → Billing & GRN Matching → Record Payment.

Permission required:
Accounts Payable — process.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Payment Date | Date paid | 30-Sep-2026 | Yes | |
| Paid From (Cash / Bank Account) | The account money left | 1120 - Bank Account | Yes | Only the channels the supplier accepts are offered |
| Payment Method | Cash, Bank Transfer, Cheque | Bank Transfer | Yes | |
| Purpose | Bill payment, advance, etc. | Bill payment | Yes | |
| Payment Amount (SAR) | Amount | 20,700.00 | Yes | Cannot exceed the outstanding balance |
| Reference Number, Notes | | TRF-88123 | No | |

Buttons: Record Payment, Back (Back to Bill), Cancel. Back and Cancel return to the page you came from: the bill, or the purchase order's Billing section. After Record Payment you return there as well.

What happens after Record Payment:
A journal Dr Accounts Payable / Cr Cash or Bank is posted, the bill's paid and balance amounts update and the status moves to partially_paid or paid. If the same payment is submitted twice (double click, browser retry) the second one is recognised and nothing is added.

### [FIN-AR-001 … 011] Accounts Receivable (Customer Invoices, Receipts, Credit / Debit Notes, Customer Credits and the printable invoice)

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable` (FIN-AR-001) · `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/create` (FIN-AR-002) · `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/{id}` (FIN-AR-003) · `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/{id}/edit` (FIN-AR-004) · `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/{id}/receipt` (FIN-AR-005)

These screens share Finance entry conventions with Accounts Payable, but Customer Invoices do NOT use Approval Runtime yet; their existing one-click approval remains.

Add Customer Invoice (FIN-AR-002) fields: Customer *, Invoice Number (generated when blank), Invoice Date * (not in the future), Due Date, VAT Rate (%) *, Project, Cost Center, Notes, and lines with Item / Description *, Qty, Unit Price, Revenue Account, Cost Center. Buttons: Cancel, Save, Save & new, Save & close.

#### Customer Invoice Details (FIN-AR-003) — the finance document workspace

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/{id}`

The invoice page is a **read-only document workspace**: everything about one invoice is read here, while approval, receipts and reopening stay explicit actions. Opening the page never changes data.

Lifecycle: Save creates a *draft* (no accounting, no VAT, no local e-invoice record). **Approve & Post** posts Dr 1200 Accounts Receivable / Cr revenue per line / Cr 2210 Output VAT, records the output VAT row and creates the local e-invoice record; the invoice becomes *unpaid*. Each **Record Receipt** posts Dr cash or bank / Cr 1200 and moves the invoice to *partially_paid* or *paid*. **Reopen for Correction** (Super Admin only; unpaid, no receipts, local record not cleared) reverses the journal, withdraws the VAT row, cancels the local record and returns the invoice to *draft*. Statuses: draft → unpaid → partially_paid → paid.

View vs Edit: View (this page) has no save buttons. **Edit Draft** opens FIN-AR-004 only while the invoice is a draft and only with Accounts Receivable — edit; an approved invoice can no longer be edited or deleted.

Header (always visible): invoice number, status and payment state (Draft, not posted / Awaiting receipt / Overdue by n days / Partly received / Received in full), Customer with **View** (Customers — view) and **Manage** (Customers — edit) links, invoice and due dates, Project (link needs Projects — view) and cost center, local e-invoice state, **Total** with VAT, **Received**, **Outstanding**, Accounting (Posted with the journal link for Journal Entries — view, or Not posted yet).

Section bar: Invoice Information · Invoice Lines · Customer · Project / Cost Center · VAT · Accounting · Receipts · Balance / Ageing · ZATCA E-Invoice · Activity. A section is present only when your role may read it.

| Section | What it shows | Needs |
|---|---|---|
| Invoice Information | Cards (taxable, VAT, total, outstanding), number, customer, dates, project, cost center, subtotal, VAT, total, received, outstanding, status, local e-invoice state, notes | Accounts Receivable — view |
| Invoice Lines | Description, quantity, unit price, revenue account, cost center, taxable, VAT %, VAT, line total (the stored figures; no recalculation) | Accounts Receivable — view |
| Customer | Code and name, VAT and CR numbers, contact, accepted payment types, the customer's outstanding across the invoices you may see, View Customer / Manage Customer | Customers — view (Manage needs edit) |
| Project / Cost Center | Project code, name, customer and status, cost center, View Project. A site is not recorded on a customer invoice | Projects — view |
| VAT | Rate, taxable, output VAT, total, VAT treatment, whether the VAT ledger row exists (recorded on approval) | Accounts Receivable — view |
| Accounting | The posted journal: accounts, project / cost center, debit, credit, journal number, date, status, View Journal. View only | Journal Entries — view |
| Receipts | Receipts of this invoice only (date, account, method, amount, reference, journal), 10 per page, Record Receipt for open invoices | Accounts Receivable — view (Record Receipt needs process) |
| Balance / Ageing | Invoice total, received with the receipt count, outstanding, due date, days overdue, ageing bucket (the shared Current / 1–30 / 31–60 / 60+ rule as of today), payment state | Accounts Receivable — view |
| ZATCA E-Invoice | Invoice type, UUID, environment, state, local validation, stamp (time and ICV), submission (time, attempts), ZATCA status with cleared / reported time, warnings / errors, last error, lock notice; actions Generate & validate XML, Submit to ZATCA (post), Retry (retry), Download signed XML (export), ZATCA Compliance Record link | ZATCA Invoicing — view (actions: post / retry / export) |
| Activity | Latest entries that name this invoice, limited to the users your role may see, with View all | Activity Logs — view |

Buttons:

| Button | What it does |
|---|---|
| Edit Draft | Opens FIN-AR-004 (draft only; Accounts Receivable — edit). Save stays on the invoice, Save & close returns to where you came from |
| Approve & Post | Draft only; Accounts Receivable — approve. Refused when the VAT period is finalized or an account is inactive |
| Record Receipt | Open invoices only; Accounts Receivable — process. Opens FIN-AR-005 and returns here (or to the customer / project page you came from) afterwards |
| View Journal | Journal Entries — view; opens the posted journal |
| Reopen for Correction | Super Admin with Accounts Receivable — approve; unpaid, no receipts, local record not cleared |
| Back to origin / Back to Accounts Receivable | Returns to the customer or project page the invoice was opened from, otherwise to the register |

Scope: a project-scoped user cannot open, edit or receive against an invoice of another project (not found), and the customer outstanding figure counts only the invoices that user may see.

E-invoice truth: the ZATCA E-Invoice section shows the compliance record state. "Not generated", "Validated locally" and "Stamped" are Seera states; only "Cleared by ZATCA" or "Reported to ZATCA" come from a ZATCA response, and "Submission outcome unknown" means the answer never arrived and must be verified (chapter 14). Once an invoice is stamped or submitted it can no longer be edited or reopened.

Record Customer Receipt (FIN-AR-005) fields: Receipt Date *, Received Into (Bank / Cash Account) * (only the channels the customer accepts), Payment Method * (must match the account: Cash for the cash account, Bank Transfer or Cheque for the bank), Received Amount (SAR) * (not more than the outstanding balance), Reference Number, Notes. Buttons: Record Receipt, Back / Back to Invoice, Cancel. Back, Cancel and a recorded receipt all return to the page you came from (the invoice, or the customer / project page). Repeated submissions are recognised and not added twice; a key sent against a different invoice is refused.

Statuses: draft → unpaid → partially_paid → paid.

### [FIN-VAT-001] VAT Management and [FIN-VAT-002] VAT Period

Web address: `https://seera.tech-brit.co.uk/admin/accounting/vat` (FIN-VAT-001) · `https://seera.tech-brit.co.uk/admin/accounting/vat/{id}` (FIN-VAT-002)

Purpose:
Review the VAT return figures per quarter and finalize the period.

Who uses it:
Finance Manager with a company-level role (project, site and warehouse scoped users cannot open VAT screens).

Navigation:
Finance → VAT Management → View (period).

Permission required:
VAT Management — view; process for Recalculate; approve for Finalize.

What you see:
Cards Output VAT (Sales), Input VAT (Purchases), VAT Payable, VAT Exceptions (rows without a period), Draft Output VAT and Draft Input VAT (unapproved documents, shown separately so the return and the invoice list never look out of step); the VAT Periods table (Period, Start, End, Sales Taxable, Output VAT, Purchase Taxable, Input VAT, VAT Payable, Transactions, Status) with **Recalculate**, **Finalize** and **View**; Recent VAT Transactions.

Buttons:

| Button | What it does |
|---|---|
| Recalculate | Re-adds the period's VAT transactions (draft periods only) |
| Finalize / Finalize Period | Recalculates and seals the period. From then on no VAT-bearing document dated inside it can be approved, reopened or recalculated |
| VAT Report | Opens FIN-REP-006 |

Important:
- Periods are created by the system setup (one per quarter); there is no screen to add a period.
- Finalize cannot be undone from a screen. Check the draft figures first.
- A zero-VAT document does not create a VAT row.

### [FIN-ZAT-001] ZATCA E-Invoicing and [FIN-ZAT-002] ZATCA Record

Web address: `https://seera.tech-brit.co.uk/admin/accounting/zatca` (FIN-ZAT-001) · `https://seera.tech-brit.co.uk/admin/accounting/zatca/{id}` (FIN-ZAT-002)

Status: **AVAILABLE (Phase 2, sprint 1)**. See chapter 14.

### [FIN-CC-001 … 004] Cost Centers

Web address: `https://seera.tech-brit.co.uk/admin/accounting/cost-centers` (FIN-CC-001) · `https://seera.tech-brit.co.uk/admin/accounting/cost-centers/create` (FIN-CC-002) · `https://seera.tech-brit.co.uk/admin/accounting/cost-centers/{id}` (FIN-CC-003) · `https://seera.tech-brit.co.uk/admin/accounting/cost-centers/{id}/edit` (FIN-CC-004)

Purpose:
Codes that tag journal lines, bills and invoices for cost reporting.

Fields: Cost Center Code *, Cost Center Name *, Type * (branch, department, project, site, warehouse), Linked Record, Manager, Status *. Buttons: Cancel, Save, Save & new, Save & close. Details show the posted lines and a ledger link. A cost center with journal lines is deactivated instead of deleted.

Important:
Project cost reporting uses the project set on each line, not the cost center.

### [FIN-PR-001 … 004] Automatic Posting Rules

Web address: `https://seera.tech-brit.co.uk/admin/accounting/posting-rules` (FIN-PR-001) · `https://seera.tech-brit.co.uk/admin/accounting/posting-rules/create` (FIN-PR-002) · `https://seera.tech-brit.co.uk/admin/accounting/posting-rules/{id}` (FIN-PR-003) · `https://seera.tech-brit.co.uk/admin/accounting/posting-rules/{id}/edit` (FIN-PR-004)

Purpose:
One row per automatic journal event (Inventory Purchase, Stock Issued, Stock Adjusted, Bill Approved, Invoice Approved, Payment Recorded, Receipt Recorded, Payroll Approved, Site Expense Approved).

Status: **PARTIAL**. For every event the **Auto Post** switch changes behaviour: when it is off, the event creates a *draft* journal that a finance user must post by hand (review mode). For the document events (bills, invoices, payments, receipts, stock, Site Expenses) the debit and credit accounts, cost center rule and approval flag on the rule are informational; real accounts come from the documents. **Payroll / Payroll Approved is the real mapping for payroll posting (WF-021):** its Debit Account is the salary expense (one line per employee, gross, with the employee's project and cost center), its Credit Account the payroll payable (total net) and its **Deduction Liability Account** the employee deductions (required when a run has deductions). All three must be active accounts of the right type (expense / liability / liability); VAT control accounts are refused; a run cannot be posted while the rule is inactive or incomplete, and the run shows the reason. Site Expense Approved fires after final required approval for Cash/Bank/Reimbursement. Supplier Credit instead creates a draft Supplier Bill. A missing active Site Expense rule also creates a draft journal, not an automatic ledger posting.

Fields: Source Module *, Trigger Event *, Cost Center Rule *, Debit Account, Credit Account, Deduction Liability Account (Payroll only), Auto Post, Approval Required, Status *, Notes. Buttons: Cancel, Save, Save & new, Save & close.

---

#### Printable Customer Invoice (FIN-AR-011)

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/{id}/print` — from the invoice workspace, **Print Invoice** (approved invoices only; Accounts Receivable — view; drafts have no issued values and are refused).

A bilingual (English / Arabic, right-to-left for the Arabic parts) A4 page for the browser's print dialog or "Save as PDF": tax invoice or simplified tax invoice heading, invoice number, issue / supply / due dates, project, the **ZATCA status at print time** (the record state; "not verified live" until ZATCA has cleared or reported it), seller and buyer blocks taken from the **snapshots frozen at approval** (later changes to the Customer or Company Profile never alter a printed invoice), the lines, taxable / VAT / total, notes, and the **stored ZATCA QR drawn as a scannable code** once the invoice is stamped (the code is the record's own QR string; nothing is recalculated). The company logo appears when one is configured. Credit and debit notes print with the same layout (FIN-AR-009). The page writes nothing, carries no XML, hash or credential, and follows the invoice's project scope. PDF/A-3 with embedded XML is not produced.
#### Customer Credit / Debit Notes (FIN-AR-006 … 009) — correcting a posted invoice

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/notes` (FIN-AR-006 register) · `…/notes/create?invoice={id}&type=credit|debit` (FIN-AR-007 draft form) · `…/notes/{id}` (FIN-AR-008 note workspace) · `…/notes/{id}/print` (FIN-AR-009 print view)

A posted customer invoice is never edited to represent a correction, and once it is stamped or submitted to ZATCA it cannot be reopened at all. The lawful correction is a **credit note** (the customer owes less: returned goods, cancelled or reduced supply, price reduction, overcharge) or a **debit note** (the customer owes more: additional charge, quantity or price increase). Both are AR business documents of their own, always issued **against one posted invoice** (status unpaid, partially paid or paid) and always for that invoice's customer and project; the server derives both and refuses a request that claims otherwise.

**When to use which.** Credit note: the supply was cancelled or suspended wholly or partially, an essential change in the supply reduced the VAT due, the agreed value was reduced, goods or services were returned. Debit note: the agreed value was increased or a charge was added, an essential change increased the VAT due. Either note may also be used for a change in the seller's or buyer's information. These are the five reasons the VAT Implementing Regulations allow (Article 40(1), Article 54(3)); the form asks for the reason category and a free-text reason that is written into the e-note.

**Create (FIN-AR-007).** From the invoice workspace → Adjustments / Notes → **Create Credit Note** or **Create Debit Note** (Accounts Receivable — create). The form lists the original invoice lines; enter the quantity and unit price to credit (or the additional quantity / price for a debit note; a debit note may also add a charge that is not on the original invoice). Zero rows are ignored. The VAT rate is the original invoice's; taxable, VAT and total are calculated by the server from quantity × unit price — figures typed into totals are ignored. **Partial correction is normal** (2 of 10 units); the cumulative credit per original line, counting every posted credit note, can never exceed the original line amount (checked when saving and again under lock when posting). Save creates a **draft** with its own number (CN-YYYY-NNNN / DN-YYYY-NNNN): no journal, no VAT, no ZATCA record.

**Post (FIN-AR-008 → Post Note, Accounts Receivable — approve).** One transaction, the original invoice locked first: the journal is posted (credit note: debit revenue per line and Output VAT, credit Accounts Receivable; debit note: debit Accounts Receivable, credit revenue and Output VAT — accounts taken from the original invoice lines, never hard-coded), a signed VAT correction row is recorded (negative for a credit note; a finalized or submitted VAT period refuses the note date), the note is applied to the original invoice balance, the seller / buyer snapshots are frozen, the issue time is fixed and the ZATCA record is opened. Posting twice is harmless: one journal, one VAT row, one application. The original invoice's journal and VAT row are never changed.

**Balance, receipts and ageing.** Outstanding = invoice total + posted debit notes − credit applied − receipts, kept on the invoice and used by every AR card, the ageing buckets, the customer summary and the Project Cost Report (invoiced figure net of notes; the ledger revenue carries them by itself). A credit note on an invoice that is already paid cannot make the balance negative: the part that is still open is applied and the rest is kept on the note as **customer credit awaiting Finance** (shown on the note, the invoice and the register). Refunds and allocation of that credit to another invoice are **not automated** in Phase 1; Finance settles them outside Seera and records the outcome.

**ZATCA.** The note inherits the original document's class: a note against a standard tax invoice is a standard note (381 / 383, clearance); a note against a simplified invoice is a simplified note (reporting). The e-note carries the original invoice number (BillingReference), the reason (InstructionNote) and the original supply date, takes the next counter value on the same EGS chain, and follows the same states and actions as an invoice (Generate & validate, Submit, Retry, Regenerate, XML downloads) from the note workspace or FIN-ZAT-002. Only a ZATCA response makes a note Cleared or Reported. On the Developer Portal sandbox (22 October 2026) standard credit and debit notes were Cleared and simplified credit and debit notes Reported with no warnings; production submission stays NOT OPERATIONAL until production ZATCA is enabled.

**Immutability.** A posted note cannot be edited or reversed in Phase 1; once stamped or submitted it is locked like an invoice. A wrong note is corrected by another note in the opposite direction, subject to the same cumulative limit. ZATCA artifacts are never deleted.

**Print (FIN-AR-009).** A bilingual Arabic / English print view (seller, buyer, original invoice, reason, lines, totals, ZATCA QR and UUID when stamped) for the browser's print dialog. It is a human-readable copy; the e-note is the XML. PDF/A-3 is not produced.

**Scope and permissions.** Notes follow the invoice's project: project-scoped users see and correct only invoices of their projects. Register and note: Accounts Receivable — view; draft: create / edit; Post Note: approve; ZATCA actions: ZATCA Invoicing post / retry / export. The customer workspace lists a customer's notes (Credit / Debit Notes panel) and their journals; it never posts.
#### Sales VAT rate and Super Admin override (client requirement R22-02, sales side)

A customer invoice carries **one VAT rate** that every line inherits (there is no line-level VAT input). The standard rate is **15 %** and the form is pre-filled with it; for every user except a Super Admin the rate is read-only and the server refuses any other value, whatever the browser sends (a different line rate in the request is refused too). A **Super Admin** may enter a different rate only together with a written **override reason** (up to 500 characters); the reason is not stored on the invoice but written to the Activity Log ("Overrode sales VAT": invoice number, reason, standard and requested rate) inside the same save, so a failed save leaves no log. Editing a draft runs the same check again: an ordinary user cannot keep a Super Admin's 5 %, and the Super Admin must give the reason again. Approved and posted invoices stay immutable (edit is refused), and credit / debit notes inherit the posted invoice's rate without any new override.

**Limitation to decide with Finance.** The sales side has no customer or line tax classification (zero-rated, exempt, out-of-scope supplies): a 0 % invoice is therefore always a Super Admin override, and its e-invoice is still built with VAT category S, which the local ZATCA check refuses at 0 % (BR-S-05). Supporting categories Z / E / O with the official exemption reason codes is a separate change once Finance confirms which supplies the company makes. The VAT rounding question (Option A / B) is unaffected by this policy.
#### Customer Credit Resolution (FIN-AR-010, note workspace) — applying or refunding unapplied credit

Web address: `https://seera.tech-brit.co.uk/admin/accounting/accounts-receivable/credits` (FIN-AR-010 Customer Credits register); actions on the note workspace (FIN-AR-008 → Credit Resolution).

**Where customer credit comes from.** Only one place: a posted credit note whose value exceeded what was still open on its original invoice (the invoice had already been received). That excess is the note's unapplied credit, fixed when the note was posted and never edited. **Available credit** = unapplied credit − active applications − active refunds, calculated from the stored rows every time; drafts, debit notes and fully used credits are never available. The credit note stays the traceable source of every application and refund.

**Apply Credit to Invoice** (Accounts Receivable — process). Choose another **open** invoice of the **same customer** (posted, outstanding balance above zero; the original invoice of the note and invoices of other customers are refused, and a project-scoped user sees only invoices of their projects) and an amount up to both the available credit and that invoice's outstanding balance. This is an **AR sub-ledger allocation only**: the credit note already credited Accounts Receivable and the target invoice already debited it, so no journal, no VAT row and no ZATCA document are created and company AR does not move. The target invoice's outstanding falls by the amount and its status becomes partly or fully settled; the invoice shows it under **Customer credit applied**, apart from cash received. One credit may be applied to several invoices until exhausted; a double submission of the same application is answered with the existing one.

**Refund Customer** (Accounts Receivable — approve). Choose an active cash or bank account the customer accepts (the same channel rule as receipts), the amount (up to the available credit), the payment date and a reference. Seera posts **debit Accounts Receivable, credit the bank / cash account** (source "Customer Credit Refund", reference = the credit note number) — no revenue, no VAT, no ZATCA document: the credit note already corrected them. Partial and repeated refunds are allowed; each is its own row and journal with its own idempotency key, and the total of refunds and applications can never exceed the credit.

**Reversals** (Accounts Receivable — approve, reason required). Reversing an application restores the credit and the target invoice balance; the row stays, marked reversed. Reversing a refund posts the exact opposite journal (debit bank / cash, credit Accounts Receivable) and makes the credit available again; the original refund journal is never edited or deleted. Reversing twice changes nothing.

**Customer position and reconciliation.** The customer workspace shows **Open invoices**, **Available customer credit** and the **Net customer position** (open invoices less available credit; a negative figure means Seera owes the customer, shown as "Customer credit …"). After every operation the ledger reconciles as: GL Accounts Receivable = open invoice balances − available customer credit. Applications keep that identity (both sides fall together); refunds raise GL AR by the refunded amount while the available credit falls by the same amount; AR ageing follows the stored invoice balances.

**Register (FIN-AR-010).** Every credit note with unapplied credit: customer, note, original invoice, date, credit amount, applied, refunded, available and a usage status (Available / Partially used / Fully used — a register label, not an accounting state).

**26 October corrections.** Applications and refunds require the source credit note's journal to be posted. A refund must also produce a posted payment journal: when the applicable Automatic Posting Rule requires review, Seera refuses the refund and rolls back both the refund and its draft journal, leaving credit unchanged. Finance must authorise the applicable posting configuration before retrying; the application does not override review rules. Existing refunds with draft or missing journals require separate Finance investigation, not an automatic data repair. Credit-register usage filters run before pagination, and summary cards include all matching records within the user's permitted scope, not just the displayed page.

**Not available.** Transferring credit to another customer; a general AR allocation engine (receipts still settle one invoice each); a printed customer statement (the customer workspace panels are the statement for now: invoices, receipts, credit / debit notes, applied credits and refunds are listed there and in the journals).
## 10. Inventory & Purchasing

| | |
|---|---|
| **Chapter number** | 10 |
| **Chapter name** | Inventory & Purchasing |
| **Purpose** | Items, stock, purchase requests, purchase orders (the procure-to-pay document workspace), goods receipts, issues, transfers, adjustments and inventory reports. |
| **Primary roles** | Inventory Manager, Warehouse Incharge, Purchase Manager, Site In-Charge, Purchase Assistant, Finance Manager |
| **Screens in this chapter** | INV-DASH-001, INV-ITEM-001, INV-ITEM-002, INV-ITEM-003, INV-ITEM-004, INV-CAT-001, INV-CAT-002, INV-CAT-003, INV-UNIT-001, INV-UNIT-002, INV-UNIT-003, INV-STK-001, INV-PR-001, INV-PR-002, INV-PR-003, INV-PR-004, INV-PO-001, INV-PO-002, INV-PO-003, INV-PO-004, INV-GRN-001, INV-GRN-002, INV-GRN-003, INV-GRN-004, INV-ISS-001, INV-ISS-002, INV-ISS-003, INV-ISS-004, INV-TRF-001, INV-TRF-002, INV-TRF-003, INV-TRF-004, INV-ADJ-001, INV-ADJ-002, INV-ADJ-003, INV-ADJ-004, INV-LED-001 |

### How stock works in Seera

- Stock always sits in a **warehouse**. On-hand quantity changes only through documents: goods receipt (in), stock issue (out), transfer (out of one warehouse, into another), adjustment (count correction). Nobody edits the on-hand number directly.
- Stock is valued at **weighted average cost per warehouse**.
- Posting a document moves stock and creates the accounting entry in one step. If accounting is refused, stock does not move either.
- Purchasing runs Purchase Request → Purchase Order → Goods Receipt → Supplier Bill (chapter 9).

### [INV-DASH-001] Inventory Dashboard

Web address: `https://seera.tech-brit.co.uk/admin/inventory/dashboard`

Cards Total Items, Stock Value, Low Stock, Pending PRs, Open POs, Pending GRNs, Open Transfers, Unposted Stock Documents; tables Low Stock Alerts, Warehouse Stock Summary, Recent Stock Movement; buttons + Purchase Request, + Goods Receipt, Full Report, Stock On Hand, Open Stock Ledger. Permission: Inventory Dashboard — view.

### [INV-ITEM-001 … 004] Materials / Items

Web address: `https://seera.tech-brit.co.uk/admin/inventory/items` (INV-ITEM-001) · `https://seera.tech-brit.co.uk/admin/inventory/items/create` (INV-ITEM-002) · `https://seera.tech-brit.co.uk/admin/inventory/items/{id}` (INV-ITEM-003) · `https://seera.tech-brit.co.uk/admin/inventory/items/{id}/edit` (INV-ITEM-004)

Purpose:
The material master.

Navigation:
Inventory → Materials / Items → + Add Item.

Permission required:
Items — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Item Code, Item Name | | ITM-0031, Reinforcement Steel 16mm | Yes | |
| Category, Unit | Lists | Steel, TON | Unit yes | |
| Valuation Method | average / fifo | average | Yes | Only weighted average is applied today |
| Status, Description | | active | Status yes | |
| Reorder Level, Minimum Stock, Maximum Stock | Quantities | 5 / 2 / 50 | Yes | Reorder level drives the low-stock report; minimum and maximum are stored only |
| Preferred Supplier | | Gulf Steel Trading | No | Display only |
| Linked Inventory Account, Linked Expense Account | Accounts used when posting receipts and issues | 1400 Inventory Asset / 5200 Material Expense | No | Standard accounts are used when blank |
| VAT Applicable | Flag | Yes | No | Stored only; VAT comes from the document rate |

View (INV-ITEM-003) is read-only, **item-centric context**. Manage (INV-ITEM-004) edits existing master fields, with **Save** (stay), **Save & Close**, **Save & New** (create permission) and **Cancel**. The header retains code/name/unit/category/status, valuation setting and VAT flag. Back returns to the safe origin/list; panel Back restores the previous section. Switching away from unsaved master changes uses the shared guard.

With Warehouse Stock view, the header shows on-hand quantity, positive stocked-warehouse count and stored stock value from permitted warehouse rows only. Company-wide `Item.average_cost` is not used or exposed as a scoped cost. Reorder > 0 and scoped quantity <= reorder produces the header low-stock state; warehouse rows use the same rule per balance. Minimum/maximum are stored settings, not automatic controls.

| Section | Source and behavior | Additional permission |
|---|---|---|
| Overview | Master details and current preferred supplier; Manage edits the profile only | Suppliers view for supplier context |
| Stock by Warehouse | Authorized balances, unit, permitted Project/Site, on hand, reorder/minimum, average cost and value | Warehouse Stock view |
| Stock Ledger / Movements | This item's authorized movements, stored balance, quantity in/out; filtered global ledger link | Stock Ledger view; Warehouse Stock view for cost/value |
| Purchase Requests / Purchase Orders | Actual item lines and visible parents; requested/ordered quantity, status, supplier and received quantity as applicable | Purchase Requests / Purchase Orders view respectively; Suppliers view for supplier label |
| Goods Receipts | Actual item lines: received/accepted/rejected, stock state, permitted PO/supplier and cost context | Goods Receipts view; Warehouse Stock view for cost; Accounts Payable view for existing F04 invoiced/uninvoiced quantities |
| Material Issues / Consumption | Posted Stock Issue lines only; receipt is not consumption | Stock Issues view; Warehouse Stock view for cost |
| Transfers / Adjustments | Existing item lines or single-item adjustments; read-only state/history and View links | Stock Transfers / Stock Adjustments view respectively |
| Accounting Mapping | Existing inventory/consumption accounts, valuation and VAT setting | Chart of Accounts view; Items create/edit also required to change mappings in the profile |
| Activity | Exact Item entity-tagged events visible to your role | Activity Logs view |

Every panel additionally requires Items view; hiding a tab does not replace server-side permission checks. All history is lazy and paginated at ten rows. **View all matching rows** opens a standalone paginated panel. Existing document View links open their current workflows; saving an Item never Approves, Posts, Pays, Dispatches or Receives stock. No FIFO engine or new valuation formula is introduced.

Delete deactivates any Item with stock or document history, including history outside the current user's visible scope; hidden data is not exposed. A genuinely unused Item retains the existing delete behavior. The master register remains for searching; Warehouse Stock permission gates its quantity/value cards, stock cells and low-stock filter. Global reports and document registers remain separate. Activity excludes ambiguous old name-only logs. English and Arabic workspace labels are included; this is not a claim that every legacy inventory form is fully translated.

### [INV-CAT-001 … 003] Item Categories and [INV-UNIT-001 … 003] Units

Web address: `https://seera.tech-brit.co.uk/admin/inventory/categories` (INV-CAT-001) · `https://seera.tech-brit.co.uk/admin/inventory/categories/create` (INV-CAT-002) · `https://seera.tech-brit.co.uk/admin/inventory/categories/{id}/edit` (INV-CAT-003) · `https://seera.tech-brit.co.uk/admin/inventory/units` (INV-UNIT-001) · `https://seera.tech-brit.co.uk/admin/inventory/units/create` (INV-UNIT-002) · `https://seera.tech-brit.co.uk/admin/inventory/units/{id}/edit` (INV-UNIT-003)

Categories: Category Code *, Category Name *, Parent Category, Linked Inventory Account, Linked Expense Account, Status *. Units: Unit Code *, Unit Name *, Allows Decimal, Status *. Buttons: Save / Update, Cancel.

### [INV-STK-001] Stock On Hand and [INV-LED-001] Stock Ledger

Web address: `https://seera.tech-brit.co.uk/admin/inventory/stock` (INV-STK-001) · `https://seera.tech-brit.co.uk/admin/inventory/stock-ledger` (INV-LED-001)

Stock On Hand: cards (Total Stock Value, Total Quantity, Stocked Items, Low Stock Rows), Warehouse Stock Summary, and the rows (Item, Project / Site, On Hand, Reserved, Available, Reorder, Avg Cost, Status) with a low-stock filter. Stock Ledger: every movement (Date, Reference, Movement, Item, Warehouse, In Qty, Out Qty, Balance, Unit Cost, Value, Project / Site) with filters. Permissions: Warehouse Stock — view; Stock Ledger — view.

Item and Warehouse workspaces provide parent-filtered read-only stock/ledger context. The **Open filtered Stock Ledger** link uses the existing Item or Warehouse filter. Stored movement balances are displayed as recorded, not replayed or recalculated by the workspace. Existing Project/Site ledger scope can omit transfer movements without Project/Site attribution; the workspace does not bypass it. These global screens are retained for full searching/reporting.

### [INV-PR-001 … 004] Purchase Requests

Web address: `https://seera.tech-brit.co.uk/admin/inventory/purchase-requests` (INV-PR-001) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-requests/create` (INV-PR-002) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-requests/{id}` (INV-PR-003) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-requests/{id}/edit` (INV-PR-004)

Purpose:
Ask for materials to be bought.

Navigation:
Inventory → Purchase Requests → + Add Purchase Request.

Permission required:
Purchase Requests — create / view / edit; approve / reject for the decision.

Fields: Request Date *, Required Date, Priority *, Project, Site, Deliver To Warehouse, Status *, Reason, and lines Item *, Description, Quantity *, Unit, Est. Unit Cost, Budget Line (free text). Example: PR-2026-0010 for Riyadh Commercial Tower, priority high, 10,000 kg of Reinforcement Steel 16mm, estimated 3.00 per kg. Buttons: Save / Update, Cancel; on details **Submit for approval / Resubmit**, **Approve step** and **Reject request** only for the current eligible actor, Edit while editable, **Create Purchase Order** after full approval (Purchase Orders — create). Legacy documents retain labelled legacy actions. See APR-002 and WF-017.

Purchase Request Details (INV-PR-003) is a **light connected view**. A header stays at the top: PR number, status and ordering state (No purchase order yet / Partly ordered / Fully ordered), requested by and date, Project / Site and Warehouse (links need Projects — view and Warehouses — view), required date and priority, estimated total, the approval (who and when, or the rejection reason) and how much of the requested quantity has been ordered. A section bar links to Request Information · Requested Items · Purchase Orders · Activity.

| Section | What it shows |
|---|---|
| Requested Items | Each line with Quantity, **Ordered so far** (the lines of the purchase orders raised from this request, cancelled orders excluded) and **Still to order** |
| Purchase Orders From This Request | PO number, supplier, total, Received (for example 6,000 of 10,000), status and View PO (Purchase Orders — view) |
| Activity | The latest entries that name this request (Activity Logs — view), with View all |

Statuses: draft → explicit submission → pending → all required approvals → approved → converted (when a PO is created from it). Rejected runtime PRs can be corrected and explicitly resubmitted. The section bar also includes **Approvals** for status, steps, decisions and history.

### [INV-PO-001 … 004] Purchase Orders

Web address: `https://seera.tech-brit.co.uk/admin/inventory/purchase-orders` (INV-PO-001) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-orders/create` (INV-PO-002) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-orders/{id}` (INV-PO-003) · `https://seera.tech-brit.co.uk/admin/inventory/purchase-orders/{id}/edit` (INV-PO-004)

Purpose:
Order materials from a supplier.

Navigation:
Inventory → Purchase Orders → + Add Purchase Order (or Purchase Request → Create Purchase Order).

Permission required:
Purchase Orders — create / view / edit; approve for Approve Order.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Supplier | | Gulf Steel Trading ("+ New" available) | Yes | |
| PO Date, Expected Delivery | | 20-Sep-2026 / 30-Sep-2026 | PO date yes | |
| Source Purchase Request | The PR it fulfils | PR-2026-0010 | No | |
| Deliver To Warehouse | | Riyadh Site Warehouse | Yes | |
| Default VAT Rate (%) | | 15 | Yes | Lines may override |
| Project, Site, Notes | | Riyadh Commercial Tower | No | |
| Lines | Item *, Description, Qty *, Unit Price, Disc %, VAT %, Line Total | 10,000 kg × Reinforcement Steel 16mm at 3.00 | Yes | + Add Line |
| Attach quotation files | Supplier quotations | quote.pdf | No | Upload / Remove on the details page while the order is open |

Buttons: Save / Update, Cancel; on details **Approve Order** (draft; Purchase Orders — approve), Upload, Remove (quotation), Edit (draft), **Create Goods Receipt**, Back to Purchase Orders.

#### Purchase Order Details (INV-PO-003) — the procure-to-pay document workspace

Web address: `https://seera.tech-brit.co.uk/admin/inventory/purchase-orders/{id}`

The order page is the **connected document workspace** of the whole procure-to-pay chain: everything that happened to the order is read here, while receiving, billing and payment stay explicit actions on their own pages. The page is read-only.

Header (always visible): PO number, status and receiving state, approval (who and when), Supplier with **View** (Suppliers — view) and **Manage** (Suppliers — edit) links, PO date, expected delivery, Project / Site (link needs Projects — view), Deliver to warehouse (link needs Warehouses — view), order total and VAT, **Received x of y · still to receive**, **Invoiced · received but not invoiced**, billing state (Nothing to invoice yet / Received but not invoiced / Partly invoiced / Fully invoiced) with the number of bills and the outstanding payment (Accounts Payable — view), and the number of goods receipts (with how many are still draft).

Section bar: Overview · Order Lines · Source Purchase Request · Supplier & Commercial · Quotations · Goods Receipts · Billing & GRN Matching · Accounting · Activity. A section is present only when your role may read it; the page never shows more than your permissions allow.

| Section | What it shows | Needs |
|---|---|---|
| Overview | Cards (taxable, VAT, total, receiving state) and Order Information | Purchase Orders — view |
| Order Lines | Per line: Ordered, **Received** (posted receipts), **Still to receive**, **Invoiced** (approved bills matched to the receipts), **Received but not invoiced**, unit price, discount, taxable, VAT, total | Purchase Orders — view |
| Source Purchase Request | PR number (link), requested by, required date, priority, request status, requested lines and reason; or "raised directly, without a purchase request" | Purchase Requests — view |
| Supplier & Commercial | Supplier code and name, contact, VAT / CR numbers, payment terms and accepted payment types, rating, supplier status, View Supplier / Manage Supplier; the payable account only with Accounts Payable — view | Suppliers — view |
| Quotations | Supplier quotation files: download, Upload (Purchase Orders — create, while the order is open), Remove (draft only, Purchase Orders — delete) | Purchase Orders — view |
| Goods Receipts | Every receipt against this order: GRN, date, warehouse, received by, accepted quantity, value, stock and status, invoicing state (Not posted yet / Received but not invoiced / n received but not invoiced / Invoiced), View GRN, the receipt's journal (Journal Entries — view), Create Supplier Bill (Accounts Payable — create, posted receipts with uninvoiced quantity) | Goods Receipts — view |
| Billing & GRN Matching | The per-line table Ordered / Received / Still to receive / Invoiced / Received but not invoiced, then the supplier bills matched to this order's receipts: bill, dates, matched GRNs, total, paid, outstanding payment, status, View bill, Edit draft (Accounts Payable — edit), Record Payment (Accounts Payable — process) | Accounts Payable — view |
| Accounting | The journals posted by this order's receipts, the bills matched to them and their payments, with a plain explanation of GRNI; view only | Journal Entries — view |
| Activity | Entries that name the order, its receipts or its bills | Activity Logs — view |

Goods Receipts, Billing, Accounting and Activity show the latest 5 rows with paging and a **View all** link to the full register.

**Create Goods Receipt** appears in the page header and above the Goods Receipts section only when the order is approved or partially received, something is still to receive, and your role holds Goods Receipts — create (or receive). The receipt form opens with the outstanding quantities filled in; **Save & close** brings you back to this order's Goods Receipts section, **Save** stays on the receipt so you can Post Stock, and the receipt page keeps a Back link to the order.

**Create Supplier Bill** from the Goods Receipts section and **Record Payment** / **Edit draft** from the Billing section return to this order's Billing section when you finish or cancel.

How a bill is linked to an order: through its goods receipt matches (F04). A bill entered without a receipt match — a direct or service bill — does not appear on the order; find it under Accounts Payable.

Example: PO-2026-0012 orders 10,000 kg. After GRN-2026-0008 (6,000 kg) is posted the header reads *Partially received · 6000 of 10000 kg · still to receive 4000 kg*. After GST-INV-1045 is approved for those 6,000 kg the billing state reads *Fully invoiced* for the received part, and once GRN-2026-0009 (4,000 kg) is posted it reads *Partly invoiced · received but not invoiced 4000 kg* until the second bill is approved.

Statuses: draft → approved → partially_received → received. Received quantity per line is updated by posted goods receipts; invoiced quantity by approved supplier bills.

### [INV-GRN-001 … 004] Goods Receipt Notes

Web address: `https://seera.tech-brit.co.uk/admin/inventory/goods-receipts` (INV-GRN-001) · `https://seera.tech-brit.co.uk/admin/inventory/goods-receipts/create` (INV-GRN-002) · `https://seera.tech-brit.co.uk/admin/inventory/goods-receipts/{id}` (INV-GRN-003) · `https://seera.tech-brit.co.uk/admin/inventory/goods-receipts/{id}/edit` (INV-GRN-004)

Purpose:
Confirm that goods arrived and put them into stock.

Who uses it:
Warehouse Incharge.

Navigation:
Inventory → Goods Receipt Notes → + Add Goods Receipt, or Purchase Order → Create Goods Receipt (lines pre-filled with the outstanding quantities and the order prices after discount; Save & close returns to the order's Goods Receipts section).

Permission required:
Goods Receipts — create / view / edit; post for Post Stock.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Supplier, Receiving Warehouse | | Gulf Steel Trading / Riyadh Site Warehouse | Yes | |
| Purchase Order | The order being delivered | PO-2026-0012 | No | When set, every line must be on the order, the supplier must match, the order must be open, and the received quantity cannot exceed what is outstanding |
| Received Date | | 26-Sep-2026 | Yes | |
| Delivery Note Number, Supplier Invoice Number | Supplier papers | DN-7741 / GST-INV-1045 | No | Information only; the bill is entered in Accounts Payable |
| VAT Rate (%) | Expected VAT | 15 | Yes | Shown for information; VAT is recorded on the supplier bill, not on the receipt |
| Lines | Item *, Ordered, Received *, Accepted, Unit Cost | 10,000 / 6,000 / 6,000 / 3.00 | Yes | Accepted is what enters stock; the rest is recorded as rejected |

Buttons: Cancel, **Save** (stays on the receipt, where Post Stock is), **Save & close** (returns to where you came from, otherwise the list); on details **Post Stock** (Goods Receipts — post), Edit (draft; Goods Receipts — edit), **Create Supplier Bill** (posted, uninvoiced quantity; Accounts Payable — create), **Back** / **Back to Purchase Order**.

Goods Receipt Details (INV-GRN-003) is a **light document workspace**. A header stays at the top: GRN number, status, received date and by whom, the source purchase order (link needs Purchase Orders — view), supplier (View needs Suppliers — view), warehouse (link needs Warehouses — view), Project / Site, value, Stock (Posted to stock / Not posted yet), Accounting (Posted with the journal link for Journal Entries — view / Not posted yet) and the invoicing state (Not posted yet / Received but not invoiced / Partly invoiced / Invoiced, with the invoiced and received-but-not-invoiced quantities). A section bar links to Receipt Information · Received Lines · Bill Matches · Accounting Entry · Activity.

Item / Warehouse → Goods Receipts lists authorized matching receipt lines and links here, with the existing F04 invoiced/uninvoiced quantities only for Accounts Payable viewers. Cost columns additionally need Warehouse Stock view in those panels. No receipt posting or invoice matching occurs on a master save.

| Section | What it shows |
|---|---|
| Received Lines | Ordered, Received, Accepted, Rejected, **Invoiced**, **Received but not invoiced**, unit cost, total cost |
| Bill Matches | Each supplier bill line matched to this receipt: bill, date, bill status, item, matched quantity, accrued amount, match state (Provisional while the bill is draft, Invoiced once approved), View bill (Accounts Payable — view) |
| Accounting Entry | The posted journal lines with a link (Journal Entries — view) |
| Activity | The latest entries that name this receipt (Activity Logs — view), with View all |

What happens after Post Stock:
Stock and the stock ledger increase by the accepted quantity at the unit cost; the purchase order's received quantity and status update; the accounting entry **Dr Inventory Asset / Cr Goods Received Not Invoiced** is posted. No supplier payable and no VAT are recorded at this stage. The receipt becomes read-only.

Common mistakes:
- Receiving more than the order's outstanding quantity (refused, with the remaining figure).
- Posting a receipt into the wrong warehouse; it cannot be edited afterwards. Use a transfer to move the stock.
- Expecting the supplier's balance to change at receipt time: it changes when the bill is approved.

### [INV-ISS-001 … 004] Stock Issues

Web address: `https://seera.tech-brit.co.uk/admin/inventory/stock-issues` (INV-ISS-001) · `https://seera.tech-brit.co.uk/admin/inventory/stock-issues/create` (INV-ISS-002) · `https://seera.tech-brit.co.uk/admin/inventory/stock-issues/{id}` (INV-ISS-003) · `https://seera.tech-brit.co.uk/admin/inventory/stock-issues/{id}/edit` (INV-ISS-004)

Purpose:
Take materials out of a warehouse for a project or site.

Fields: Issue From Warehouse *, Issue Date *, Issue To Project, Issue To Site, Purpose, lines Item *, Quantity *. Buttons: Save / Update, Cancel; on details **Post Issue**, Edit (draft).

Item / Warehouse → Material Issues lists **posted** matching issue lines, by item/unit, and links to the existing View. Use the global Issues register for drafts. GRNs are not consumption; no posting controls are embedded in the parent workspace.

What happens after Post Issue:
Stock decreases at the current average cost; the entry Dr Material Expense (or the item's expense account) / Cr Inventory Asset is posted with the project and site; the project cost report and the material consumption report include it. If any line has insufficient stock the whole issue is refused.

### [INV-TRF-001 … 004] Stock Transfers

Web address: `https://seera.tech-brit.co.uk/admin/inventory/stock-transfers` (INV-TRF-001) · `https://seera.tech-brit.co.uk/admin/inventory/stock-transfers/create` (INV-TRF-002) · `https://seera.tech-brit.co.uk/admin/inventory/stock-transfers/{id}` (INV-TRF-003) · `https://seera.tech-brit.co.uk/admin/inventory/stock-transfers/{id}/edit` (INV-TRF-004)

Fields: Transfer Date *, From Warehouse *, To Warehouse *, Notes, lines Item *, Quantity *. Buttons: Save / Update, Cancel; **Dispatch Transfer** (stock leaves the source), **Receive Transfer** (stock enters the destination at the dispatched cost), Edit (draft), Open Stock Ledger.

Statuses: draft → dispatched → received. No accounting entry is created (stock moves inside the company).

Important:
Receive needs the Stock Transfers — receive right. The standard roles delivered with the system do not hold it yet, so a Super Admin receives transfers until the roles are updated.

Item / Warehouse → Transfers shows matching authorized lines, From/To and dispatch/receive dates. Project/Site scope remains source-based; Warehouse scope covers either endpoint. This can hide an inbound transfer from a destination Project/Site user. Restricted counterpart names are not disclosed. No additional Receive authority is granted by the workspace.

### [INV-ADJ-001 … 004] Stock Adjustments

Web address: `https://seera.tech-brit.co.uk/admin/inventory/stock-adjustments` (INV-ADJ-001) · `https://seera.tech-brit.co.uk/admin/inventory/stock-adjustments/create` (INV-ADJ-002) · `https://seera.tech-brit.co.uk/admin/inventory/stock-adjustments/{id}` (INV-ADJ-003) · `https://seera.tech-brit.co.uk/admin/inventory/stock-adjustments/{id}/edit` (INV-ADJ-004)

Fields: Warehouse *, Item *, Adjustment Date *, Counted Quantity *, Reason. Buttons: Save / Update, Cancel; **Approve** then **Post Adjustment**, Edit (draft).

Item / Warehouse → Adjustments shows matching quantity changes, reasons, dates and state; cost/value needs Warehouse Stock view. View opens this existing workflow. The parent profile cannot alter balances or approve/post an adjustment.

What happens after Post Adjustment:
The on-hand quantity becomes the counted quantity (re-read at posting time); a loss posts Dr Inventory Adjustment Expense / Cr Inventory Asset, a gain the opposite.

### [INV-REP-001 … 005] Inventory Reports

Web address: `https://seera.tech-brit.co.uk/admin/inventory/reports` (INV-REP-001) · `https://seera.tech-brit.co.uk/admin/inventory/reports/stock-valuation` (INV-REP-002) · `https://seera.tech-brit.co.uk/admin/inventory/reports/low-stock` (INV-REP-003) · `https://seera.tech-brit.co.uk/admin/inventory/reports/project-consumption` (INV-REP-004) · `https://seera.tech-brit.co.uk/admin/inventory/reports/movement` (INV-REP-005)

Stock Valuation, Low Stock, Project Material Consumption and Stock Movement, each with filters and an **Export PDF** button that uses the browser's print function. There is no CSV export for inventory reports yet. Permission: Inventory Reports — view.

---

## 11. Projects

| | |
|---|---|
| **Chapter number** | 11 |
| **Chapter name** | Projects |
| **Purpose** | Project Connected Workspace Phase A: existing operations, independent child flows and shared cost-report figures; Phase B adds Site Expenses, ledger cost integration and the Detailed Budget / BOQ engine (versions, lines, Budget vs Actual). |
| **Primary roles** | Project Manager, Super Admin |
| **Screens in this chapter** | MST-PRJ-001, MST-PRJ-002, MST-PRJ-003, MST-PRJ-004, MST-PRJ-005, MST-PRJ-006, MST-PRJ-007, MST-SITE-001, MST-SITE-002, MST-SITE-003, MST-SITE-004 |

Project Connected Workspace **Phase A is available**. Phase B adds Site Expenses, scoped counts/totals, existing-ledger cost integration (including payroll through Payroll → GL) and, since 11 October 2026, the **Detailed Budget / BOQ engine** (MST-PRJ-006: budget versions, BOQ lines, Budget vs Actual). Equipment cost and progress tracking remain later work. Operations → Site Expenses opens the real expense register.

### [MST-PRJ-001 … 004] Projects

Web address: `https://seera.tech-brit.co.uk/admin/master/projects` (MST-PRJ-001) · `https://seera.tech-brit.co.uk/admin/master/projects/create` (MST-PRJ-002) · `https://seera.tech-brit.co.uk/admin/master/projects/{id}` (MST-PRJ-003) · `https://seera.tech-brit.co.uk/admin/master/projects/{id}/edit` (MST-PRJ-004)

Navigation: Master Setup → Projects → **View** (read-only) → **Edit / Manage** (profile editing). View and every related GET perform no business write. Each related record remains independent; no Save All. Global registers and approvals are retained.

The identity header stays outside the section switcher: Project code/name, customer, manager, classification, branch, status, dates, master budget and the detailed current budget (reference and total, or "none yet"). Visible-site, assigned-staff and warehouse counts use your access scope. Open POs, Material Used, Amount Still to Receive and posted cost/revenue appear only with their corresponding permissions.

#### Project profile fields and saves

| Field | Example | Validation / meaning |
|---|---|---|
| Name, Code | Riyadh Commercial Tower / PRJ-RCT-01 | Required; code unique |
| Customer | Al Noor Development Co. | Existing customer; inline creation if authorized |
| Classification, Branch, Project Manager | Commercial / Riyadh Head Office / project manager user | Existing master links; authorized inline creation retained |
| Status | active | active, planning, on hold, completed, inactive |
| Start / End | 01-Feb-2026 / 31-Dec-2027 | End cannot precede start; optional in current server validation |
| Master budget | SAR 12,500,000 | Non-negative single master amount on the profile. The detailed BOQ budget lives on Budget / BOQ (MST-PRJ-006) with its own total and never overwrites this field |
| Location, Description | Riyadh / tower construction | Optional |

Save stays on Edit / Manage. Save & Close returns to the safe origin, otherwise the Projects list. Save & New opens a fresh Project form where creation is permitted. Cancel leaves without saving. Related business actions are never triggered by profile Save.

#### Project sections, sources and permissions

Every panel additionally requires Projects — view. Hidden panels reject direct URL access too. Each list loads on demand, ten records at a time, with Previous/Next and **View all (paged)**. No full transaction history is loaded on the initial View. Without JavaScript the section links open standalone paged read-only screens.

| Section | What it shows / where to go next | Additional permission |
|---|---|---|
| Overview | Location, description and shared identity/summary header | Projects — view; edit for profile form |
| Budget / BOQ | Opens the Budget / BOQ page (MST-PRJ-006): budget versions, lines, Budget vs Actual, revisions | Projects — view; Financial Reports — view for actual / committed |
| Customer | Actual linked customer, VAT/CR/contact, authorized View / Edit Manage. Project approved invoice and outstanding totals only with AR view | Customers — view; edit for Manage |
| Sites / Locations | Only this Project's visible sites, supervisor/address/status, geofence radius and stored attendance flags. Add Location / Edit Site use this fixed Project | Sites — view; create/edit separately |
| Project Team / Staff | Current employees, department/designation/site/manager/status/mobile access, authorized Employee links | HR — view; edit for Manage |
| Warehouses | Visible project warehouses, site/incharge/valuation/status; stocked item counts and positive stock value only with stock permission | Warehouses — view; Warehouse Stock — view for figures |
| Stock On Hand | Positive stock balances per warehouse/item/unit, on-hand quantity, existing average cost and stored total value | Warehouse Stock — view |
| Suppliers | Pivot-linked suppliers plus suppliers of visible project POs/bills when those document permissions exist. Non-cancelled project PO count/value excludes other projects | Suppliers — view; Purchase Orders — view for purchase figures; Accounts Payable — view for bill-derived membership |
| Purchase Requests | Number/date/required date/status and visible linked project order count. Open existing PR View for requested/ordered quantities | Purchase Requests — view; Purchase Orders — view for linked count |
| Project Purchases | PO number, supplier, date, total and current status/receiving state; billing state from visible posted receipt lines. View opens existing P2P workspace | Purchase Orders — view; Goods Receipts — view for billing state |
| Goods Receipts | GRNs belonging through a visible PO of this Project, supplier/warehouse/date, stock and invoicing states | Goods Receipts — view |
| Material Used | Posted Stock Issue ledger rows: issue/date/site/warehouse/item/unit/quantity/value. A warehouse receipt is NOT consumption | Stock Issues — view; Inventory Reports — view for report drill-through |
| Customer Invoices | Project invoices, taxable/VAT/total/received/outstanding/status, ZATCA state. Receipt action needs process permission and an unpaid/partially-paid invoice | Accounts Receivable — view/process |
| Customer Receipts | Receipts whose invoice is visible and belongs to this Project, amount/date/method/reference | Accounts Receivable — view |
| Financial / Cost Summary | Same calculation service as Project Cost Report, all dates; master budget next to the detailed current budget with committed and remaining; filtered report and Budget / BOQ drill-through | Financial Reports — view |
| Activity | New Project and context-Site saves with an exact immutable Project entity token, further restricted by Activity Logs visibility | Activity Logs — view |

Stock values reuse stored Warehouse Stock `total_value`; they are not recomputed from a new valuation formula. Quantities are shown per item/unit rather than summing incompatible units. Material Used sums scoped issue-ledger values for visible posted Stock Issues; it does not add GRNs or count the same material cost again in GL.

Financial semantics: posted expense-account lines tagged with the Project contribute debit minus credit; revenue-account lines contribute credit minus debit. Reversals net off. Margin is posted revenue minus posted cost. Budget used is posted cost divided by master budget (zero when no budget). Supplier Billed and Customer Invoiced preserve the report's **non-draft** semantics, including cancelled documents; these differ from approved-only AR totals and are not cash figures. Cost-centre linkage alone does not attribute a line to a Project. Scope-limited cost compared with the whole Project master budget is not a site-specific budget comparison. Site Expenses enter cost through posted expense-account journal lines; Supplier Credit enters through its linked bill only. Payroll/labour and equipment integration remain outside this phase.

#### Return to the Project

- Project → Sites → Add Location opens `/admin/master/projects/{project}/sites/create`; editing uses `/admin/master/projects/{project}/sites/{site}/edit`. These reuse MST-SITE-002/004, not new screens. The URL Project is authoritative; a forged Project or foreign Site is rejected. Save & Close returns to Project → Sites. A site/warehouse-scoped user cannot create a new site outside their existing scope.
- Project → Project Purchases → View opens the existing PO View with a safe return origin. **Back to origin** returns to Project → Project Purchases.
- Project → Customer Invoices → View similarly provides **Back to origin**. Posting/approval/receipt entry still happen only through existing authorized screens.
- Safe return destinations must be relative internal admin paths; external URLs, misleading prefixes and path traversal are refused.

Current limitations: one current Project per employee, no assignment-history engine; no direct stock or journal editing; old name-only activity omitted; no construction-progress estimate, full BOQ/budget, labour/equipment costing, mobile geofence runtime or offline sync. Runtime supports PR, Site Expenses and Supplier Bills, not every Project document. A Project with sites or warehouses still cannot be deleted.

### Site Expenses

Screen IDs **EXP-SE-001** register, **EXP-SE-002** Add, **EXP-SE-003** View, **EXP-SE-004** Edit. Mobile entry reuses EXP-SE-002, not a native application.

Addresses: [Register](https://seera.tech-brit.co.uk/admin/site-expenses), [Add](https://seera.tech-brit.co.uk/admin/site-expenses/create), [Mobile entry](https://seera.tech-brit.co.uk/admin/site-expenses/mobile/create), `https://seera.tech-brit.co.uk/admin/site-expenses/{id}` and `https://seera.tech-brit.co.uk/admin/site-expenses/{id}/edit`.

Navigation: Operations → Site Expenses, or Project → Site Expenses → Add / View. The mobile shortcut additionally requires the user's Mobile Access flag and Site Expenses create permission. It is responsive web, not a native app, and captures no GPS. The mobile shortcut can save the expense (with its receipt photo) on the device when there is no connection and synchronise it later as a normal draft (chapter 23, WF-025).

| Field | Meaning and validation |
|---|---|
| Date, Project, Site | Required; Site must belong to Project and both must be permitted for the user |
| Category | Active master; its explicit expense account drives accounting, never a name-based guess |
| Amount before VAT | Positive SAR net amount; two-decimal rounding |
| VAT applicable | Yes uses category default (VAT 15% or Non-VAT); No uses zero. Only Site Expenses post permission allows an explicit rate override; calculated VAT and total are always server-owned |
| Payment type | Cash, Bank, Employee Reimbursement, Supplier Credit |
| Paid from | Active Cash 1110 or Bank 1120 for the matching paid channel; no arbitrary GL choices |
| Supplier | Required for Supplier Credit; optional for other receipts |
| Receipt / invoice | Private JPG/JPEG/PNG/PDF, maximum 10 MB; add from camera/file picker. Category-required evidence must exist before submit |
| Description, Reference, Notes | Description required; reference/notes optional. Capture actual invoice evidence; no ZATCA clearance claim |
| Submitter, Employee, number | Server-owned authenticated requester, linked employee where present, unique SE-year-number. Reimbursement requires that employee link |

Buttons: **Save draft & stay**, **Save & close**, **Save & new**, **Back to expenses**, **Submit for approval**. Rejected records use **Resubmit for approval**. Saving corrections keeps rejected status and old decisions. No automatic submission from an ordinary Save.

The read-only View keeps expense/date/Project/Site/submitter/total/status context, with Details, Receipts, Approval History, Accounting and Activity sections. Authorized private **View / Download** goes through scoped server authorization. Merely opening a page does not save, approve or post anything. Original documents and receipts remain after cancellation/rejection.

Register filters: number/description, Project, Site, category, submitter, payment type, approval/document status, accounting-posted and date range. Project panel lists scoped expenses; Financial Reports view is additionally required for Project-panel monetary totals. Summary groups are posted, pending approval, rejected and approved awaiting posting. Cost still comes only from posted expense-account journal lines, not a second sum of Site Expense documents.

| State / action | Business behavior |
|---|---|
| draft | Editable; draft cancellation retains history |
| pending | Runtime approvals underway; ordinary editing blocked |
| rejected | Reason and history retained; authorized correction then explicit new-attempt resubmit |
| approved_pending_posting | All approvals completed; posting failed, Finance review-mode journal awaits posting, or generated Supplier Bill awaits Finance |
| posted | Accounting journal is posted; expense immutable |
| reversed | Finance posted an opposite journal; original remains unchanged |

Configure an active Site Expenses / Expense Submitted workflow with **Create Accounting Entry**, sequential required steps, active eligible reviewers and blank amount limits. No workflow, no eligible reviewer or unsupported thresholds blocks submission without losing the draft. All required slots approve; requester/submitting editor cannot approve themselves. My Approvals is shared with PR and Supplier Bills. Notification boundary: status, Activity and queue; no new email/SMS/escalation service.

After final approval commits, accounting is attempted automatically. Approval history survives accounting failure. Finance sees the mapping/period error and **Retry accounting** (Site Expenses retry + post). If a journal already exists in review mode, Finance posts that journal using Journal Entries post; retry never duplicates it. Existing Automatic Posting Rule **Auto Post** on means immediate posted entry; off or no active rule means draft for review. The workflow's Create Accounting Entry does not silently override Finance review mode.

| Payment type | Initial accounting and follow-up |
|---|---|
| Cash / Bank | Dr category expense, Dr applicable Input VAT, Cr selected allowed Cash/Bank |
| Employee Reimbursement | Dr expense + applicable VAT, Cr shared Employee Expense Reimbursement Payable (2310). Not initially a Cash/Bank credit. Authorized Finance **Record full reimbursement** then Dr original payable / Cr chosen Cash/Bank. One full settlement only; repeat retries do not pay again |
| Supplier Credit | Create ONE runtime-mode draft direct/service Supplier Bill linked both ways, with NO independent Site Expense AP journal. Finance reviews and explicitly submits the bill; all its required approvals complete, then existing bill posting runs. If review mode, Journal Post is still needed. Posted cost/AP enter through that bill only; see WF-019 |

Category mapping is mandatory at posting, not guessed from legacy text. One active Project cost center is derived where present; absent required/ambiguous mapping leaves approved-awaiting-posting. Finance must resolve configuration; site staff do not choose a cost center or ledger account.

Permissions: view for register/source/receipts; create for own drafts/submission; edit for authorized corrections; delete for cancel draft; approve/reject plus current runtime eligibility for decisions; post + retry for retry; post + process for reimbursement/reversal. Accounting references/errors additionally require Finance-capable permission; Journal/AP links require their own view rights and scope. Site Expense source view includes its approval history; PR's separately permissioned APR-002 history remains unchanged.

Finance **Reverse expense** requires a reason and a posted, unsettled non-credit expense. It reuses the existing opposite-journal/open-VAT-period correction rules and cannot reopen sealed VAT periods. Supplier Credit follows existing unpaid Supplier Bill Reopen controls: accounting reverses, bill returns to draft, expense returns to awaiting posting. Generated source values cannot be independently edited/deleted; broader amendments/credit notes require a later design. Partial/batch reimbursements and reversal of an already settled reimbursement are not supplied. Equipment, payroll-to-GL, BOQ, GPS and offline support remain outside this release.

### [MST-PRJ-006 … 007] Project Budget / BOQ

Web address: `https://seera.tech-brit.co.uk/admin/master/projects/{id}/budget` (MST-PRJ-006) · `https://seera.tech-brit.co.uk/admin/master/projects/{id}/budget/{budget}/lines/{line}/edit` (MST-PRJ-007)

Purpose:
Plan a project's cost as BOQ / budget lines in numbered versions, set one version as the current budget, revise it without losing history, and compare Budget, Committed and Actual cost by category and cost code.

Status: **AVAILABLE** (Detailed Budget Engine, Phase 1). Equipment lines mapped to the fuel / maintenance accounts receive the posted equipment cost (WF-024). NOT YET OPERATIONAL: budget multi-step approval runtime, project scheduling / milestones / progress billing.

Budget is planning, not accounting: creating, editing, setting as current, revising or discarding a budget **never** creates a journal entry, supplier bill, customer invoice, stock movement or payroll change, and never alters the posted cost history. The **master budget** on the project profile (MST-PRJ-004) stays a separate single amount; the detailed budget has its own calculated total and both are shown side by side. Making the detailed budget authoritative for the profile figure is a later, explicit decision.

Navigation:
Master Setup → Projects → View → **Budget / BOQ** (tab); Project → Financial / Cost Summary → Open Budget / BOQ.

Permission required:
Projects — view (open the page, read budget figures); Projects — edit (Create Detailed Budget, Add / Edit / Copy / Remove draft lines); Projects — approve (Set as Current Budget, Create Revision); Projects — delete (Discard Draft); Financial Reports — view (Actual, Committed, Remaining, Variance and the Budget vs Actual comparison); Projects — export together with Financial Reports — view (Export CSV); Activity Logs — view (Activity section). A project-scoped user reaches only the budgets of their own project(s); the project in the address is authoritative and a budget, line or site of another project is simply not found.

Sections: **Budget Summary** (budget of the version, committed, actual, remaining or Over budget; budget by category), **Budget Lines** (25 per page; filters by site, category and cost code; Add Line on a draft), **Budget vs Actual** (by cost code; drill-down links to Material Used, Project Purchases, Site Expenses, Supplier Bills, Payroll runs and the Project Cost Report), **Versions / Revisions**, **Activity**.

Budget line fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Cost code | Stable human-readable code | MAT-001 | Yes | Letters, digits, "-", "." or "/"; stored upper-case; several lines may share a code |
| Category | Materials, Labour, Subcontract, Site Expenses, Equipment, Other | Materials | Yes | Business grouping; no accounting effect |
| Description | What is planned | Reinforcement steel 16mm | Yes | Up to 200 characters |
| Site | A site of this project | Riyadh Tower - Main Site | No | Empty = whole project; a site of another project or a forged id is refused |
| Item | Item master (materials) | Reinforcement Steel 16mm | No | Active items only; the unit follows the item unless chosen; posted issues of the item are shown as "Issued to project" |
| Unit | Unit master | Tonne | No | |
| Quantity, Rate | Planned quantity and unit rate | 100 × 2,850.00 | No | **Amount = quantity × rate, calculated on the server**; a submitted total is ignored |
| Lump sum | Amount when there is no quantity × rate | 90,000.00 | Only without qty × rate | A lump-sum line stores no quantity or rate |
| Cost account | Active expense account the line is compared with | 5200 Material Expense | No | Leave empty for a planning-only line (no actual shown). Within one version an account belongs to **one category/cost-code group**, so posted cost is never counted twice |

Historical versions with ambiguous account mapping show a warning. The affected account's cost is included once in the unallocated totals instead of being repeated across groups. Correct a draft or create a revision; the system does not silently rewrite finalized versions. Concurrent Create Detailed Budget requests cannot create two draft baselines.
| Notes | | — | No | |

Buttons: **Create Detailed Budget** (first draft), **Add Line**, Edit / Copy / Remove (draft lines), **Set as Current Budget**, **Create Revision**, **Discard Draft**, **Export CSV**, Back to Project.

Version lifecycle: Draft (editable) → **Current budget** (read-only; the one version Budget vs Actual uses on the project pages) → Superseded (read-only history when a later revision becomes current). **Create Revision** copies every line of the current version into a new draft (one open draft per project); the current version stays unchanged until the draft is set as current. **Discard Draft** keeps the draft in the version list as read-only; version numbers are never reused and nothing is deleted. Set as Current re-validates every line (site ownership, active item, active expense account, one account per cost code) and refuses an empty draft. Exactly one version is current per project; two users finalizing at once leave one current version (project row lock).

Budget vs Actual (Financial Reports — view): figures for the project and, when a site filter is applied, for that site only.

| Figure | Source |
|---|---|
| Budget | Σ line amounts of the version (per cost code / category) |
| Actual | Net posted expense-account journal lines carrying the project, grouped by account — exactly the Project Cost Report semantics. Materials = posted Stock Issues (Dr Material Expense); Labour = Payroll → GL salary lines; Site Expenses = posted site expense journals; Subcontract / direct = posted supplier bill expense lines. **Never counted**: goods receipts, GRNI, warehouse stock, PO quantities, draft or unposted documents, payroll item totals on top of the GL, salary settlements, other projects |
| Committed | Open purchase orders of the project (approved / partially received): unreceived quantity × net unit price (before VAT), bucketed by the ordered item's expense account (Material Expense when the item has none). Received quantities are stock / GRNI and reach cost only when issued |
| Remaining | Budget − Actual (negative = **Over budget**, always shown) |
| Variance | Budget − Actual − Committed ("Committed beyond budget" when negative while Remaining is still positive) |
| Used | Actual ÷ Budget |

Rows map through the cost account: a cost code's actual and committed are the sums on the accounts its lines map to; lines without an account show "No account mapped". Posted cost or commitments on accounts that no line of the version maps to appear as **"Other posted cost / commitments on accounts no budget line maps to"**, so the total actual of the page always equals the Project Cost Report posted cost for the same project. Equipment: the category's actual is the posted fuel, maintenance and other cost on the mapped accounts (operational equipment logs count only once Finance posts them; live GPS usage costing is not included).

Export CSV: Category, Cost Code, Description, Sites, Lines, Accounts, Budget, Committed, Actual, Remaining, Variance after commitments, Status, plus the "Other" row and the total — the exact figures of the screen.

Activity: Created project budget, Added / Edited / Removed budget line, Set current project budget, Created budget revision, Discarded draft project budget — carried with the project token, so they also appear in Project → Activity.
### [MST-SITE-001 … 004] Locations (Sites)

Web address: `https://seera.tech-brit.co.uk/admin/master/sites` (MST-SITE-001) · `https://seera.tech-brit.co.uk/admin/master/sites/create` (MST-SITE-002) · `https://seera.tech-brit.co.uk/admin/master/sites/{id}` (MST-SITE-003) · `https://seera.tech-brit.co.uk/admin/master/sites/{id}/edit` (MST-SITE-004)

Purpose:
A physical site of a project, with its geo-fence for future attendance checks.

Navigation:
Master Setup → Locations → + Add Location (or Project Details → + Add Location).

Permission required:
Sites — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Site Name, Site Code | | Riyadh Tower - Main Site, SITE-RCT-01 | Yes | |
| Project | Owning project | Riyadh Commercial Tower | Yes | Fixed when opened from the project |
| Site Supervisor | A user | Ahmed Hassan | Yes | |
| Address, Status | | Olaya, Riyadh / active | Status yes | |
| Latitude, Longitude | Pick on the map or type | 24.7136 / 46.6753 | Yes | Map with a pin and radius circle |
| Geo-Fence Radius (meters) | | 300 | Yes | 10 to 100,000 |
| Geo-Fence Enabled, Attendance Allowed Inside Boundary, Offline Attendance Allowed | Flags | Yes / Yes / No | No | Stored for the future attendance check; not enforced today |

Locations list keeps its filters and global register. View (MST-SITE-003) opens the read-only workspace; Edit / Manage (MST-SITE-004) edits existing Site master data only. The header retains Site code/name, permitted Project name, supervisor, address, status, coordinates, radius, stored boundary flags and authorized Staff/Warehouse counts.

Buttons: **Save** stays in Manage; **Save & Close** returns to the safe origin or Locations list; **Save & New** opens a blank Location if authorized; **Cancel / Back** leaves without saving, subject to the unsaved-change warning. When opened from Project → Sites, close returns to that Project's Sites section. The Project is fixed for existing Sites, including direct edit: changing a Site's Project needs a separate reviewed reassignment because its children already carry Project context.

| Site section | Source and behavior | Child permission |
|---|---|---|
| Overview / Geofence and Location | Stored coordinates, map pin/radius and flags; edit in Overview | Sites view/edit |
| Project | Linked visible Project, permitted Customer, manager/status; View/Manage links | Projects view; Customers view for customer name; Projects edit for Manage |
| Staff | Employees assigned to this exact Site and Project; View/Manage links | HR view/edit respectively |
| Warehouses | Exact Site/Project warehouses, incharge/status; View and stock links | Warehouses view; Warehouse Stock view for positive stocked-item count/value; Stock Ledger view for ledger link |
| Purchase Requests / Orders / Goods Receipts | Existing scoped document links, dates and states | Each document module's view permission |
| Material / Stock Context | Existing ledger movements from posted Stock Issues for this exact Site/Project | Stock Issues view; no new valuation or stock write |
| Site Expenses | Number/date/category/submitter/payment type/amount/workflow state/accounting state | Site Expenses view; Add additionally needs create |
| Attendance Context | Recent attendance at this site: *GPS / Mobile* rows with the server-computed geofence state and distance, *Manual* rows with their typed labels | Attendance view |
| Activity | Visible Activity Logs with exact immutable Site token | Activity Logs view; ambiguous old name-only events omitted |

Every child panel additionally needs Sites view; hidden tabs are also denied at direct endpoints. Related rows are lazy-loaded and paginated at ten. Counts and stock values use the same authorized queries; no hidden Site/Project totals. Global registers remain available for searching, batch work and approvals. GRNs are associated through the visible PO's exact Site/Project, not a warehouse guess. Goods received are **not** counted as consumption.

Site Expenses → Add preselects and locks Project/Site; the URL Site is authoritative and forged body parent IDs fail. Existing Site Expense validation, approvals, accounting and permissions are reused, not duplicated. Save & Close returns to Site → Expenses; Save stays on the expense editor with a return link, and Submit retains return context on the expense details page. Missing approval setup leaves the saved draft intact. No posting happens from a Site profile save.

**Geofence configuration drives Mobile Attendance (HR-ATT-004).** The map pin, radius, *Geofence enabled* and *Attendance inside only* flags are applied by the server when an employee checks in or out from a phone (Haversine distance, no hidden tolerance). Manual attendance rows typed by HR are not location evidence. The *Offline attendance allowed* flag is stored only; offline sync is not implemented. The map uses the existing external tile service and needs network availability. English/Arabic workspace labels and RTL shell are supported; older underlying master/map/document strings are not comprehensively translated in this batch.

### Where project figures are today

- Material cost: Project → Material Used, stock issues to the project (chapter 10) and the Project Material Consumption report.
- Posted cost, revenue, supplier billed, customer invoiced, margin and budget used: the Project Cost Report (FIN-REP-007).
- Supplier and customer links: the Supplier and Customer workspaces.
- Labour and equipment cost: NOT YET OPERATIONAL. Site Expenses contribute only when their accounting journal (or linked Supplier Bill journal) is posted.

---

## 12. Marketing

| | |
|---|---|
| **Chapter number** | 12 |
| **Chapter name** | Marketing |
| **Purpose** | Leads, visits and conversion to customers. |
| **Primary roles** | Marketing Manager |
| **Screens in this chapter** | MKT-001, MKT-002, MKT-003, MKT-004, MKT-005 |

### [MKT-001] Leads & Visits, [MKT-002] New Lead, [MKT-004] Edit Lead

Web address: `https://seera.tech-brit.co.uk/admin/marketing/leads` (MKT-001) · `https://seera.tech-brit.co.uk/admin/marketing/leads/create` (MKT-002) · `https://seera.tech-brit.co.uk/admin/marketing/leads/{id}/edit` (MKT-004)

Purpose:
Track prospects and the visits made to them.

Who uses it:
Marketing Manager.

Navigation:
Marketing → Leads & Visits → + New Lead.

Permission required:
Marketing — create / view / edit.

Fields:

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Company / Client | Prospect name | Al Noor Development Co. | Yes | |
| Contact Person, Contact Title, Phone, Email | | Khalid Al-Otaibi, Procurement Manager | No | |
| City, Location / Address | | Riyadh | No | |
| Source, Requirement, Estimated Value (SAR) | | Referral / Tower fit-out / 2,000,000 | No | |
| Assigned To | Sales person (a user) | Noura Al-Harbi | No | |
| Status | new, contacted, quotation requested, won, lost … | contacted | No | |
| Next Follow-up, Notes | | 05-Oct-2026 | No | The Leads menu shows the number of follow-ups due |

Buttons: Save / Update, Cancel, Back to Leads.

### [MKT-003] Lead (details, visits, convert)

Web address: `https://seera.tech-brit.co.uk/admin/marketing/leads/{id}`

What you see:
Lead Information, the visits list, and a **Record Visit** form (Visit Date *, Visit Time, Location, Person Met *, Their Title, Outcome *, Next Follow-up, Next Action, Remarks) with **Save Visit**. **Convert to Customer** creates the customer record from the lead once and links it; a converted lead shows the customer.

### [MKT-005] Visit Report

Web address: `https://seera.tech-brit.co.uk/admin/marketing/report`

Filters by period, sales person and outcome; cards Clients Visited, Follow-ups Scheduled, Deals Won; rows Date / Time, Client, Location, Person Met, Visited By, Outcome, Next Follow-up, Remarks; **Export Excel (CSV)** needs Marketing — export.

---

## 13. Activity Logs / Audit

| | |
|---|---|
| **Chapter number** | 13 |
| **Chapter name** | Activity Logs / Audit |
| **Purpose** | Who did what and when. |
| **Primary roles** | Super Admin |
| **Screens in this chapter** | ADM-020 |

### [ADM-020] Activity Logs

Web address: `https://seera.tech-brit.co.uk/admin/activity-logs`

Purpose:
Who did what, when. Every create, update, approve, post, pay, receive, reopen and deactivate writes a line.

Who uses it:
Super Admin; managers see the entries of the users below them in the role hierarchy.

Navigation:
Administration → Activity Logs.

Permission required:
Activity Logs — view.

What you see:
Filters (search, user, module, dates) and the table Date & Time, User, Module, Action, Old Value, New Value, IP Address, Status.

Important:
The Old Value and New Value columns are filled only for a few administrative entries; for business documents the log records the action and the document number, not the field-level change. Activity for one supplier or customer is also shown inside its workspace (Activity tab).

---

## 14. ZATCA E-Invoicing (Phase 2)

| | |
|---|---|
| **Chapter number** | 14 |
| **Chapter name** | ZATCA E-Invoicing (Phase 2) |
| **Purpose** | How an approved customer invoice becomes a ZATCA-compliant e-invoice, what each state means, how the solution unit is onboarded, and what is still not operational. |
| **Primary roles** | Finance Manager (post / retry / export), Owner or Finance administrator (edit: settings and onboarding), Super Admin |
| **Screens in this chapter** | FIN-ZAT-001, FIN-ZAT-002, FIN-ZAT-003 |
| **Workflows in this chapter** | WF-026 |

Truth first. After sprint 1 and the official-validation gate (both 17 October 2026). Status words: **SOURCE IMPLEMENTED** (code and automated tests), **SDK VERIFIED** (ZATCA's Compliance and Enablement Toolbox was run — none yet), **SANDBOX VERIFIED** (the ZATCA Developer Portal sandbox accepted it), **PRODUCTION ONBOARDED** (none). Details and rule ids: `docs/zatca-sandbox-validation-evidence-2026-10-17.md`.

| Capability | Status |
|---|---|
| UBL 2.1 XML per the ZATCA XML Implementation Standard v1.2 and Data Dictionary (2023-05-19), built from the posted invoice and frozen seller / buyer snapshots | SOURCE IMPLEMENTED · SANDBOX VERIFIED (standard and simplified invoices, note samples, Arabic text, multi-line) |
| Local validation (well-formed XML and a subset of the KSA rules: identifiers, national address, dates, codes, decimals, totals, VAT rounding) | AVAILABLE — a local pass is **not** compliance |
| Cryptographic stamp (XAdES, ECDSA secp256k1, SHA-256), invoice hash, invoice counter (ICV) and previous-hash chain per solution unit | SOURCE IMPLEMENTED · SANDBOX VERIFIED (the SignedProperties digest and the certificate serial / issuer were corrected on sandbox evidence) |
| Phase-2 QR (TLV tags 1–8, tag 9 for simplified documents) | SOURCE IMPLEMENTED · SANDBOX VERIFIED (timestamp format corrected) |
| Environments sandbox / simulation / production, production disabled by default | AVAILABLE |
| Onboarding (key pair, CSR, OTP, compliance CSID, compliance checks, production CSID) with encrypted credentials | SANDBOX VERIFIED: compliance CSID issued for a Seera CSR, all six compliance documents accepted, sandbox production CSID issued. Simulation and production: **NOT ONBOARDED** (company OTP required) |
| Clearance (standard) and reporting (simplified) client with retry and "outcome unknown" handling | SANDBOX VERIFIED: a standard invoice **Cleared** and a simplified invoice **Reported** on the Developer Portal sandbox; negative cases mapped to Validation error / Authentication error / Rejected / Retryable / Outcome unknown. Simulation and production: NOT RUN |
| Validation with ZATCA's Compliance and Enablement Toolbox (SDK) | NOT RUN — the official download is behind the Developer Portal login; the JDK 11 runtime and the commands are documented for the owner |
| Live sandbox / simulation submission | Sandbox: VERIFIED (17 October 2026). Simulation: NOT RUN (company VAT and OTP required) |
| Production integration (FATOORA) | NOT YET OPERATIONAL (owner onboarding, wave notification) |
| Credit / debit notes (381 / 383) as AR business documents | AVAILABLE (22 October 2026, chapter 9 FIN-AR-006 … 009, WF-027) · SANDBOX VERIFIED: standard credit / debit Cleared, simplified credit / debit Reported |
| Printable Arabic / English invoice and notes (FIN-AR-011, FIN-AR-009) | AVAILABLE (24 October 2026; HTML print with the stored QR; browser-rendered at desktop, mobile and A4) · PDF/A-3 with embedded XML NOT BUILT |
| Company simulation (client VAT + OTP) | NOT RUN — owner inputs required; see `docs/zatca-production-readiness-2026-10-24.md` |
| VAT rounding policy (per-line vs document-level) | DECISION PENDING with Finance (options in the evidence document); mismatching invoices are blocked locally meanwhile |

Never say "ZATCA compliant", "cleared" or "reported" about an invoice unless its record shows **Cleared by ZATCA** or **Reported to ZATCA**: those two states are written only from a ZATCA response.

### Invoice types and what ZATCA requires

| Type | ZATCA document | Flow | What the invoice needs |
|---|---|---|---|
| Standard tax invoice (B2B) | code 388, transaction code 0100000 | **Clearance**: Seera submits the stamped XML, ZATCA validates, stamps it again and returns the cleared document and QR; only then is the invoice valid to share | Supply date; buyer legal name, street, city, country and either a VAT number (15 digits, 3…3) or another buyer identification (National ID, Iqama, CRN, TIN, …) |
| Simplified tax invoice (B2C) | code 388, transaction code 0200000 | **Reporting**: Seera stamps and reports it within 24 hours of generation; ZATCA confirms or rejects | No buyer address or identification required; the Seera stamp and QR are mandatory |

The seller (Company Profile) always needs: legal name (Arabic name recommended for the human-readable invoice), VAT number (15 digits starting and ending with 3), commercial registration (or another identification), street, building number (4 digits), district, city, postal code (5 digits), country code SA.

### States of a compliance record

| State | Meaning | Who sets it |
|---|---|---|
| Not generated | Approved invoice, UUID assigned, nothing built yet (also every record from before Phase 2) | Seera at approval |
| XML generated / Validated locally | Unsigned XML built from the frozen snapshots and checked locally; nothing consumed | Generate & validate XML |
| Local validation failed | A KSA rule or an arithmetic check failed; the rule id and message are kept | Generate & validate XML |
| Stamped (signed) | ICV and previous hash assigned from the unit, XML signed, QR built; the invoice is now locked | Submit to ZATCA (stamp step) |
| Submitted, awaiting response | Request in flight | Submit / Retry |
| Cleared by ZATCA / Reported to ZATCA | ZATCA accepted the document (with or without warnings); cleared XML stored for standard invoices | ZATCA response |
| Rejected by ZATCA | ZATCA returned errors; the ICV stays consumed, the chain continues | ZATCA response |
| Failed (configuration / readiness) | Readiness or configuration error before any stamp | Seera |
| Submission outcome unknown: verification required | The request timed out, was abandoned, or returned incomplete/conflicting success evidence; ZATCA may or may not have it. Retry sends the identical document; if ZATCA answers "duplicate", verify in the FATOORA portal. Regeneration is blocked | Seera |
| Cancelled (invoice reopened) | The invoice was reopened before any stamp | Reopen |

Sandbox evidence (17 October 2026): the Developer Portal sandbox accepted a re-submission of the same document identity, so the duplicate guard is Seera's own, and ZATCA publishes no API to query a document's status; an outcome-unknown attempt is therefore verified by a person in the FATOORA portal before anything else is done.

### [FIN-ZAT-001] ZATCA E-Invoicing (register)

**Submission protection (26 October).** A second request cannot reclaim an active submission. If a request remains pending for at least five minutes (or twice the configured HTTP timeout plus one minute, whichever is longer), Retry first marks it **Outcome unknown**, without sending anything. Review the evidence before a separate retry of the same signed identity. Late responses stay in the attempt history and cannot overwrite a newer result. HTTP 200/202 alone is not acceptance: standard clearance requires CLEARED plus XML matching the submitted UUID and invoice hash; simplified reporting requires REPORTED. Conflicting validation errors prevent acceptance.

Web address: `https://seera.tech-brit.co.uk/admin/accounting/zatca`

Cards Cleared / Reported, Stamped / Validated, Rejected / Failed, Outcome unknown; the current environment and solution unit; filters by status and search; table Invoice, type, customer, issue date, environment, ICV, status (with "warnings" when accepted with warnings), ZATCA status, attempts; **View**. Permission: ZATCA Invoicing — view. ZATCA Settings button needs ZATCA Invoicing — edit.

### [FIN-ZAT-002] ZATCA Compliance Record

Web address: `https://seera.tech-brit.co.uk/admin/accounting/zatca/{id}`

Cards Status, Local validation, Cryptographic stamp, Readiness. Actions by permission and state: **Generate & validate XML** (post; builds and validates, consumes nothing), **Submit to ZATCA** (post; stamps if needed, then clears or reports; disabled until readiness is green), **Retry submission** (retry; resends the identical stamped document after a transient failure, a rejection you want to resend unchanged, or an unknown outcome), **Regenerate after correction** (post; only for rejected / failed / unsent records: refreshes the seller and buyer snapshot from the corrected masters, keeps the UUID, starts over with a new ICV). Downloads (export): unsigned XML (with stamp placeholders), signed XML, cleared XML. Panels: record facts (type and transaction code, issue date and time, supply date, totals, UUID, environment and unit, ICV, invoice hash, previous hash, submission time and attempts, ZATCA status, cleared / reported time, reporting deadline for simplified documents, lock notice), Readiness (seller, buyer, invoice, unit; rule ids), Local validation (errors and warnings with rule ids), ZATCA errors / warnings, the Phase-2 QR payload, and the list of attempts (endpoint, HTTP status, outcome, ZATCA status, counts, timing). Permission: ZATCA Invoicing — view.

### [FIN-ZAT-003] ZATCA Settings & Onboarding

Web address: `https://seera.tech-brit.co.uk/admin/accounting/zatca/settings`

Who uses it: the owner or the Finance administrator (ZATCA Invoicing — edit). Shows the active environment and its base URL, the seller readiness read from the Company Profile, the solution unit form (unit name = certificate common name, document types as the four-digit TSCZ map such as `1100`, location in the national short-address format, industry, organisation unit) and, per unit, the onboarding state and actions:

1. **Generate key pair & CSR** — creates an ECDSA secp256k1 key pair (stored encrypted) and the certificate signing request with the ZATCA subject fields; the CSR is shown for the portal.
2. **Obtain an OTP** in the portal of the chosen environment (FATOORA portal for production, FATOORA simulation portal, or the Developer Portal sandbox); it is valid for one hour.
3. **Request compliance CSID** — enter the six-digit OTP; Seera sends the CSR and stores the compliance certificate and secret encrypted. The OTP is used once and never stored or logged.
4. **Run compliance checks** — Seera stamps and submits the sample documents ZATCA requires for the chosen document types (standard invoice, debit note, credit note; the simplified three when `S` is enabled) and records the outcome per document. These are onboarding test documents, not business invoices.
5. **Request production CSID** — allowed only after the compliance checks passed; the production certificate and secret are stored encrypted and used for every submission in that environment.
6. **Revoke credentials locally** — removes the credentials from Seera (revocation in the FATOORA portal is a separate manual step).

Secrets (private key, CSID secrets) are never displayed. Environment is configuration (`ZATCA_ENVIRONMENT`, `ZATCA_PRODUCTION_ENABLED`), never inferred from the server mode; production stays off until the owner enables it after onboarding.

### Rounding and VAT truth

The XML always carries the posted invoice's own figures; Seera never calculates a second set. ZATCA rounds the VAT category amount on the document total (rule BR-S-09); Seera's invoice VAT is the sum of per-line rounded VAT. When the two differ (for example two lines of SAR 1.03), the local validator refuses the document and shows both figures. Finance keeps its figures; the decision to move invoice VAT to document-level rounding is a Finance policy change, not something ZATCA submission changes silently.

### Corrections, reopening and notes

An invoice that has been stamped or submitted cannot be edited or reopened. ZATCA corrections are credit or debit notes (codes 381 / 383): issue them from the invoice workspace (Adjustments / Notes → Create Credit Note / Create Debit Note, chapter 9, WF-027). A note is its own AR document with its own journal, VAT correction and e-document on the same chain; the original invoice stays exactly as cleared or reported.

### Arabic and the human-readable invoice

ZATCA requires the human-readable invoice in Arabic (bilingual allowed) and the invoice to be generated as XML or PDF/A-3 with embedded XML; a simplified invoice is handed to the customer printed, or electronically by agreement. Seera prints a bilingual invoice and note from the issued snapshots with the stored QR (FIN-AR-011, FIN-AR-009, chapter 9); the XML stays the legal e-document, and the readiness check warns when the Arabic company name is missing. PDF/A-3 with embedded XML is not produced.

### Security

Private keys and CSID secrets are encrypted with the application key; XML artifacts live under the private storage disk and are served only through the export permission; attempts are logged without credentials, Authorization headers or OTPs; every ZATCA call uses HTTPS with certificate verification and bounded timeouts; the stored signed XML is re-hashed before every submission and refused if it changed.
## 15. Reports

| | |
|---|---|
| **Chapter number** | 15 |
| **Chapter name** | Reports |
| **Purpose** | Where every report lives and how to export it. |
| **Primary roles** | Finance Manager, Finance Manager (company-level users only), Project Manager, Inventory Manager |
| **Screens in this chapter** | FIN-REP-001, FIN-REP-002, FIN-REP-003, FIN-REP-004, FIN-REP-005, FIN-REP-006, FIN-REP-007, INV-REP-001, INV-REP-002, INV-REP-003, INV-REP-004, INV-REP-005 |

All accounting reports have a period filter (presets or from / to), a Reset button, **Export Excel (CSV)** (needs Financial Reports — export) and **Export PDF** (browser print). Project, site and warehouse scoped users see only their own lines, and opening balances are shown to company-level users only.

| Screen ID | Report | What it shows | Notes |
|---|---|---|---|
| FIN-REP-002 | Balance Sheet | Assets, liabilities and equity as of the "to" date, plus the result to date | Assets = liabilities + equity + result |
| FIN-REP-003 | Profit & Loss | Revenue and expenses inside the period only | Opening balances are never included |
| FIN-REP-004 | Trial Balance | Debit and credit balance per account as of the "to" date; totals must match | |
| FIN-REP-005 | Cash Flow | Opening cash and bank, cash in, cash out, closing | Direct cash and bank movement only; no operating / investing / financing split |
| FIN-REP-006 | VAT Report | Sales taxable, output VAT, purchase taxable, input VAT and VAT payable per period | Company-level users only |
| FIN-REP-007 | Project Cost Report | Per project: budget, posted cost, budget used %, posted revenue, supplier billed, customer invoiced, margin | Net of reversals |
| INV-REP-002 | Stock Valuation | Quantity, average cost and value per item and warehouse | Print only |
| INV-REP-003 | Low Stock | Items at or below the reorder level, with shortfall | Print only; + Purchase Request shortcut |
| INV-REP-004 | Project Material Consumption | Quantity and value issued per project | Print only |
| INV-REP-005 | Stock Movement | Total in, total out, net movement per item | Print only |
| MKT-005 | Visit Report | Marketing visits by period, sales person and outcome | CSV export |

Not available yet: HR reports (attendance register, payroll register), project dashboard and project reports as a menu (use FIN-REP-007 and INV-REP-004).

---

## 16. Common Tasks

| | |
|---|---|
| **Chapter number** | 16 |
| **Chapter name** | Common Tasks |
| **Purpose** | Step-by-step recipes for the most frequent jobs. |
| **Primary roles** | All users |
| **Screens in this chapter** | — (no screens; reference chapter) |

### Create a supplier

1. Sign in.
2. From the left menu, open Master Setup.
3. Select Suppliers.
4. Click + Add Supplier.
5. Enter the Supplier Name (Gulf Steel Trading).
6. Select Payment Terms (30 Days) and Accepted Payment Types (Bank).
7. Select the Linked Payable Account (2100 - Accounts Payable).
8. Tick the projects the supplier works for.
9. Click Save & close.

Expected result: the supplier appears in the Suppliers list.
Next common action: create a Purchase Order, or open the supplier's workspace with Edit / Manage.

### Enter and approve a supplier bill for goods you received

1. Open Inventory → Goods Receipt Notes and click View on the posted receipt (GRN-2026-0008), or open the purchase order (PO-2026-0012) and its Goods Receipts section.
2. Click Create Supplier Bill. The bill form opens with the receipt lines filled in (Cancel and Save & close return to the receipt or the order you started from).
3. Enter the supplier's Bill Number (GST-INV-1045) and check the Bill Date and VAT Rate.
4. Adjust Invoiced Qty or Unit Price only if the supplier's invoice differs.
5. Click Save. The bill details page opens.
6. Open Approval → Submit for Approval; all configured required reviewers must approve (WF-019). If Finance review mode creates a draft journal, post that journal before payment.

Expected result: status *unpaid*, an accounting entry Dr GRNI / Dr Input VAT / Cr Accounts Payable, one VAT row, and the receipt shows the quantity as invoiced.
Next common action: Record Payment when the bill is paid.

### Record a customer receipt

1. Open Finance → Accounts Receivable.
2. Click Receipt on the invoice row (or View → Record Receipt).
3. Enter Receipt Date, choose the bank or cash account, the Payment Method and the amount.
4. Click Record Receipt.

Expected result: the invoice balance reduces; status becomes partially_paid or paid; a journal Dr Bank / Cr Accounts Receivable is posted.

### Add an employee and give them a login

See WF-001.

### Find everything about one customer

1. Open Master Setup → Customers.
2. Click View for a read-only page, or Edit / Manage to work in the workspace.
3. Use the tabs: Contacts, Notes, Projects, Invoices, Receipts & Balance, Ageing, Accounting, ZATCA E-Invoices, Activity.

### Post a manual journal

See WF-004.

### Close a VAT quarter

See WF-005.

### Switch language

Use the language switch in the top bar. The screen turns to Arabic (right-to-left) or back to English immediately; your data is unchanged.

---

## 17. End-to-End Workflows

| | |
|---|---|
| **Chapter number** | 17 |
| **Chapter name** | End-to-End Workflows |
| **Purpose** | The documented business flows WF-001 to WF-024. |
| **Primary roles** | Super Admin, HR Manager, Finance Manager, Account Assistant, Purchase Manager, Warehouse Incharge, Site In-Charge, Marketing Manager |
| **Workflows in this chapter** | WF-020, WF-021, WF-022, WF-023, WF-024, WF-025, WF-026, WF-027, WF-028, WF-001, WF-002, WF-003, WF-004, WF-005, WF-006, WF-007, WF-008, WF-009, WF-010, WF-011, WF-012, WF-013, WF-014, WF-015 |

Each workflow lists purpose, roles, prerequisites, navigation, steps, example input, the system result, statuses before and after, the audit trail, common errors and the related Screen IDs. The Workflow Index is in [WORKFLOW-INDEX.md](WORKFLOW-INDEX.md).

### WF-001 Create Employee and User Access

Purpose: register a new employee and give them a Seera login.
Roles involved: HR Manager (employee), Super Admin (login).
Prerequisites: department, designation, branch, project and site exist (they can also be added with "+ New" inside the form).
Navigation: Operations → Employees → + Add Employee; then Employee Workspace → System Account tab (or Administration → Users → + Add New User).
Steps:
1. Fill A. Personal (Ahmed Hassan, Egyptian), B. Employment (Site Operations, Site In-Charge, Riyadh Commercial Tower, Riyadh Tower - Main Site, joined 01-Mar-2024, Full Time, Sponsorship), C. Payroll (basic 6,500, housing 1,500, transport 500, Bank Transfer), D. Documents (IQAMA 2412345678, expiry 15-Jun-2027, PDF).
2. Click Save & stay. The Employee Workspace opens.
3. Open the System Account tab. Choose the role (Site In-Charge), status active, leave the password blank, click Save.
4. Give the employee the temporary password. They set their own password at first sign-in (ADM-004).
Expected system result: employee EMP-0042 with an automatic salary structure and a linked login. Review the User's effective role and Access Scope in USR-004 explicitly before handover. The HR System Account provisioning path retains its existing assignment behavior; using Users search/link does not automatically grant employee Project/Site access. Project-scoped users see their assigned/managed projects, not arbitrary projects.
Statuses: employee active; user active with "must change password".
Audit trail: "Created employee", "Created user" (Users module) entries with your name.
Common errors: contract start in the future; a user already linked to the employee; missing project on a project-scoped role.
Related screens: HR-EMP-002, HR-EMP-004, USR-002, USR-003, USR-004. Use User Manage for separate Profile, Employee Link, Roles, Temporary Access, Scope, Mobile and Account Status changes; all saves preserve unrelated role assignments.

### WF-002 Supplier → Purchase Order → Goods Receipt → Supplier Bill → Payment

Purpose: buy materials, receive them (in one or several deliveries), record the supplier's invoices and pay them, with correct accounting at every step, and read the whole chain from the purchase order.
Roles involved: Site In-Charge (request), Purchase Manager (order), Warehouse Incharge (receipts), Account Assistant (bills), Finance Manager (approve, pay).
Prerequisites: supplier SUP-014 Gulf Steel Trading with payment terms and payable account; item ITM-0031 Reinforcement Steel 16mm; warehouse Riyadh Site Warehouse (project Riyadh Commercial Tower); an open VAT period.
Navigation: Inventory → Purchase Requests → Approve → Create Purchase Order; Purchase Order (INV-PO-003) → Approve Order → Create Goods Receipt; Goods Receipt → Post Stock; Purchase Order → Goods Receipts → Create Supplier Bill; Bill → Submit for Approval → all required reviewers approve → posting; Purchase Order → Billing & GRN Matching → Record Payment.
Steps and example input:
1. Purchase request PR-2026-0010 (Site In-Charge): Riyadh Commercial Tower, priority high, 10,000 kg of Reinforcement Steel 16mm, estimated 3.00 per kg. Save. The Purchase Manager approves it (WF-011).
2. Purchase order PO-2026-0012 from the request: supplier Gulf Steel Trading, deliver to Riyadh Site Warehouse, project Riyadh Commercial Tower, line 10,000 kg × Reinforcement Steel 16mm at 3.00, VAT 15% (SAR 30,000 + 4,500 = 34,500). Save, then **Approve Order**. The order page now shows *Nothing received yet · still to receive 10000 kg*.
3. First delivery — goods receipt GRN-2026-0008 from the order (Warehouse Incharge, Purchase Order → Create Goods Receipt): received 6,000, accepted 6,000, unit cost 3.00. **Save** (the receipt opens), then **Post Stock**. Back on the order: *Partially received · 6000 of 10000 kg · still to receive 4000 kg*; the Goods Receipts section lists GRN-2026-0008 as *Received but not invoiced*.
4. Supplier bill GST-INV-1045 (Account Assistant, Purchase Order → Goods Receipts → Create Supplier Bill): line matched to GRN-2026-0008, invoiced qty 6,000 at 3.00 (SAR 18,000 + VAT 2,700 = 20,700). Save. The Account Assistant explicitly submits; all configured required reviewers approve (WF-019), then bill accounting posts. The order's Billing section now shows Ordered 10000 · Received 6000 · Still to receive 4000 · Invoiced 6000 · Received but not invoiced 0, and the bill GST-INV-1045 with outstanding payment SAR 20,700.
5. Second delivery — goods receipt GRN-2026-0009: received 4,000, accepted 4,000, unit cost 3.00. Save & close returns to the order; open the receipt and Post Stock. The order becomes *Fully received*, billing state *Partly invoiced · received but not invoiced 4000 kg*.
6. Second bill GST-INV-1071 for GRN-2026-0009: 4,000 at 3.00 (SAR 12,000 + 1,800 = 13,800). Save, Submit for Approval, then complete all required bill approvals and posting. The order reads *Fully invoiced*.
7. Payment of GST-INV-1045: 20,700.00 from 1120 Bank Account, Bank Transfer, purpose Bill payment (Purchase Order → Billing → Record Payment). Record Payment returns to the order's Billing section, where the bill now shows Paid 20,700 and Outstanding payment 0. Pay GST-INV-1071 the same way (13,800.00).
Expected accounting result:
- Step 3: Dr 1400 Inventory Asset 18,000 / Cr 2150 Goods Received Not Invoiced 18,000. Stock 6,000 kg at 3.00.
- Step 4: Dr 2150 GRNI 18,000 / Dr 1300 Input VAT 2,700 / Cr 2100 Accounts Payable 20,700. One input VAT row of 2,700.
- Step 5: Dr 1400 Inventory Asset 12,000 / Cr 2150 GRNI 12,000. Stock 10,000 kg at 3.00.
- Step 6: Dr 2150 GRNI 12,000 / Dr 1300 Input VAT 1,800 / Cr 2100 Accounts Payable 13,800. GRNI for the order is back to 0.
- Step 7: Dr 2100 Accounts Payable 20,700 / Cr 1120 Bank 20,700, then 13,800 / 13,800.
Where to read it: the order's Accounting section lists all six journals; each goods receipt shows its own entry and its Bill Matches; each bill shows its GRN Matches, VAT, payments and balance.
Statuses: request draft → pending → approved → converted; PO draft → approved → partially_received → received; GRN draft → posted (twice); bills draft → unpaid → paid.
Audit trail: Created purchase request, Approved purchase request, Created purchase order, Approved purchase order, Created goods receipt, Posted goods receipt, Created supplier bill, Approved supplier bill, Recorded supplier payment — all visible in the order's Activity section.
Common errors: receiving more than the order's outstanding quantity (refused with the remaining figure); a bill for received goods entered as a direct line (goods expensed twice, and the bill does not appear on the order); a bill dated in a finalized VAT period; a payment larger than the balance; a cash account chosen for a bank-only supplier.
Related screens: SUP-002, INV-PR-002, INV-PR-003, INV-PO-002, INV-PO-003, INV-GRN-002, INV-GRN-003, FIN-AP-002, FIN-AP-003, FIN-AP-005, SUP-004.

### WF-003 Customer → Invoice → Receipt

Purpose: invoice a customer and record the money received.
Roles involved: Account Assistant (invoice), Finance Manager (approve, receipt).
Prerequisites: customer CUS-021 with accepted payment types; project; open VAT period.
Navigation: Finance → Accounts Receivable → + Add Customer Invoice (or Customer → Invoices, or Project → Customer Invoices); Invoice (FIN-AR-003) → Approve & Post; Invoice → Record Receipt.
Steps and example input:
1. Invoice INV-2026-0031: customer Al Noor Development Co., project Riyadh Commercial Tower, date 27-Sep-2026, VAT 15%, line "Progress claim 3", 1 × 2,000.00. Save. The invoice workspace opens: *Draft, not posted*, Outstanding SAR 2,300.00, Accounting *Not posted yet*, local e-invoice *No local record yet*.
2. Approve & Post. The header now reads *Awaiting receipt*; the Accounting section shows the journal and View Journal; the Local e-Invoice Record section shows the local record as pending, not verified live.
3. Record Receipt: 1,000.00 into 1120 Bank Account, Bank Transfer. Back on the invoice: *Partly received*, Received 1,000.00, Outstanding 1,300.00, the receipt listed with its journal.
4. Record Receipt: 1,300.00. The invoice reads *Received in full*; Record Receipt disappears.
Expected result: step 2 posts Dr 1200 Accounts Receivable 2,300 / Cr 4100 Project Revenue 2,000 / Cr 2210 Output VAT 300, one output VAT row and a local e-invoice record (pending, not verified live); steps 3 and 4 post Dr 1120 Bank / Cr 1200 Accounts Receivable for 1,000 and 1,300. The Customer workspace (CUS-004 → Invoices, Receipts & Balance, Ageing) and the Project workspace (MST-PRJ-003 → Customer Invoices) show the same stored figures.
Statuses: draft → unpaid → partially_paid → paid.
Audit trail: Created customer invoice, Approved customer invoice, Recorded customer receipt.
Common errors: bank receipt for a cash-only customer; receipt larger than the outstanding balance; invoice dated in a finalized period; the same receipt submitted twice (recognised, nothing added).
Related screens: CUS-002, FIN-AR-002, FIN-AR-003, FIN-AR-005, CUS-004, MST-PRJ-003.

### WF-004 Manual Journal → General Ledger

Purpose: record an entry that no document creates (bank charges, accruals).
Roles involved: Finance Manager.
Prerequisites: active accounts; open VAT period if a VAT account is used.
Navigation: Finance → Journal Entries → + Add Journal Entry; Journal → Post to Ledger; Finance → General Ledger.
Steps: date 27-Sep-2026, source Manual, description "Bank charges September", lines 5200 Material Expense Dr 100.00 and 1120 Bank Account Cr 100.00. Save. Post to Ledger. Open the General Ledger filtered on 1120.
Expected result: the journal is posted, the ledger shows the line with the running balance, the P&L for September shows the 100.
Statuses: draft → posted.
Audit trail: Created journal entry, Posted journal entry.
Common errors: unbalanced lines; inactive account; posting twice (refused); trying to edit after posting (refused).
Related screens: FIN-JE-002, FIN-JE-003, FIN-GL-001.

### WF-005 VAT Period Review and Finalize

Purpose: check the quarter's VAT figures and seal the period before filing.
Roles involved: Finance Manager (company-level role).
Prerequisites: all bills and invoices of the quarter approved; draft documents reviewed.
Navigation: Finance → VAT Management → View (period) → Recalculate → Finalize Period; Reports → Accounting Reports → VAT Report.
Steps: open the quarter; compare the Draft Output VAT and Draft Input VAT cards with the unapproved documents; approve or delete the drafts; click Recalculate; check the VAT Report; click Finalize Period.
Expected result: the period status becomes finalized; its totals are frozen; any later VAT-bearing document dated inside it is refused with the period name.
Statuses: draft → finalized.
Audit trail: Recalculated VAT period, Finalized VAT period.
Common errors: finalizing while drafts are still open; trying to reopen a bill dated in the sealed period (refused; use a new document in the open period).
Related screens: FIN-VAT-001, FIN-VAT-002, FIN-REP-006.

### WF-006 Inventory Transfer between Warehouses

Purpose: move stock from one warehouse to another.
Roles involved: Warehouse Incharge (dispatch), a user with Stock Transfers — receive (receive; today the Super Admin).
Navigation: Inventory → Stock Transfers → + Add Stock Transfer; Transfer → Dispatch Transfer; Transfer → Receive Transfer.
Steps: from Riyadh Site Warehouse to Jeddah Site Warehouse, 2 × Reinforcement Steel 16mm. Save. Dispatch. Receive.
Expected result: stock leaves the source at its average cost, then enters the destination at that cost; the ledger shows transfer_out and transfer_in rows; no accounting entry.
Statuses: draft → dispatched → received.
Audit trail: Created stock transfer, Dispatched stock transfer, Received stock transfer.
Common errors: insufficient stock at dispatch; receiving without the receive right.
Related screens: INV-TRF-002, INV-TRF-003, INV-LED-001.

### WF-007 Stock Issue to a Project

Purpose: charge materials to a project.
Roles involved: Warehouse Incharge.
Navigation: Inventory → Stock Issues → + Add Stock Issue; Issue → Post Issue.
Steps: from Riyadh Site Warehouse, issue to Riyadh Commercial Tower / Riyadh Tower - Main Site, 3 × Reinforcement Steel 16mm. Save. Post Issue.
Expected result: stock 10 → 7; Dr 5200 Material Expense 300 / Cr 1400 Inventory Asset 300 tagged with the project and site; the Project Cost Report and Project Material Consumption show 300.
Statuses: draft → posted.
Audit trail: Created stock issue, Posted stock issue.
Common errors: quantity above stock (whole issue refused); issue posted from the wrong warehouse.
Related screens: INV-ISS-002, INV-ISS-003, FIN-REP-007, INV-REP-004.

### WF-008 Payroll Run

Purpose: calculate a month's salaries and approve them.
Status: AVAILABLE (calculation and approval; accounting posting and payslips continue in WF-021).
Roles involved: HR Manager (create, process), Finance Manager (approve).
Prerequisites: active salary structures; approved overtime for the month; for the posting that follows approval, the Payroll posting rule configured (WF-021).
Navigation: HR Registers & Approvals → Payroll → + Create Payroll Run; Run → Process Payroll; Run → Approve Payroll.
Steps: September 2026, period 01-Sep to 30-Sep, all branches. Save. Process Payroll. Review the employee rows (basic, allowances, overtime, deductions, net; present / leave days are informational). Approve Payroll.
Expected result: the run holds one row per employee with gross, deductions and net; approval locks the run (no edit, reprocess or delete) and immediately attempts the accounting posting (WF-021); the employee's Payroll section and Payroll History tab show the row with its accounting state and Payslip link.
Statuses: draft → processed → approved; the accounting state is shown separately.
Audit trail: Created payroll run, Processed payroll run, Approved payroll run.
Not done by the system: bank / WPS file, salary payment, GOSI, loans, unpaid-leave or attendance-based deductions, multi-step payroll approval.
Related screens: HR-PAY-002, HR-PAY-003, HR-PAY-005, HR-SAL-001, HR-EMP-003, HR-EMP-004.

### WF-009 Leave Request lifecycle

Purpose: request, approve or reject leave.
Roles involved: HR Manager.
Navigation: HR Registers & Approvals → Leaves → + Add Leave (or Employee Workspace → Leaves tab); Leave → Approve / Reject Request.
Steps: Ahmed Hassan, Annual Leave, 05-Oct-2026 to 09-Oct-2026 (5 days), reason "Family visit". Save (pending). Approve.
Expected result: approved leave; the employee's annual balance shows 5 used.
Statuses: pending → approved or rejected (with reason).
Audit trail: Created leave request, Approved leave request / Rejected leave request.
Common errors: end date before start date; approving without the approve right.
Related screens: HR-LV-002, HR-LV-003, HR-EMP-004.

### WF-010 Supplier F04 GRNI accounting flow

Purpose: understand the accounting behind receiving goods and matching the supplier's invoice, so that a purchase is never counted twice.
Roles involved: Warehouse Incharge, Finance Manager.
The flow in user language:
1. **Goods receipt confirms goods were received.** Posting it puts the goods into stock and records that the company owes for them, but not yet to a specific invoice: Dr Inventory / Cr Goods Received Not Invoiced (GRNI). No VAT, no supplier balance yet.
2. **The supplier bill matched to the receipt** turns that into a real payable: Dr GRNI / Dr Input VAT / Cr Accounts Payable. The supplier's balance and the VAT return change now, once.
3. **Payment** clears the payable: Dr Accounts Payable / Cr Cash or Bank.
4. A **direct or service bill** with no receipt posts Dr Expense / Dr Input VAT / Cr Accounts Payable.
Rules the system enforces: a receipt line can be invoiced only up to its accepted quantity, across one or many bills; two bills cannot invoice the same quantity; a price difference between the invoice and the receipt goes to the line's expense account, never into inventory; reopening a bill gives the quantity back to the receipt.
You never type these journals yourself. Do not edit posted journals; correct with Reopen or a new document.
How it looks on screen (PO-2026-0012, 10,000 kg at 3.00): after GRN-2026-0008 (6,000 kg) is posted, the order's Billing & GRN Matching section shows Ordered 10000 · Received 6000 · Still to receive 4000 · Invoiced 0 · **Received but not invoiced 6000** — that last figure is the GRNI accrual of SAR 18,000 on account 2150. The receipt's header reads *Received but not invoiced*. When GST-INV-1045 is approved for those 6,000 kg, Invoiced becomes 6000, Received but not invoiced 0, the receipt reads *Invoiced*, the bill's GRN Matches section shows the match as *Invoiced (bill approved)* and the order's Accounting section lists both journals. Received but not invoiced across all orders is what account 2150 holds.
Related screens: INV-PO-003, INV-GRN-003, FIN-AP-002, FIN-AP-003, FIN-AP-005, SUP-004.

### WF-011 Purchase Request → Purchase Order

Purpose: let a site ask for materials and let purchasing turn the request into an order.
Roles involved: requester, configured required PR approvers, Purchase Manager (order).
Navigation: Inventory → Purchase Requests → + Add Purchase Request; Request → Approvals → Submit; each required approver → My Approvals → document review and Approve step; approved Request → Create Purchase Order.
Steps: request PR-2026-0010 for Riyadh Commercial Tower, priority high, 10,000 kg × Reinforcement Steel 16mm, estimated 3.00 per kg. Save, then submit a valid workflow. All required approvers decide in order (WF-017). Create Purchase Order (lines copied), choose Gulf Steel Trading, Save, Approve Order. The PO's own approval is unchanged and not integrated into F08 yet.
What you see afterwards: the request page (INV-PR-003) reads *Fully ordered*, its Requested Items show Ordered so far 10000 / Still to order 0 and its Purchase Orders section lists PO-2026-0012 with the received quantity as deliveries are posted; the order page (INV-PO-003) shows the request under Source Purchase Request with a link back.
Statuses: request draft → pending → approved → converted; order draft → approved.
Audit trail: Created purchase request, Approved purchase request, Created purchase order (the request's Activity section and the order's Activity section both show them).
Related screens: INV-PR-002, INV-PR-003, INV-PO-002, INV-PO-003.

### WF-012 Correct an approved bill or invoice (Reopen)

Purpose: fix a wrong approved document without editing posted accounting.
Roles involved: Super Admin.
Prerequisites: the bill or invoice is unpaid with no payments or receipts; its VAT period is still open; for an invoice, no e-invoice has been stamped or submitted to ZATCA (otherwise a credit note is required, which Seera does not issue yet).
Navigation: Bill or Invoice Details → Reopen for Correction → enter the reason.
Expected result: a reversing journal is posted (the original stays), the VAT row is withdrawn, matched receipt quantities are released, the document returns to draft with the reason in its notes. For a runtime Supplier Bill, its old approval remains historical; correct it and explicitly submit a NEW attempt before posting. Customer Invoices and unenrolled legacy bills retain their existing approval path.
Audit trail: Reopened supplier bill / Reopened customer invoice with the reason.
Common errors: reopening a paid bill (refused: reverse the payment first, which is not yet possible in a screen); reopening inside a finalized period (refused).
Related screens: FIN-AP-003, FIN-AR-003.

### WF-013 Stock Adjustment after a physical count

Purpose: correct the on-hand quantity after counting.
Roles involved: Warehouse Incharge (create), Inventory Manager (approve, post).
Navigation: Inventory → Stock Adjustments → + Add Stock Adjustment; Adjustment → Approve → Post Adjustment.
Steps: Riyadh Site Warehouse, Reinforcement Steel 16mm, counted 6 (system 7), reason "Damaged bar scrapped". Save. Approve. Post Adjustment.
Expected result: on hand 7 → 6; Dr 5600 Inventory Adjustment Expense 100 / Cr 1400 Inventory Asset 100.
Statuses: draft → approved → posted.
Related screens: INV-ADJ-002, INV-ADJ-003.

### WF-014 Marketing Lead → Visit → Customer

Purpose: follow a prospect until it becomes a customer.
Roles involved: Marketing Manager.
Navigation: Marketing → Leads & Visits → + New Lead; Lead → Record Visit; Lead → Convert to Customer.
Steps: lead "Al Noor Development Co.", assigned to Noura Al-Harbi, next follow-up 05-Oct-2026. Record a visit (person met Khalid Al-Otaibi, outcome "Quotation requested"). When won, click Convert to Customer.
Expected result: the customer record is created once and linked to the lead; the Customer Workspace opens for contacts and notes.
Related screens: MKT-002, MKT-003, CUS-004.

### WF-015 End of Service settlement

Purpose: calculate and approve an employee's end-of-service benefit.
Roles involved: HR Manager.
Navigation: HR Registers & Approvals → End of Service → + Add EOSB Record; Record → Approve.
Steps: Ahmed Hassan, termination 30-Sep-2026, reason resignation, service years calculated, final wage 8,500. Save (the gratuity is calculated by the labour-law bands; manual override possible). Review the calculation table. Approve.
Expected result: an approved settlement figure. No accounting entry is created; Finance records the payment outside the system for now.
Statuses: draft → approved.
Related screens: HR-EOS-002, HR-EOS-003.

### WF-016 Project operational context

1. Create or open **Al Noor Development Co.** in Customers. Create **Riyadh Commercial Tower** in Projects (MST-PRJ-002), choosing that customer, manager, dates and master budget.
2. Open Project View (MST-PRJ-003), then Sites / Locations → Add Location. Save **Riyadh Tower - Main Site** and use Save & Close to return to the same Project → Sites. Geofence settings are stored, not a live attendance check.
3. In Warehouses (MST-WH-002), assign **Riyadh Site Warehouse** to the Project and Site. On the employee's Employment section (HR-EMP-004), assign the same current Project/Site. Return to Project → Warehouses or Project Team to read the resulting links. No new assignment engine exists.
4. Link **Gulf Steel Trading** to the Project from Supplier Manage. Create a Purchase Request for **Reinforcement Steel 16mm**, then **PO-2026-0012** through the existing Inventory workflow. Project → Purchase Requests / Project Purchases shows only this project's authorized records. Open the PO for lines, partial receiving and F04 billing context (WF-002/WF-010/WF-011).
5. Receive **GRN-2026-0008** into Riyadh Site Warehouse and explicitly Post Stock on its existing screen. Project → Goods Receipts shows stock/invoicing state; receipt is not material consumption.
6. Create and post a Stock Issue to the Project/Site when materials are consumed (WF-007). Project → Material Used shows the posted issue ledger value and per-item/unit quantity. The accounting posting, when present, appears in Project → Financial / Cost Summary through the existing report logic; do not add Material Used to posted cost again.
7. Create **INV-2026-0031** for this Project in Accounts Receivable. Approval and Record Receipt stay explicit authorized actions (WF-003). Project → Customer Invoices / Customer Receipts shows the resulting records and outstanding amounts. Back to origin on Invoice View returns to Project context.
8. Review Project → Financial / Cost Summary, then Open Project Cost Report for the same Project. This is current operational context, not a full project management engine.
9. Open the Site (MST-SITE-003) for the narrower location context: Staff, Warehouses, PR/PO/GRN, posted material issues, Site Expenses, recorded Attendance and Activity. Tabs depend on their own permissions. Choose Manage for Site configuration only; Save & Close returns to Project → Sites when opened there.
10. Site → Expenses → Add Site Expense locks that Site/Project and reuses WF-018. Draft save, Submit and correction retain a safe return link. View never approves, posts or changes stock; GPS attendance and offline sync are not supplied.

Permissions are independent at every step. A project/site-scoped operator sees only rows permitted by the existing global scopes; the same scope feeds panel totals. Read-only pages do not post, approve, receive stock or process payroll.

Phase B expense integration is available: see WF-018; budget lines / BOQ and Budget vs Actual: see WF-023. Pending: labour costing beyond the ledger payroll lines (payroll reaches project cost through the Payroll → GL posting, WF-021), equipment cost and a future operational site dashboard. No live ZATCA clearance is introduced. Runtime supports PR, Site Expenses and Supplier Bills; other module rollouts remain pending.

### WF-017 Purchase Request runtime approval

Status: AVAILABLE for explicitly enrolled PRs only. Roles: requester/editor and configured approvers; no named-person or reporting-parent inference.

1. Administrator configures required ordered role/user steps (ROL-008/009/010), without amount limits or automatic posting. Verify required role holders have current PR view/approve, optionally reject, and the document's project/site/warehouse scope.
2. Requester saves PR-2026-0010 (INV-PR-002), then opens **Approvals → Submit for approval** (APR-002). Choose the intended workflow explicitly. Submission validates the entire chain atomically.
3. First approver opens **My Approvals** (APR-001), reviews the request and items, then **Approve step**. Only the next required step unlocks. One approval does not complete a multi-step request.
4. After ALL required steps approve, PR is approved and purchasing may create a PO. Approval creates no journal, VAT or stock movement.
5. If any required actor rejects, enter a reason. All later steps stop. Requester/editor corrects the PR, saves, and explicitly **Resubmit for approval**. Attempt 2 is new; attempt 1 remains rejected with original comments and configuration.

History permission is separate from decision permissions. Requests with runtime history cannot be deleted; pending/approved documents cannot be edited. Exact same-action/comment retries are safe, while conflicting decisions are refused. The audit contains Approval requested, Step approved, Rejected, Fully approved and Resubmitted. There is no parallel routing, delegation, amount-threshold routing or automatic escalation/notification job in this release.

Legacy documents are labelled and not auto-enrolled; historical decisions are not reconstructed. PO, Customer Invoice, Leave and Payroll retain their existing behavior and are NOT part of F08 runtime yet.

---

### WF-018 Site Expense lifecycle

Fictional example: Ahmed Hassan (linked user/employee) opens Site Expenses and selects Riyadh Commercial Tower → Riyadh Tower - Main Site → Fuel. Enter **SAR 1,000 before VAT**, attach a receipt and, for this VAT-15% category example, select VAT applicable: Yes. Server calculates VAT 150 and total 1,150. Choose Cash and its permitted account. Other categories can be Non-VAT; this is not a universal tax rate.

1. Save draft; review the receipt and description on EXP-SE-003.
2. Submit the configured Expense Submitted workflow. Example configured required slots: Site Supervisor → Project Manager → Finance Manager. Names/order come from configuration, not hardcoded people.
3. Each reviewer opens My Approvals and reviews the source before deciding. One rejection stops the attempt; explain, correct and resubmit to a new attempt. All required approvals are necessary.
4. Final approval commits, then accounting is attempted. With Auto Post enabled, Dr Fuel expense 1,000, Dr Input VAT 150, Cr Cash 1,150. If mapping fails, approval remains and Finance retries; review-mode journals require separate posting.
5. Project → Site Expenses shows status. Posted Project Cost increases by **1,000**, not 1,150, using the existing expense-account ledger calculation.

Supplier Credit variation: choose Gulf Steel Trading and Supplier Credit. Approval creates one **draft direct Supplier Bill**, not an expense journal. Finance separately submits that bill for its own required approvals (WF-019). The Site Expense page displays the linked bill's approval/financial state, with View Bill and a review/submit link where permitted. Expense approval does not approve the payable. Project Cost increases by 1,000 **once**, through the posted bill journal. AP payment remains the existing Supplier Payment process; no second expense AP posting is made.

Employee-paid variation: select Employee Reimbursement. Final accounting credits reimbursement payable, not Cash/Bank. Finance later records one full reimbursement from permitted Cash/Bank; that clears liability without increasing Project Cost again. A duplicate settlement request reuses the original result.

See [Site Expenses](#site-expenses). Project Phase B remains partial beyond this expense integration; WF-017 continues to identify PR runtime approval.

### WF-019 Supplier Bill Approval and Payment

Training example: Gulf Steel Trading bills the Riyadh Commercial Tower for SAR 1,000 of services plus SAR 150 VAT. The Account Assistant creates the draft; independently configured Purchase and Finance reviewers approve sequentially.

1. Configure Supplier Bill / Bill Submitted / Create Accounting Entry, supported scope, blank amount limits and both reviewers as required steps. Give each reviewer Accounts Payable view + approve/reject and the correct project/site scope. Do not configure the creator/submitting editor/last editor as the only eligible reviewer.
2. Open FIN-AP-002, enter supplier, date, project/site and lines, then Save. For received materials choose the relevant GRN line; do not expense the same received goods again. Saving does not submit, post or pay.
3. At FIN-AP-003 → Approval, review and **Submit for Approval**. Missing/unsupported workflows block submission without losing the draft. Existing legacy drafts join runtime only through this explicit action; historical paid/posted bills gain no invented decisions.
4. The first reviewer opens APR-001 → Supplier Bills → the bill, reviews it and approves. Only the next required step unlocks. Pending lines, dimensions, VAT and matches cannot be edited. Reserved GRN quantities remain uninvoiced until the accounting transaction.
5. The final required approval commits history and triggers the single existing bill posting path. Direct/service: existing expense + input VAT + AP; matched: GRNI + input VAT + any price variance + AP; mixed lines reuse both existing calculations. No F04 formula is replaced.
6. If posting fails, approval remains complete; Finance sees Approved—Posting Pending and a safe error. Correct permitted accounting configuration and use **Retry Posting** (post + retry rights). Exact retries cannot duplicate journal, AP, VAT or GRN consumption. If a review journal already exists, use Journal Entries → Post to Ledger; retry does not force-post or recreate it.
7. Only an actually posted, unpaid/partially paid bill permits FIN-AP-005 → Record Payment. Pay SAR 1,150 from the configured accepted Cash/Bank account; the existing settlement retry key prevents duplicate payment. Supplier, Project and PO context panels show the bill state without approving it from profile Save.
8. Reject with a reason when incorrect. The draft, bill number, reservation and old history stay. Correct an editable rejected bill and explicitly Resubmit; a NEW attempt must receive all approvals. Approved Site Expense source values cannot be edited independently.
9. Super Admin may Reopen an actually posted unpaid bill with no payments, subject to existing open-VAT-period/reversal rules. Financial reversal and released quantities do not erase the old approved attempt. Correction requires a NEW approval; the old approval cannot repost changed values.

Source-linked credit variation: WF-018 approves operational expenditure → exactly one draft Supplier Bill → steps 3–7 above authorize the payable separately. The expense has no second AP journal; project cost comes from the posted bill only. Original expense approval history never changes.

Audit: runtime instances/steps are authoritative. Activity also records submission, each approved step, rejection, final completion, posting completed/failed/retried and Reopen. ALL configured required steps must approve. Parallel groups, amount thresholds, delegation, automatic reporting-parent expansion and escalation/notification jobs remain unsupported. PO, Customer Invoice, Leave and Payroll runtime remain unimplemented.

### WF-020 Mobile Attendance: location-validated Check In and Check Out

Purpose: let an employee record their own attendance from a phone, validated against their site's location, with HR reading the result.
Roles involved: Employee with a linked login, Mobile Access and Attendance — mobile (Site In-Charge, Mechanic, Operator, Site Worker); HR Manager (register, corrections); Site supervisor (Site workspace).
Prerequisites: the employee record is linked to the login (employees.user_id) and active; a current project and site assignment; the site is active with coordinates, radius and the geofence flags set (MST-SITE-004); a phone browser over HTTPS with location services on.
Navigation: HR Registers & Approvals → Attendance → **Mobile Attendance** (or `https://seera.tech-brit.co.uk/admin/hr/attendance/mobile`).
Steps and example input:
1. Ahmed Hassan (EMP-0042, Riyadh Tower - Main Site, radius 300 m, geofence enabled, inside only) opens Mobile Attendance at 07:04 and taps **Check in**. The phone asks for location; the page shows "Getting your location…".
2. The server computes 42 m from the site pin, accuracy 9 m: *Inside site*. Ahmed taps **Confirm check-in**. The record is created: date today, check-in 07:04 (server time), shift Day Shift (07:00, grace 10) → *present*, source GPS / Mobile, geofence Inside, evidence stored.
3. At 16:08 Ahmed taps **Check out** from the site gate (120 m, inside) and confirms. Check-out 16:08 is recorded with its own position.
4. A colleague who tries to check in from 1,000 m away on an inside-only site is blocked: "You are 1,000 m from the site; the allowed radius is 300 m"; the attempt is logged and nothing is recorded.
5. HR opens the Attendance register or the employee's page: both rows show *GPS / Mobile · Inside · 42 m*. A manual entry HR types for another employee shows *Manual*.
Expected result: one attendance row per employee per day; late minutes only from the shift start plus grace; overtime untouched (separate Overtime register); Activity shows "Mobile check-in" and "Mobile check-out" (and "Blocked mobile check-in" for refused attempts).
Statuses: not checked in → checked in (open) → checked in and out. A manual HR record for the day leaves no mobile action.
Audit trail: Mobile check-in, Mobile check-out, Blocked mobile check-in / check-out, Corrected GPS attendance record.
Common errors: location permission refused; location timed out; accuracy worse than 2,000 m; outside the radius on an inside-only site; site without coordinates; account not linked, inactive, without Mobile Access or without the Attendance mobile permission; already checked in / already checked out.
Privacy: position captured only at check-in and check-out; no tracking in between.
Related screens: HR-ATT-004, HR-ATT-001, HR-ATT-003, HR-EMP-003, MST-SITE-003, MST-SITE-004, USR-003.

### WF-021 Payroll → Accounting posting and payslip

Purpose: turn an approved payroll run into one balanced salary journal (Dr salary expense per employee, Cr payroll payable, Cr deductions) and give each employee a payslip.
Status: AVAILABLE (Payroll → GL, Phase 1: expense and payable only; bank / WPS file, salary payment, GOSI, loans and proration NOT YET OPERATIONAL).
Roles involved: HR Manager (create, process), Finance Manager (approve; post, retry, reverse), any Payroll viewer (payslip).
Prerequisites: FIN-PR-004 rule *Payroll / Payroll Approved* active with a salary expense Debit Account, a payroll payable Credit Account and, when any employee has deductions, a Deduction Liability Account; every employee's project has one active project cost center (5100 Salary Expense requires one); active salary structures; approved overtime for the month.
Navigation: HR Registers & Approvals → Payroll → + Create Payroll Run → Process Payroll → Approve Payroll; Run → Accounting → Post to Accounting / Retry Posting; Run → Reverse Posting; Run → employee row → Payslip; Finance → Journal Entries → the journal.
Steps: September 2026, project Riyadh Commercial Tower. Ahmed Hassan: basic 6,500, housing 1,500, transport 500, fixed deduction 300 → gross 8,500, net 8,200. Khalid Al-Otaibi: basic 9,000, approved overtime 200 → gross 9,200, net 9,200. Process Payroll, review the rows, Approve Payroll.
Expected result: the run shows *Approved* and *Posted to accounting* with journal JV-2026-…: Dr 5100 Salary Expense 8,500.00 (Ahmed, project Riyadh Commercial Tower, cost center CC-RCT) · Dr 5100 Salary Expense 9,200.00 (Khalid) · Cr 2300 Salary Payable 17,400.00 · Cr 2320 Payroll Deductions Payable 300.00; posting date 30-Sep-2026; no VAT line. The Project Cost Report for September shows 17,700.00 of payroll cost on the project. Each employee row opens its payslip; Employee View → Payroll shows the row with *Posted to accounting* and the Payslip link.
Review mode: with Auto Post off the journal is a draft and the run shows *Approved — accounting review required* until Finance posts it (FIN-JE-003).
Posting failure: the run stays *Approved* with *Approved — posting failed* and the reason (for example "Payroll deductions of SAR 300.00 have no accounting account configured"). Finance corrects the rule and clicks Retry Posting; repeated Post / Retry never creates a second journal.
Reverse: Reverse Posting with a reason posts the opposite journal dated today; the run shows *Accounting reversed*; original journal, rows and payslips stay in history; the project cost report no longer counts the run.
Statuses: run draft → processed → approved; accounting Not posted → Posted to accounting (or Approved — accounting review required / Approved — posting failed) → Accounting reversed.
Audit trail: Created payroll run, Processed payroll run, Approved payroll run, Payroll accounting entry created, Payroll accounting pending, Reversed payroll accounting / Payroll accounting reversed.
Common errors: approving a draft (process first); posting a draft or processed run; missing rule or accounts; deductions without a deduction account; employee project without a cost center; editing, reprocessing or deleting an approved run; editing or cancelling the payroll journal from Accounting; a second reversal with a different reason; opening a payslip with HR — view only or for an employee outside your scope.
Related screens: HR-PAY-002, HR-PAY-003, HR-PAY-005, FIN-PR-004, FIN-JE-003, FIN-REP-007, HR-EMP-003.

### WF-022 Salary Payment and Bank Export

Purpose: pay the net salaries of a posted payroll run from a bank or cash account (Dr payroll payable, Cr bank / cash) and give the bank a transfer list built from the stored payroll rows.
Status: AVAILABLE (one full payment per run; generic bank transfer CSV). NOT YET OPERATIONAL: official Saudi WPS / Mudad file, partial salary payment, GOSI.
Roles involved: Finance Manager (Payroll — post **and** Accounts Payable — process to record the payment; plus Payroll — approve to reverse it), HR Manager / Finance user with Payroll — export (bank transfer file).
Prerequisites: WF-021 completed — the run is approved and *Posted to accounting* (a review-mode draft journal is not enough); the user sees every employee of the run (company scope, or a project-scoped user whose project covers all of them); for the bank file: every bank-transfer employee has a bank name and a valid IBAN on the employee record (HR-EMP-004).
Navigation: HR Registers & Approvals → Payroll → run → **Bank Export** → Generate bank transfer file → Download; run → **Salary Payment** → Record Salary Payment; run → Salary Payment → Reverse Salary Payment; Finance → Journal Entries → the payment journal.
Steps: September 2026 run PR-202609-01, posted, payable 17,200.00 (Ahmed Hassan 8,200.00 by bank transfer, Khalid Al-Otaibi 9,000.00 in cash). 1. Bank Export shows 2 employees · 1 bank transfer · 1 cash · Ready. Generate → `payroll-bank-transfer-PR-202609-01-v1.csv` with one row: September 2026, PR-202609-01, EMP-001, Ahmed Hassan, Bank Transfer, Al Rajhi Bank, SA03…7519, 8200.00, PR-202609-01/EMP-001. 2. Pay the bank batch and the cash salaries outside Seera. 3. Record Salary Payment: payment date 05-Oct-2026, Pay from 1120 Bank Account, reference BATCH-1 → journal JV-2026-…: Dr 2300 Salary Payable 17,200.00 · Cr 1120 Bank Account 17,200.00. The run shows *Paid*, Remaining 0.00.
Expected result: the payroll payable is cleared exactly once; salary expense, the Project Cost Report and VAT are unchanged; Employee View → Payroll shows *Paid*; the payslip shows the payment state and a masked IBAN; the generated file stays downloadable, byte-identical, and no new version is generated after payment.
Replay / double click: the same request sent again answers "already recorded; nothing was added"; the same key with other details (account, date) or for another run is refused; a second payment on a paid run is refused.
Reverse: Reverse Salary Payment (reason required) posts the opposite journal (Dr bank / cash, Cr payroll payable); the run is unpaid again and may be paid again; the original settlement and its journal stay in history. Only after that can Reverse Posting (WF-021) undo the payroll posting.
Statuses: salary payment Not paid → Paid → (reversal) Not paid; run status and accounting state do not change.
Audit trail: Bank export generated, Bank export downloaded, Recorded salary payment / Salary payment recorded, Reversed salary payment / Salary payment reversed.
Common errors: run not posted or review draft; already paid; account not an active Cash / Bank account; payment date in the future; employees outside your scope (whole-run authorization); incomplete bank details listed by employee code and name; Reverse Posting refused while a salary payment is recorded.
Related screens: HR-PAY-003, HR-PAY-005, HR-EMP-003, HR-EMP-004, FIN-JE-003, FIN-COA-001.

### WF-023 Project Budget / BOQ and Budget vs Actual

Purpose: plan a project's cost as BOQ lines in versions, set the current budget, and compare Budget, Committed and Actual cost from the posted ledger.
Status: AVAILABLE (Phase 1). Equipment actuals come from posted fuel / maintenance cost (WF-024). NOT YET OPERATIONAL: budget multi-step approval, scheduling / milestones.
Roles involved: Project Manager (Projects — edit for the draft and its lines; Projects — approve for Set as Current / Create Revision), Finance Manager (Financial Reports — view for actual and committed; Projects — export for the CSV).
Prerequisites: the project with its sites (MST-PRJ-003); items for material lines; active expense accounts; posted operations (Stock Issues, Site Expenses, Supplier Bills, Payroll → GL) for actuals; approved POs for commitments.
Navigation: Master Setup → Projects → View → Budget / BOQ → Create Detailed Budget → Add Line … → Set as Current Budget; Budget vs Actual; Create Revision; Export CSV.
Steps: **Riyadh Commercial Tower** (master budget SAR 12,500,000). 1. Budget / BOQ → Create Detailed Budget → draft PRJ-RCT-01-B01. 2. Add lines: MAT-001 Materials "Reinforcement steel 16mm", site Riyadh Tower - Main Site, item Reinforcement Steel 16mm, 100 t × 2,850.00 = 285,000.00, account 5200 Material Expense; LAB-001 Labour "Site labour", lump sum 180,000.00, account 5100 Salary Expense; FUEL-001 Site Expenses "Generator fuel", 500 × 120.00 = 60,000.00, account 5300 Fuel Expense; EQP-001 Equipment "Crane hire", lump sum 90,000.00, no account. 3. Set as Current Budget → B01 is current, total SAR 615,000.00; the profile master budget is unchanged. 4. Operations run as usual: PO-2026-0012 for 100 t steel is approved and 40 t received → Committed 171,000.00 on MAT-001; a Stock Issue of 30 t is posted → Actual 85,500.00; the September payroll is posted → Actual 185,000.00 on LAB-001; fuel site expenses of 42,000.00 are posted. 5. Budget vs Actual: MAT-001 Budget 285,000 · Committed 171,000 · Actual 85,500 · Remaining 199,500 · Variance 28,500 · Within budget; LAB-001 Actual 185,000 · Remaining −5,000 · **Over budget**; FUEL-001 Remaining 18,000; EQP-001 "No account mapped" with the equipment note; total actual equals the Project Cost Report. 6. Create Revision → draft B02 with the same lines; raise LAB-001 to 200,000.00; Set as Current → B02 current, B01 superseded and still readable.
Expected result: one current version per project; the posted cost history is untouched; no journal, bill, stock movement or payroll change was created by any budget action; the Project View header and Financial / Cost Summary show the detailed current budget, committed and remaining next to the master budget.
Statuses: draft → current → superseded; a discarded draft stays listed read-only.
Audit trail: Created project budget, Added budget line, Edited budget line, Removed budget line, Set current project budget, Created budget revision, Discarded draft project budget.
Common errors: site not part of this project; inactive or unknown item; account not an active expense account; account already mapped to another cost code in the version; neither quantity × rate nor a lump sum; finalizing an empty draft; editing a current or superseded version; a second draft while one is open; project outside your scope (not found); Export without Financial Reports view.
Related screens: MST-PRJ-006, MST-PRJ-007, MST-PRJ-003, MST-PRJ-004, FIN-REP-007, INV-PO-003, EXP-SE-003, HR-PAY-003.

### WF-024 Equipment: register → assign → fuel / maintenance → Finance posting → project cost

Purpose: keep every machine and vehicle on the right project with its operator, record what it consumes and what it costs, and let Finance post that cost into the project ledger once.
Status: AVAILABLE (Phase 1). NOT YET OPERATIONAL: live GPS / routes / speed / idle, utilization analytics, depreciation.
Roles involved: Site In-Charge (Equipment create / edit / process: asset, assignment, fuel, maintenance, documents), Finance Manager (Equipment post; Financial Reports view), Project Manager (project / site panels).
Prerequisites: Expense Categories "Fuel" and "Equipment Maintenance" with active expense accounts (MST-EXP); the project with its sites and, if the account requires it, one project cost center; an active supplier for supplier-credit records.
Navigation: Operations → Equipment & Vehicles → + Add Equipment / Vehicle → View → Current Assignment → Assign; View → Fuel → Record Fuel; View → Maintenance → Record Maintenance → Complete; Finance: View → Post to accounting / Create supplier bill; Project View → Equipment; Budget / BOQ → Budget vs Actual.
Steps: 1. Register **EXC-001 Excavator CAT 320** (equipment, hour meter 1,000.0 h, insurance expiry 15-Jan-2027). 2. Assign it to **Riyadh Commercial Tower / Riyadh Tower - Main Site**, operator Saeed, from 01-Oct-2026, meter 1,010.0 h. 3. Record Fuel 03-Oct-2026: 100 litre × 3.50, VAT 15 %, Cash from 1110 Cash in Hand, category Fuel, meter 1,050.0 → FUEL-2026-0001 = SAR 402.50 (350.00 + VAT), *Not posted*. 4. Record Maintenance 04-Oct-2026: repair "Hydraulic hose replacement", Bank 1120, category Equipment Maintenance, "Take out of service" → MNT-2026-0001 open, asset *Under Maintenance*; Complete with final cost 1,200.00 and meter 1,100.0 → asset back to *Assigned*. 5. Finance → Post to accounting on both: JV Dr 5300 Fuel Expense 350.00 · Dr 1300 Input VAT 52.50 · Cr 1110 Cash 402.50; JV Dr 5400 Maintenance Expense 1,200.00 · Cr 1120 Bank 1,200.00 — each carrying project and site. 6. A diesel delivery on credit: Record Fuel with Supplier Credit and the fuel station → Create supplier bill → draft bill FUEL-2026-0002 for Finance (WF-019); the record follows the bill and reads *Posted to accounting* once the bill is posted.
Expected result: Project Cost Report shows 1,550.00 of equipment cost for the project (350 + 1,200, net of VAT; the credit fuel after its bill posts), the project budget's Equipment lines mapped to 5300 / 5400 show the same actuals, Project View → Equipment lists EXC-001 with Main Site, Saeed, meter 1,100.0 h and the posted fuel / maintenance totals for Finance viewers; the asset page shows the journals and the service history.
Statuses: asset Available → Assigned → Under Maintenance → Assigned → (Released) Available; fuel / maintenance accounting Not posted → Posted to accounting (or Supplier bill created — awaiting Finance → Posted to accounting), Posting failed with Retry; maintenance Open → Completed / Cancelled.
Audit trail: Created equipment, Assigned equipment, Recorded fuel, Recorded maintenance, Completed maintenance, Posted fuel cost, Posted maintenance cost, Requested equipment cost bill / Supplier bill created, Corrected equipment meter, Uploaded equipment document, Released equipment.
Common errors: site not of the chosen project; operator not an active employee in scope; project outside your scope; assignment or fuel date in the future; meter lower than the current reading without "Meter correction"; Cash / Bank record without the payment account; Supplier Credit without an active supplier; expense category without an active expense account (Retry after fixing); posting an open or cancelled maintenance record; editing an equipment-sourced bill in Accounting; assigning a retired or out-of-service asset.
Related screens: EQP-001, EQP-002, EQP-003, EQP-004, MST-EXP-001, MST-PRJ-003, MST-PRJ-006, MST-SITE-003, FIN-JE-003, FIN-AP-003, FIN-REP-007.

---

### WF-025 Offline capture and Mobile Sync: attendance and site expenses without a connection

Purpose: let site staff record a GPS check-in / check-out or a site expense when the server cannot be reached, keep it safely on the phone, and have the server validate and record it later exactly as if it had been entered online.
Roles involved: Employee with a linked login, Mobile Access and Attendance — mobile (attendance); any user with Site Expenses — create (expenses); HR Manager and Finance for the records that need attention.
Prerequisites: the Mobile Attendance page or the mobile expense form was opened **once while online** on that phone (this caches the page and the reference data); location services on (attendance); the same account signs in again to sync.
Navigation: Mobile Attendance (HR-ATT-004), Site Expenses → Add on the mobile shortcut, and Main → **Mobile Sync** (MOB-001).
Steps and example input:
1. Ahmed Hassan (EMP-0042) arrives at Riyadh Tower - Main Site at 06:58 with no signal. He opens Mobile Attendance (served from the phone's cache), taps **Check in**; the phone provides a position (accuracy 11 m). The page cannot reach the server, shows *Offline* with an indicative result (42 m, Inside) from the cached site policy and offers **Save check-in on device**. He taps it: the action is saved with a durable identifier, the captured position and the captured time 06:58, and Pending Sync shows *Pending: 1*.
2. At 10:15 Ahmed buys diesel for the generator (SAR 250 + VAT). Still offline, he opens Site Expenses → Add, fills category Fuel, Cash, the cash account, amount 250, takes the receipt photo and taps **Save on device (offline)**. Pending Sync shows *Pending: 2*; the photo stays on the phone.
3. At 16:40 Ahmed taps **Check out** at the gate: offline again, he saves the check-out on the device (Pending: 3).
4. At 17:05 the connection returns. The page syncs automatically (or Ahmed taps **Sync now** on Mobile Sync). The server checks his login, re-derives his employee and site, recomputes 42 m against the site radius, checks the captured time against the window and records the check-in with time **06:58** (captured) and the received time 17:05 kept separately; then the check-out; then the expense as draft **SE-2026-000118** with its receipt. Each item turns *Synced*; the expense shows a link to open and submit it.
5. A colleague, Sara, captured an offline check-in on a day HR had already entered manually: her item turns *Needs attention* ("HR recorded 2026-10-15 manually"). Another item captured at a site she was moved away from before syncing reads "Your site assignment changed"; HR reviews both in the Attendance register. Nothing is recorded twice and nothing is silently re-attached.
Expected result: one attendance row per employee per day (source **Offline GPS / Synchronized**, captured and received times both stored); one draft site expense per captured entry, which then follows the normal approval and accounting flow (WF-018); exact retries never duplicate (same identifier → same outcome); a retry with different details under the same identifier is refused.
Statuses: Pending → Syncing → Synced; or Needs attention (business conflict, stale reference, geofence refusal, clock drift, permission); or Failed (permanent validation refusal such as an impossible time or an invalid receipt).
Audit trail: Offline check-in synchronized, Offline check-out synchronized, Blocked offline check-in / check-out, Created draft (offline sync); each receipt is listed on Mobile Sync with captured time, received time and sync delay.
Common errors: no location fix (attendance cannot be saved offline without one); page never opened online on that phone; signed-in account changed ("Pending records belong to another signed-in account"); session expired ("Sign in to continue syncing"); captured time older than the sync window (72 hours by default) or ahead of the server clock; site assignment changed; already checked in online; category, supplier or payment account no longer available.
Privacy: offline records (position, times, receipt photo) stay in the phone's browser storage for this site until synced, discarded or cleared; nothing is sent anywhere else.
Related screens: MOB-001, HR-ATT-004, HR-ATT-001, HR-ATT-003, EXP-SE-002, EXP-SE-003, USR-003, MST-SITE-004.
### WF-026 ZATCA e-invoice: approve → readiness → XML → stamp → clearance or reporting → immutable record

Purpose: turn an approved customer invoice into a ZATCA e-invoice through the official lifecycle, with a truthful state at every step.
Roles involved: Finance (approve the invoice; ZATCA Invoicing — post / retry / export), Owner or Finance administrator (ZATCA Invoicing — edit for onboarding), Super Admin.
Prerequisites: the solution unit is onboarded for the current environment (FIN-ZAT-003, production CSID); Company Profile seller data complete; customer data complete for standard invoices; the invoice approved with the right type and supply date.
Navigation: Accounts Receivable → invoice → ZATCA E-Invoice section, or Finance → ZATCA E-Invoicing → View.
Steps and example input:
1. Finance approves invoice INV-2026-0042 (standard, customer Riyadh Developers LLC, supply date 2026-10-16, SAR 1,000 + 150 VAT). Approval posts the journal, records the issue time, freezes the seller and buyer snapshot and creates the compliance record **Not generated** with its UUID.
2. Finance opens the record. Readiness is green (seller, buyer, invoice, unit). **Generate & validate XML** builds the UBL document from the frozen data and checks it locally: **Validated locally**; the unsigned XML can be downloaded.
3. **Submit to ZATCA**: Seera takes the next counter value of the unit (ICV 12) and the previous document hash, signs the XML with the unit certificate, builds the QR, locks the invoice (**Stamped**), then calls the clearance API of the configured environment.
4. ZATCA answers 200: the record becomes **Cleared by ZATCA** with the cleared XML and the ZATCA QR stored; the attempt is listed (endpoint, HTTP status, outcome, timing). A simplified invoice follows the same steps through the reporting API and becomes **Reported to ZATCA**.
5. If ZATCA answers 400 with rule errors (for example BR-KSA-10 buyer street missing), the record is **Rejected by ZATCA** with the errors; Finance corrects the customer, uses **Regenerate after correction** (same UUID, new ICV) and submits again.
6. If the request times out after being sent, the record is **Submission outcome unknown**; **Retry** sends the identical document. A "duplicate" answer keeps the record in verification required until the owner checks the FATOORA portal.
Expected result: one compliance record per invoice; a ZATCA state only after a ZATCA response; no journal, VAT row or invoice figure changed by any ZATCA call; the invoice locked once stamped.
Statuses: Not generated → Validated locally (or Local validation failed) → Stamped → Submitted → Cleared / Reported, Rejected, or Submission outcome unknown; Failed for readiness / configuration; Cancelled only by a reopen before any stamp.
Audit trail: ZATCA XML generated and validated locally, ZATCA local validation failed, ZATCA invoice stamped, ZATCA invoice cleared / reported, ZATCA submission rejected / failed / outcome unknown, ZATCA record reset for regeneration; onboarding: Generated ZATCA CSR, Obtained ZATCA compliance / production CSID, ZATCA compliance checks passed / incomplete.
Common errors: readiness messages naming the missing Company Profile or Customer field; VAT rounding mismatch on multi-line invoices; production disabled; environment mismatch between the record and the configuration; credentials refused (renew the CSID); rate limit or server error (retry later).
Related screens: FIN-ZAT-001, FIN-ZAT-002, FIN-ZAT-003, FIN-AR-003, MST-CP-001, CUS-002.
## 18. Troubleshooting

| | |
|---|---|
| **Chapter number** | 18 |
| **Chapter name** | Troubleshooting |
| **Purpose** | What a message means and what to do. |
| **Primary roles** | All users |
| **Screens in this chapter** | — (no screens; reference chapter) |

| What you see | Why | What to do |
|---|---|---|
| "You do not have permission to perform this action." | Your role lacks the module and action | Ask the Super Admin to grant it (ROL-005) |
| A list is empty although records exist | Your role is project, site or warehouse scoped and your account has no project, site or warehouse | Set the Assigned Project / Site / Warehouse on your user (USR-004) |
| "…is dated …, inside VAT period Q3 2026 which is already finalized. Nothing was recorded." | The document's VAT belongs to a sealed period | Use a date in the open period or a new document |
| "Nothing was recorded: account 5310 Diesel Expense is inactive." | An account on the document is inactive | Reactivate the account or choose another |
| "Total debit must equal total credit" | Journal lines are unbalanced | Correct the amounts |
| "This bill was approved while you were editing it; your changes were not saved." | Someone approved the document after you opened the form | Reopen the document if a correction is still needed |
| "This payment … was already recorded …; nothing was added." | The same payment was submitted twice | Nothing to do; the first payment stands |
| "… has only 6 uninvoiced; this bill asks for 10." | The receipt quantity is already invoiced | Reduce the invoiced quantity or check the earlier bill |
| "Purchase order … has only 4 outstanding" | Receiving more than ordered | Reduce the received quantity or raise the order |
| "This customer does not accept the selected payment channel." | Cash / bank rule on the customer or supplier | Choose the allowed account, or change the rule on the profile |
| Unsaved changes dialog appears when leaving | You changed a form | Keep editing, Discard & leave, or Save current form |
| The reset-password email never arrives | Mail is not configured on the server | Ask the Super Admin to set a temporary password |
| A "Coming Soon" page opens | The menu item is a placeholder | See chapter 20 |

---

## 19. Glossary

| | |
|---|---|
| **Chapter number** | 19 |
| **Chapter name** | Glossary |
| **Purpose** | Terms used in this guide. |
| **Primary roles** | All users |
| **Screens in this chapter** | — (no screens; reference chapter) |

| Term | Meaning |
|---|---|
| Access scope | The part of the company a role may see: All Company, Company Level, Project Level, Site Level, Warehouse Level |
| Approve & Post | Existing legacy-bill/customer-invoice action. New Supplier Bills require explicit runtime submission and all required approvals before the same accounting path runs |
| BOQ / detailed budget | A project's planned cost as versioned budget lines (cost code, category, site, item, quantity × rate or lump sum, cost account) on MST-PRJ-006; planning only, never accounting |
| Budget version | One numbered set of BOQ lines: draft (editable), current (the one compared with actuals), superseded (history) or discarded draft |
| Committed cost | Unreceived value of approved purchase orders of the project (quantity not yet received × net unit price); not yet actual cost |
| Connected workspace | The Edit / Manage page of a record where its profile and related records are managed in tabs |
| Document workspace | The read-only View page of a purchase order, request, goods receipt, supplier bill or customer invoice that shows the document with everything related to it (receipts, bills, journals, activity), each section by permission |
| Draft | A saved document with no accounting or VAT effect yet |
| Equipment cost record | A fuel log or maintenance record of an asset (EQP-003); operational until Finance posts it (Cash / Bank journal) or its supplier bill is posted — only then is it project cost |
| GRN | Goods Receipt Note: the document that confirms goods arrived |
| GRNI | Goods Received Not Invoiced, account 2150: the value of received goods whose supplier bill is not yet approved |
| Input VAT / Output VAT | VAT paid on purchases (1300) / VAT charged on sales (2210) |
| Journal entry | A balanced accounting entry; automatic ones come from documents, manual ones from FIN-JE-002 |
| ZATCA compliance record | Seera's record of an approved invoice's e-invoice: UUID, type, ICV, hashes, XML artifacts, QR, state and ZATCA outcome. Cleared / Reported only after a ZATCA response |
| Cryptographic stamp (CSID) | The ZATCA-issued certificate of a solution unit (EGS); compliance CSID for onboarding checks, production CSID for live submissions |
| ICV / PIH | Invoice counter value and previous invoice hash: the per-unit chain ZATCA verifies |
| Matched line | A supplier bill line linked to a goods receipt line |
| Outstanding (invoice) | The part of an approved customer invoice not yet received (invoice total minus received); kept on the invoice and refreshed by every receipt |
| Outstanding payment | The part of an approved bill not yet paid (bill total minus paid) |
| Payroll payable | The liability account credited with the net salaries of an approved payroll run (2300 Salary Payable in the standard chart) until the salary payment clears it (WF-022) |
| Salary payment (settlement) | The Finance action that pays a posted payroll run in full from a Cash / Bank account: Dr payroll payable, Cr bank / cash; reversible with a reason |
| Bank transfer export | The generic CSV list of bank-transfer employees and net salaries of a run, frozen when generated; not an official WPS / Mudad file |
| Payslip | The printable page of one employee's stored payroll row (HR-PAY-005); never recalculated |
| Posted | Written to the general ledger; cannot be edited |
| Received but not invoiced | Accepted receipt quantity not yet covered by an approved supplier bill; its value is the GRNI accrual |
| Reopen | Return an unpaid approved document to draft with a reversing entry |
| Save & close / Save & new / Save | The standard form buttons (chapter 1) |
| Still to receive | Ordered quantity minus the quantity received by posted goods receipts |
| VAT period | A quarter whose VAT figures are collected and, once finalized, sealed |
| Weighted average cost | The stock valuation method: total value ÷ total quantity per warehouse |

---

## 20. Current Limitations / Not Yet Operational

| | |
|---|---|
| **Chapter number** | 20 |
| **Chapter name** | Current Limitations / Not Yet Operational |
| **Purpose** | What is not usable yet. |
| **Primary roles** | Super Admin, trainers |
| **Screens in this chapter** | — (no screens; reference chapter) |

Areas that exist as menus, settings or plans but are not usable business functions today. Do not train users on them as working features.

| Area | Status | What exists |
|---|---|---|
| Site Expenses | AVAILABLE with configured masters/permissions/workflow | Responsive web entry, private receipt, sequential approvals, accounting/retry, reimbursement and linked Supplier Bill; see WF-018 |
| Project Phase B: milestones / scheduling, labour costing beyond ledger payroll lines, budget approval runtime | PARTIAL | Phase A, Site Expense integration, Payroll → GL cost, equipment fuel / maintenance cost (WF-024) and the Detailed Budget / BOQ engine with Budget vs Actual (MST-PRJ-006, WF-023) are available; budget approval is a single Set as Current action |
| Live GPS / telematics for equipment (position, routes, speed, idle time, geofence events), utilization analytics, depreciation, spare-parts link | NOT YET OPERATIONAL | Equipment & Vehicles Phase 1 is AVAILABLE (register, assignment history, fuel, maintenance, documents, Finance posting, project cost — chapter 22, WF-024); tracker provider / device fields are stored only; readiness contract in `docs/equipment-gps-integration-readiness-2026-10-12.md` |
| Native mobile app | NOT YET OPERATIONAL | Mobile Attendance (HR-ATT-004), mobile site expense entry and Mobile Sync (MOB-001) are responsive web pages used in the phone browser; they can be added to the home screen (web app manifest) but are not a store app |
| Offline attendance (check-in without connectivity, later sync) | AVAILABLE (Phase 1, WF-025) | Captured on the device with a location fix, synced later and re-validated by the server; needs a prior online page load; no guaranteed background sync; device storage can be cleared by the browser or OS |
| Device attestation / anti-spoofing for mobile attendance | NOT YET OPERATIONAL | Attendance is location-validated by the server, not tamper-proof; offline capture does not change this |
| Offline entry and sync (other modules) | AVAILABLE for GPS attendance and Site Expense entry only (WF-025) | Approvals, posting, payroll, inventory and finance screens remain online only |
| ZATCA Phase 2: XML generation, local validation, stamp, QR, hash chain, environments, onboarding workflow, clearance / reporting client | AVAILABLE (sprint 1, tested against a faked ZATCA) | Chapter 14 |
| ZATCA sandbox / simulation integration | NOT RUN (Developer Portal credentials and OTP required) | Chapter 14, WF-026 |
| Official SDK (Compliance and Enablement Toolbox) validation | NOT RUN (JAR behind the Developer Portal login; no Java on the build machine) | Chapter 14 |
| ZATCA production integration | NOT YET OPERATIONAL (production disabled; owner onboarding in the FATOORA portal required) | Chapter 14 |
| Customer credit / debit notes | NOT YET OPERATIONAL (no AR note module; stamped invoices cannot be corrected in Seera) | Chapter 14 |
| Printable / PDF Arabic invoice | NOT YET OPERATIONAL (XML carries the legal data; no human-readable layout) | Chapter 14 |
| Approval workflow execution (multi-step, all-required) | AVAILABLE for PR, Site Expenses and Supplier Bills; PARTIAL across other modules | Sequential required steps, runtime history and shared My Approvals; no parallel groups, thresholds, delegation, notification/escalation jobs or automatic parent expansion |
| Official Saudi WPS / Mudad payroll file, GOSI, employee loans, attendance-based proration, partial salary payment, multi-step payroll approval | NOT YET OPERATIONAL | Payroll calculation, approval, Payroll → GL posting with Retry / Reverse, salary payment from bank / cash with reversal, a generic bank transfer CSV and payslips are AVAILABLE (WF-021, WF-022); GOSI readiness is documented in `docs/payroll-gosi-readiness-2026-10-11.md` |
| HR Reports menu (attendance register, payroll register) | NOT YET OPERATIONAL | HR Dashboard for today's figures |
| Project Reports menu | Placeholder | Project Cost Report and Project Material Consumption exist |
| System Settings menu | NOT YET OPERATIONAL | Company Profile |
| Credit notes, payment / receipt reversal | NOT YET OPERATIONAL | Reopen for unpaid documents only |
| VAT period creation screen, zero-rated category | NOT YET OPERATIONAL | Periods created at setup; 0% documents create no VAT row |
| Year-end close / retained earnings | NOT YET OPERATIONAL | Balance sheet result is cumulative |
| Inventory report CSV export | NOT YET OPERATIONAL | Print only |
| Stock Transfers — receive right on standard roles | PARTIAL | Super Admin receives transfers |
| Password reset by email | PARTIAL | Needs mail configuration on the server |
| Customer invoice site, print / PDF, credit notes, receipt reversal | NOT YET OPERATIONAL | An invoice carries a project and cost center only; there is no print or PDF route; corrections use Reopen (unpaid, no receipts) |
| Purchase order ↔ supplier bill link without a goods receipt match | PARTIAL | A bill is linked to an order only through its goods receipt matches; a direct or service bill is not shown on the order |
| Forms still on the older Save / Cancel layout | PARTIAL | Master Setup (except Suppliers and Customers), HR registers other than Attendance / Leaves / Overtime, Inventory (except Goods Receipts), Marketing, Roles, Users (Save & stay only) |

---

## 21. Quick Start by Role

| | |
|---|---|
| **Chapter number** | 21 |
| **Chapter name** | Quick Start by Role |
| **Purpose** | The screens each role uses daily. |
| **Primary roles** | All users |
| **Screens in this chapter** | — (no screens; reference chapter) |

### WF-027: Customer credit / debit note (posted invoice → draft note → post → ZATCA → immutable correction)

1. Open the posted customer invoice (FIN-AR-003) and read Adjustments / Notes: existing notes, credited / debited totals and the adjusted outstanding amount.
2. Click **Create Credit Note** (customer owes less) or **Create Debit Note** (customer owes more). The form (FIN-AR-007) starts from the invoice's own lines; choose the reason category, write the reason, enter the quantity and unit price per line (zero rows are ignored; a debit note may add a new charge).
3. Save Draft: the note gets its number (CN- / DN-YYYY-NNNN); nothing is posted. Edit the draft as needed.
4. Review on the note workspace (FIN-AR-008): summary, original invoice, lines, VAT.
5. **Post Note** (Accounts Receivable — approve): journal, signed VAT correction, balance application, frozen snapshots, ZATCA record. A credit beyond the open balance stays as customer credit awaiting Finance.
6. ZATCA section → **Submit to ZATCA** (or from FIN-ZAT-002): the note is stamped on the shared chain and cleared (standard) or reported (simplified); only a ZATCA response changes the state.
7. Print the bilingual copy (FIN-AR-009) for the customer if needed.

Expected result: the invoice shows the note and its adjusted balance; the customer's outstanding, ageing and the ledger agree; the original invoice, its journal and its e-invoice are unchanged; the note is immutable once stamped.
Next common action: record a receipt for the adjusted balance, or issue another note for a further correction.

### WF-028: Customer credit resolution (unapplied credit → apply to invoice or refund → reversal)

1. Open Finance → Customer Credits (FIN-AR-010) or the credit note itself (FIN-AR-008 → Credit Resolution): credit amount, applied, refunded, available.
2. To settle another invoice: **Apply Credit to Invoice**, pick an open invoice of the same customer, enter the amount (within the available credit and the invoice balance) and the date. No journal is posted; the invoice balance falls and shows the amount under Customer credit applied.
3. To pay the customer back: **Refund Customer**, pick the bank / cash account the customer accepts, the amount, date and reference. Seera posts Dr Accounts Receivable / Cr bank or cash; no revenue, VAT or ZATCA document.
4. Repeat partially until the credit is exhausted; every application and refund stays listed.
5. If needed, **Reverse** an application (credit and balance restored) or a refund (opposite journal) with a reason.

Expected result: the customer's net position, AR ageing and the ledger agree; the original invoice, receipt, credit note, VAT rows and ZATCA documents are unchanged.
Next common action: record a receipt for the remaining balance of the settled invoice, or print the credit note for the customer.

### Super Admin

Daily: Dashboard (ADM-010), Users (USR-001), Roles and Permission Matrix (ROL-001, ROL-005), Activity Logs (ADM-020). Setup: Company Profile (MST-COM-001), Organization Structure (MST-ORG-001), Projects and Locations (MST-PRJ-001, MST-SITE-001), Warehouses (MST-WH-001). Corrections: Reopen on bills and invoices (WF-012), receiving stock transfers (WF-006).

### Finance Manager

1. Accounting Dashboard (FIN-DASH-001): check the action queue.
2. Accounts Payable (FIN-AP-001): approve draft bills, record payments (WF-002).
3. Accounts Receivable (FIN-AR-001): approve invoices, record receipts (WF-003).
4. Journal Entries (FIN-JE-001): post manual journals (WF-004).
5. Supplier and Customer workspaces (SUP-004, CUS-004) for balances, ageing and history.
6. Month end: General Ledger (FIN-GL-001), Trial Balance, Profit & Loss, Balance Sheet (chapter 15); quarter end: VAT (WF-005).

### HR Manager

1. HR Dashboard (HR-DASH-001): today's attendance, pending leaves and overtime, expiring IQAMAs.
2. Employees (HR-EMP-001) and the Employee Workspace (HR-EMP-004) for everything about one person (WF-001).
3. Attendance (HR-ATT-001), Leaves (WF-009), Overtime (HR-OT-001).
4. Salary Structures (HR-SAL-001) and the monthly Payroll Run (WF-008).
5. End of Service (WF-015).

### Project Manager

1. Projects (MST-PRJ-001): your projects, sites, staff, suppliers and warehouses.
2. Locations (MST-SITE-001) with geo-fence data.
3. Purchase Requests (INV-PR-001): approve site requests (WF-011).
4. Project Cost Report (FIN-REP-007) and Project Material Consumption (INV-REP-004).
5. Customer workspace (CUS-004) for the client's invoices and contacts.
Use Project → Site Expenses for expense status and authorized totals; Budget / BOQ for versioned plans and Budget vs Actual; Equipment for assigned assets. Construction-progress scheduling and live equipment tracking remain unavailable.

### Site In-Charge / Site Supervisor

Current usable screens: Purchase Requests (INV-PR-002) to ask for materials; Manual Attendance (HR-ATT-002) for the site's staff; Stock On Hand (INV-STK-001) for the site store; Locations (MST-SITE-003) to read the site details.
Use Operations → Site Expenses → Add for responsive expense entry. Eligible linked employees can use mobile check-in/check-out with the configured site geofence; Equipment & Vehicles is available with the required permissions. Without a connection, attendance and site expenses can be saved on the phone and synced later from **Mobile Sync** (MOB-001, WF-025); live equipment tracking remains unavailable.

### Warehouse Incharge

Goods Receipt Notes (WF-002 steps 2), Stock Issues (WF-007), Stock Transfers (WF-006), Stock Adjustments (WF-013), Stock On Hand and Stock Ledger.

### Purchase Manager / Assistant

Suppliers (SUP-001, SUP-004), Purchase Requests (INV-PR-003), Purchase Orders (INV-PO-002; INV-PO-003 is the document workspace that shows receipts, billing state and accounting for one order), Goods Receipts for viewing.

### Marketing Manager

Leads & Visits (WF-014), Visit Report (MKT-005), Customers (CUS-004).

---

## 22. Equipment & Vehicles

| | |
|---|---|
| **Chapter number** | 22 |
| **Chapter name** | Equipment & Vehicles |
| **Purpose** | Asset register for machinery and vehicles, project / site assignment with history, operator, fuel logs, maintenance records, private documents, Finance posting of fuel and maintenance cost into the project ledger, and the GPS readiness state. |
| **Primary roles** | Site In-Charge / fleet supervisor (register, assignment, fuel, maintenance, documents), Finance Manager (posting, cost figures), Project Manager (project / site equipment panels) |
| **Screens in this chapter** | EQP-001, EQP-002, EQP-003, EQP-004, EQP-005, EQP-006, EQP-007, EQP-008 |

Status truth: Equipment / Vehicle master, project assignment, fuel, maintenance, documents and equipment project cost are **AVAILABLE** (Phase 1, 12 October 2026). **Live GPS tracking, routes, speed, idle time and geofence events are NOT YET OPERATIONAL**: the Tracking section shows "not connected" and nothing produces position data. Utilization analytics, depreciation and a spare-parts link to inventory are not built.

### [EQP-001 … 004] Equipment & Vehicles

Web address: `https://seera.tech-brit.co.uk/admin/equipment` (EQP-001) · `https://seera.tech-brit.co.uk/admin/equipment/create` (EQP-002) · `https://seera.tech-brit.co.uk/admin/equipment/{id}` (EQP-003) · `https://seera.tech-brit.co.uk/admin/equipment/{id}/edit` (EQP-004)

Purpose:
Register each equipment item or vehicle once, keep it assigned to the right project / site with its operator, record fuel and maintenance against it, hold its documents privately, and let Finance post the cost so it reaches the Project Cost Report and the project budget exactly once.

Navigation:
Operations → Equipment & Vehicles (register) → + Add Equipment / Vehicle; register → **View** (workspace) → sections; → **Edit** (profile). Project View → Equipment and Site View → Equipment show the assets currently assigned there with View Equipment / Assign links.

Permission required:
Equipment — view (register, workspace, private files); Equipment — create (new asset, fuel entry, maintenance record, document upload); Equipment — edit (profile, meter correction, complete / cancel maintenance); Equipment — process (Assign / Reassign / Release); Equipment — post (Post to accounting, Create supplier bill, Retry); Equipment — export (register CSV); Financial Reports — view (cost figures); Journal Entries — view / Accounts Payable — view (journal and bill links); Activity Logs — view (Activity section). A project- or site-scoped user sees only assets whose active assignment is in their project / site; unassigned assets and other projects' assets are not found.

Asset fields (EQP-002 / 004):

| Field | What to enter | Example | Required? | Notes |
|---|---|---|---|---|
| Asset code | Stable code | EXC-001 / TRK-014 | Yes | Unique; letters, digits, "-", "." or "/" |
| Name, Type, Category | Description, Equipment or Vehicle, free category | Excavator CAT 320 / Equipment / Excavator | Name, Type | |
| Make, Model, Year, Serial number | Manufacturer data | Caterpillar / 320 / 2022 / CAT0320XXXX | No | |
| Registration / plate, Chassis / VIN, Registration expiry | Vehicles only | RUA 1234 / MR0… / 30-Jun-2027 | No | Cleared automatically on non-vehicle assets |
| Insurance expiry | Date | 15-Jan-2027 | No | Register and workspace warn 60 days before expiry and after |
| Ownership, Acquisition date / cost | Owned / Rented / Leased, date, SAR | Owned / 01-Mar-2022 / 480,000 | Ownership | Cost shown to Financial Reports viewers |
| Meter, Meter reading | Odometer (km) / Hour meter (h) / No meter, current reading | Hour meter / 1,250.0 | Meter | The reading only moves forward; a lower value needs "Meter correction = Yes" and is logged |
| Status | Available, Assigned, Under Maintenance, Out of Service, Retired | Assigned | Edit only | *Assigned* follows the assignment and cannot be typed; release the assignment before changing the status of an assigned asset |
| Telematics provider, Tracker device ID | Readiness only | — | No | Stored for the future integration; nothing is polled |
| Notes | | — | No | |

Workspace (EQP-003) — persistent header: code, name, type / category, status, make / model, registration or serial, ownership, meter, current project, site, operator, next service, expiry warnings. Sections:

1. **Overview** — profile, expiry states, meter rule, open maintenance count.
2. **Current Assignment** — project, site, operator, since, meter at assignment; **Assign / Reassign** (project required; site must belong to the project; operator must be an active employee in scope; date not in the future; optional meter reading) and **Release from project**. Only one active assignment per asset; reassigning closes the previous one (until date, end meter, who) and keeps it; two users cannot assign one asset at the same moment (asset row lock).
3. **Assignment History** — every assignment, paged; never deleted.
4. **Fuel** — entries with number FUEL-YYYY-NNNN, date, project / site (from the assignment at the time), meter, quantity, rate, total, payment, category, accounting state, receipt; **Record Fuel** (quantity × rate calculated on the server, VAT 0 / 15 %, payment Cash / Bank with the account paid from, or Supplier Credit with the supplier, expense category, reference, receipt file).
5. **Maintenance** — records MNT-YYYY-NNNN: Open → **Complete** (final cost, meter, expandable Payment details) or **Cancel**; type, description, workshop / supplier, next service date / meter, invoice file. A repair may start with an unknown/zero cost; entered payment details are retained. A positive final cost requires a valid expense category and Cash/Bank account or credit supplier before completion. "Take out of service" keeps the asset *Under Maintenance* until no repair remains open; completing one of several repairs does not release the asset. Completed and cancelled records stay in the history.
6. **Costs** (Financial Reports — view) — posted vs not-yet-posted fuel and maintenance for the asset, and where the cost counts.
7. **Documents** — registration, insurance, inspection, permit, rental agreement, service invoice, fuel receipt, other; number, issue / expiry dates; private files (jpg, png, pdf up to 10 MB) served only through the authorized route; a registration or insurance upload with an expiry date updates the asset's expiry. On **Edit** the saved documents are editable rows (type, number, issue / expiry dates, validity badge, View / Download): change the details, choose a replacement file to renew an expired document, or tick **Delete on save**; everything applies when the form is saved, the retired file is removed, and the activity shows Updated / Replaced / Deleted document. Customer and supplier edit forms work the same way.
8. **Tracking / GPS** — "Live GPS tracking is not connected to a telematics provider" with the stored tracker readiness fields; no position, route, speed, idle or geofence data exists.
9. **Activity** — Created / Updated equipment, Assigned / Released, Corrected meter, Recorded fuel / maintenance, Completed / Cancelled maintenance, Uploaded document, Posted fuel / maintenance cost, Requested equipment cost bill, Supplier bill created.

Accounting (Finance, Equipment — post): a fuel or maintenance record is operational until posted; nothing reaches the ledger from the Record action. **Post to accounting** on a Cash / Bank record creates one posted journal: Dr the expense category's account (project / site of the record, project cost center when configured), Dr Input VAT when any, Cr the Cash or Bank account chosen on the record. **Create supplier bill** on a Supplier Credit record creates one draft Supplier Bill (runtime approval) with the same amounts; the liability and the expense are recognised by that bill through the existing AP workflow, and the record shows *Supplier bill created — awaiting Finance* until the bill's journal is posted. Accounts are never hard-coded: the Expense Category's account and the Finance payment catalogue (1110 Cash in Hand / 1120 Bank Account) decide the posting; a category without an active expense account blocks with a readable message and Retry. Equipment journals and equipment-sourced bills cannot be edited or cancelled independently in Accounting. Maintenance is posted only after completion; cancelled records are never posted.

Project cost: the Project Cost Report and the project budget (Budget vs Actual, Equipment category) read posted journal lines only, so a fuel or maintenance cost counts once — never from the operational totals, never twice through a bill plus a journal.

Register (EQP-001): cards (assets in scope, assigned, under maintenance, available, documents expiring, service due), filters (search, type, status, project), expiry badges, **Export CSV** (Equipment — export; same scope and filters).

Empty states: "No equipment or vehicles in your scope yet"; "This asset is not assigned to any project"; "No fuel entries have been recorded"; "No maintenance history exists yet"; "No equipment is currently assigned to this project" (Project / Site panels).

Not in Phase 1: live GPS / telematics, route replay, speed / idle analytics, utilization and downtime dashboards, depreciation, spare-parts consumption from inventory, notification jobs for expiries, mobile driver app. The provider integration contract is in `docs/equipment-gps-integration-readiness-2026-10-12.md`.

### [EQP-005 … 008] Rental Contracts and Rental Timesheets

Web address: `https://seera.tech-brit.co.uk/admin/equipment/rentals` (EQP-005, contracts; `/create` and `/{id}/edit`) · `https://seera.tech-brit.co.uk/admin/equipment/timesheets` (EQP-006, timesheets; `/create` opens a month, `/{id}/edit` enters the hours, `/{id}` is the timesheet page, `/{id}/print` the printable sheet) · `https://seera.tech-brit.co.uk/admin/equipment/timesheet-rules` (EQP-007) · the customer invoice raised from a timesheet opens on FIN-AR-003 (EQP-008 is that link).

Purpose:
Keep the client's own machine timesheet in the system (client request, 23 December 2026). A rental contract says which machine is rented to which client with which operator under which PO; one timesheet per month records the hours worked each day, exactly like the paper sheet (days across, Regular Hours and Over Time rows, Fridays highlighted), and gives the totals box: PO value, number of hours, overtime, total hours, per hour rate, amount, VAT and total. The approved timesheet is printed for signature and turned into the customer invoice with one click; the operator's attendance is written from the same hours, so payroll and billing use one entry.

Navigation: Operations → Rental Timesheets (menu), or Equipment & Vehicles → Rental Contracts / Rental Timesheets buttons.

Permission required: Equipment — view (lists, timesheet page, print), Equipment — create (new contract, open a month), Equipment — edit (contract changes, hours, Timesheet Rules), Equipment — approve (Approve Timesheet, Reopen for Changes), Equipment — post together with Accounts Receivable — create (Create Customer Invoice).

Rental contract (EQP-005): Equipment / vehicle *, Owner of the machine (printed on the sheet, e.g. the sub-owner of a rented machine), Operator, Client *, Project, Subject (default from Timesheet Rules, e.g. Supply of Rental Machines), PO number, PO value per month *, Working days * (default 26), Hours per day * (default 10), Per hour rate override, VAT % * (default 15), Status, Start / End date, Notes. Standard hours = working days × hours per day (26 × 10 = 260; 26 × 8 = 208) and per hour rate = PO value ÷ standard hours, shown live while typing: PO 18,000 ÷ 260 = 69.23. Contract numbers are RC-YYYY-0001.

Timesheet (EQP-006): + New Timesheet asks for the contract and the month (current month or earlier) and opens TS-YYYY-0001 with every day of the month; the weekly off days from the rules are highlighted but can still receive hours. Enter Hours shows the grid with one input per day for Regular Hours and Over Time, a *Fill 10 h on every working day* button, *Clear all hours*, and the totals recalculated as you type (hours × per hour rate, overtime × overtime rate, VAT, total). Save keeps the draft and writes the operator's attendance for the days with hours (one present record per day, check-in 07:00, hours worked, overtime minutes; a record typed by HR or captured by GPS is never replaced, and a day whose hours are cleared loses only the record the timesheet wrote). The timesheet page shows the sheet as the client sees it with the totals box, Prepared by / Approved by, and the actions: Approve Timesheet (needs hours), Reopen for Changes (approved, not invoiced), Print Timesheet (landscape sheet in the client's layout with logo, operator, plate number, owner, subject, project, client, month bar, day grid, totals box, notes and signature lines) and Create Customer Invoice (approved only): a draft customer invoice for the same client and project with one line per hour type (quantity = hours, unit price = rate), supply date = month end, and a note naming the timesheet and PO; it then follows the normal invoice approval, posting and ZATCA flow on FIN-AR-003. An invoiced timesheet is frozen and cannot be reopened. Statuses: Draft → Approved → Invoiced.

Timesheet Rules (EQP-007): the company defaults every new contract starts from and the rules every timesheet follows, changeable by anyone with Equipment edit (Restore Default Rules puts them back): Working days per month (26), Hours per day (10), Weekly off day (Friday; Saturday, Friday and Saturday, Sunday or none), VAT % (15), Overtime rate factor (1 = same rate), Default subject, Fill in attendance from the timesheet (Yes). The screen shows the rules in force, who changed them last, and a worked example (PO 18,000; 256.5 regular hours → 17,757.69; VAT 2,663.65; total 20,421.34). Changing the rules does not change contracts already saved; a contract keeps the rate it was saved with and a timesheet keeps the rate it was opened with.

Operator pay from the same hours: Pay Rules (HR-PAY-006) now also offers *Monthly wage ÷ working days* with a *Working days per month* field (26), so an operator's hourly rate can be wage ÷ (26 × 8 = 208) or ÷ (26 × 10 = 260) as the client asked; the default stays ÷ 30.

Empty states: "No rental contract yet. Register the machine under Equipment & Vehicles, then add its contract here."; "No timesheet yet. Add a rental contract, then open its first month with + New Timesheet."; "No active rental contract. Add one under Rental Contracts first."
## 23. Mobile & Offline Sync

| | |
|---|---|
| **Screens in this chapter** | MOB-001 (plus the offline behaviour of HR-ATT-004 and EXP-SE-002) |
| **Workflows in this chapter** | WF-025, WF-020, WF-018 |

Offline Mobile Sync Foundation, Phase 1 (15 October 2026). One shared mechanism lets two mobile actions work without a connection: **GPS check-in / check-out** (HR-ATT-004) and **Site Expense entry** (EXP-SE-002 mobile shortcut). Everything else in Seera stays online only.

The rule that governs all of it: **offline never bypasses the server.** The phone only captures what the user did, when, where, and (for expenses) what was typed and photographed. When the action reaches the server it is checked exactly as an online action is: the signed-in account, the linked employee, permissions, project and site assignment, the site's geofence policy, the expense category and payment references, workflow state and the one-record-per-day rule. The server, not the phone, decides whether a record exists.

#### [MOB-001] Mobile Sync (Pending Sync)

Web address: `https://seera.tech-brit.co.uk/admin/mobile-sync`

Who uses it: anyone holding Attendance — mobile or Site Expenses — create. Opened from Main → **Mobile Sync**, or from the Pending Sync box on the mobile attendance page and the mobile expense form.

What you see: the connection state (Online / Offline), the device queue with counts (Pending, Syncing, Synced, Needs attention, Failed), one row per captured action (type, captured time, status, the server's last message, attempts) with **Retry** and **Discard** for records the server has not accepted and **Remove from device** for synced ones, a **Sync now** button, the list of **Recent server receipts** for your account (captured time, received time, sync delay, outcome, link to the created expense) and **Clear offline data**.

How it works:
1. Open Mobile Attendance or the mobile expense form once while online. The page and its reference data (your site context, projects and sites in your scope, allowed categories, suppliers, payment accounts) are stored on the phone with the time they were fetched.
2. Without a connection, the attendance page still asks the phone for a location (a fix is required: offline means no network, not no GPS), shows an indicative Inside / Outside result from the cached site policy and offers **Save check-in on device** / **Save check-out on device**. The expense form shows **Save on device (offline)** and keeps the receipt photo with the entry.
3. Each saved action gets a durable identifier that never changes, even across retries. Actions keep their order: a check-in is always sent before the check-out of the same day.
4. When the connection returns, the phone syncs automatically (on reconnect, when the page becomes visible, and periodically) and you can always tap **Sync now**. Items are sent in small batches (up to 20 attendance actions, up to 5 expenses with photos per request); each item receives its own answer, so one refused item never blocks the others.
5. The server validates everything again and records the action. For attendance the **captured time** is the attendance time and the **received time** is kept separately with the sync delay; the source reads **Offline GPS / Synchronized** in the Attendance register, the Employee page and the Site workspace. A synced expense is a normal **draft**: open it to attach anything missing and **Submit for approval** (WF-018). Nothing is approved or posted by sync.
6. An exact retry (same identifier, same details) returns the same outcome and creates nothing new. The same identifier with different details is refused ("already received with different details").

Status meanings:

| Status | Meaning | What to do |
|---|---|---|
| Pending | Saved on the device, not yet accepted by the server | Wait for the connection or tap Sync now |
| Syncing | Being sent now | Nothing |
| Synced | The server created the record | For an expense, open it and submit; Remove from device only clears the local copy |
| Needs attention | The server refused it for a business reason: already checked in online, HR recorded the day manually, site assignment changed, outside the radius on an inside-only site, phone clock drift, category / supplier / account no longer available, permission missing | Read the message; ask HR or Finance; Retry after the cause is corrected, or Discard |
| Failed | Permanent refusal: impossible or stale captured time, check-out earlier than the check-in, invalid receipt file, malformed data | Discard and record it again, or ask HR / Finance to record it manually |

Captured time and clock trust: the server accepts a captured time up to 72 hours old (configurable) and refuses anything ahead of its own clock beyond a small tolerance; a phone clock that differs from the server by more than 30 minutes at sync time sends attendance to Needs attention. The server never replaces the captured time with the sync time and never invents attendance on another date.

Geofence at sync: the server recomputes the distance from the **captured** coordinates against the site pin and radius **in force at sync time**; the phone's indicative result is ignored. If the site was re-pinned or the radius changed in between, the outcome follows the current policy and the message explains it.

Sign-in and shared phones: the queue belongs to the account that captured it. If the session expired, the page says "Sign in to continue syncing" and keeps the queue; after signing in again, sync resumes. If a different account signs in on the same phone, its pages show "Pending records on this device belong to another signed-in account" and never send them; the original account must sign in to sync or discard them. Signing out with unsynced records warns you and keeps them on the device.

Discard and Clear offline data: Discard is only offered while the server has not accepted the record and removes nothing on the server. Clear offline data removes every offline record and cached reference on the phone; it is refused while unsynced records of any account remain, and it asks you to type CLEAR.

Privacy and device storage: offline records (captured position and times, the typed expense, the receipt photo) are kept in the phone browser's storage for this site only, until synced, discarded or cleared. No password or session is stored by Seera; clearing the browser data removes the queue. Finance screens, payslips, journals, bills, customer data and private documents are never cached for offline use; only the three mobile pages and the application assets are.

Limitations (Phase 1): the page must have been opened online once on that phone; browser or system storage clean-up can delete unsynced records; background sync is not guaranteed on every browser, so open the page or tap Sync now; location is still required to record attendance; every record can still be refused by the server's rules; the device is not attested (a compromised phone can still report a false position); only attendance and site expense entry work offline.

Permission required: Attendance — mobile (attendance sync) or Site Expenses — create (expense sync); the page opens for either.
---
End of guide. Screen IDs are indexed in [SCREEN-INDEX.md](SCREEN-INDEX.md); workflows in [WORKFLOW-INDEX.md](WORKFLOW-INDEX.md).
