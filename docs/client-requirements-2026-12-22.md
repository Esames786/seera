# Client requirements received 18–22 December 2026 (HR dates, exit/re-entry visas, attendance-based salary)

Source: WhatsApp messages forwarded by Tabish Jawaid on Thursday 18 December (two forwarded HR notes) and on 22 December 15:11 (text; a voice note of the same time exists but has not been transcribed). Analysis against the system as of `c9a4e0c` (clean-start branch, 11 November). Nothing here is implemented or approved; it is the scoping note for the architect and the owner.

## A. HR dates: probation end, non-renewal notice, work permit expiry

Client text: (1) include the end date of the 180-day probationary period; (2) include the date for issuing the notice of non-renewal of the contract, 60 days before the contract end date; (3) include the work permit expiry date, with 30 days' notice before expiry.

What exists today:

- Employee profile dates: `joining_date`, `contract_start_date`, `contract_end_date`, `contract_type`, `iqama_expiry_date`, `passport_expiry_date`. No probation field, no work-permit field.
- Employee documents with type (IQAMA, Passport, Contract, Medical Insurance, Driving License, Other; extendable through lookup values), number, issue and expiry dates.
- HR dashboard lists IQAMAs and documents expiring within 60 days and contracts ending; no notification is sent for them.
- In-app notification centre (bell and inbox) with approval notifications, and a scheduled command pattern (`seera:overdue-reminders`, daily 08:00, idempotent, switchable by config) used for customer overdue reminders.

Proposed scope (Sprint A):

| Item | Data | Rule | Where it shows |
| --- | --- | --- | --- |
| Probation end | `employees.probation_end_date` (nullable), default `joining_date + probation_days` with `probation_days = 180` as an HR setting, editable per employee | alert `probation_alert_days` (default 14) before the date | Employee identity header and form; HR dashboard "Probation ending"; notification to HR role users |
| Non-renewal notice date | computed, not stored: `contract_end_date − notice_days` with `notice_days = 60` setting | alert on the notice date and `notice_alert_days` (default 7) before | Employee header ("Notice due by …"); HR dashboard "Contract notices due"; notification |
| Work permit expiry | `employees.work_permit_number`, `employees.work_permit_expiry_date` (separate from Iqama) plus the document type "Work Permit" for the scanned paper | alert `work_permit_alert_days` (default 30) before | Employee header and form; HR dashboard "Work permits expiring"; notification |

Engine: one daily command `seera:hr-date-reminders` (same shape as the overdue reminders: `--send`, config switch, `withoutOverlapping`) that evaluates the rules for active employees, creates one in-app notification per employee, rule and target date (no duplicates on rerun) for users holding HR view, and optionally the employee's own linked user for their own dates. Arabic strings through `lang/ar.json`. Tests: date arithmetic at month ends, idempotence, scope (HR users only), dashboard lists.

Decisions needed: probation counted from joining date or contract start, calendar days; whether a work permit is tracked separately from the Iqama for every nationality; who receives the alerts (HR role only, or also the employee's manager and the employee).

## B. Exit / re-entry visa

Client text: add an exit/re-entry visa option with visa type (single or multiple entry), start and end dates, duration selectable as 30, 60, 90, 120 or up to 180 days, and a notification before expiry that depends on the duration: one-month visa → 15 days before, two-month visa → one month before, "and so on", with a general statement of 30 days before expiry.

What exists today: nothing visa-specific. Documents can hold a scanned visa under "Other".

Proposed scope (Sprint B):

- Table `employee_visas`: employee, `visa_type` (single, multiple), `duration_days` (30, 60, 90, 120, 150, 180), `start_date`, `end_date` (default start + duration, editable), `visa_number`, `status` (active, used, expired, cancelled), notes, timestamps, created_by. Optional scanned copy through employee documents with the new type "Exit / Re-entry Visa".
- Employee workspace panel "Visas" (Employee-style connected workspace: list, add, edit, no save-all) and a read-only block on the employee view.
- Alert rule in the same reminder engine: lead days = `min(30, duration_days / 2)`. This matches both statements: 30-day visa → 15 days, 60-day → 30 days, longer visas → 30 days. Confirm with the client, since "and so on" could also mean half the duration without the 30-day cap (90-day → 45 days).
- HR dashboard "Visas expiring" list; Arabic labels; tests for the lead-day rule and idempotent notifications.

## C. Attendance detail and attendance-based salary sheet

Client text (22 December): when preparing salary, opening any employee's attendance should show full details, for example in at 08:00 and out at 22:00 gives 14 hours; the whole 30 days of attendance and working hours should be recorded and the salary sheet should be generated automatically from that data.

What exists today:

- Attendance records per employee and date with `check_in`, `check_out`, `late_minutes`, `overtime_minutes`, status (present, late, absent, leave), source and geofence status; shifts define start, end, break and the overtime threshold. No stored worked hours and no monthly per-employee sheet with totals.
- Payroll run items: basic + allowances (from the salary structure) + approved overtime claims − structure deductions = net. `present_days` and `leave_days` are counted on the item but do not change the amount: there is no absence deduction, no hourly pay and no automatic overtime from attendance (overtime stays a separate approved claim, by design, since the September decisions).

Proposed scope:

Sprint C, attendance sheet (no pay rule change):

- Store `worked_minutes` on each attendance record (check-out − check-in − shift break; cross-midnight shifts handled; missing check-out shown as open).
- Employee attendance view for a month: one row per day with in, out, worked hours, late minutes, overtime minutes, status, source; totals for present, absent, leave, late minutes, worked hours and overtime hours; printable; linked from the employee workspace and from the payroll run item.
- Payroll run item stores the same totals (`absent_days`, `worked_minutes`, `late_minutes`, `attendance_overtime_minutes`) for reference.

Sprint D, attendance-driven pay (financial policy, needs owner and HR sign-off before build):

- Unpaid absence deduction: `basic_salary / days_in_period × absent_days` (or a fixed 30-day divisor), with leave types marked paid or unpaid.
- Overtime from attendance: propose overtime claims automatically from `overtime_minutes` at a configurable rate (for example `basic / 30 / 8 × 1.5` per hour), still approved by HR before they enter payroll, so the existing approval control is kept.
- Optional late-minutes deduction policy if the client wants it.
- Each rule must be a setting with an effective date; historical processed payroll runs are never recalculated.

Decisions needed from the client: monthly salary with deductions versus hourly pay; which absences are unpaid; the overtime rate and whether approval remains; whether late minutes are deducted; whether the "30 days" means the payroll period (calendar month) or a rolling 30 days.

## Suggested order and effort

1. Sprint C (attendance sheet with hours): about 2 days; it is what the client sees first and informs the pay rules.
2. Sprint A (HR dates and reminder engine): about 3 days including the reminder command and dashboard lists.
3. Sprint B (visas): about 2 days on top of the reminder engine.
4. Sprint D (pay rules): about 3–4 days after the policy answers; never before them.

Standing rules apply: no financial policy without owner / Finance approval, historical payroll runs immutable, Arabic coverage and tests for each sprint, production ZATCA untouched.
