# PassionCore HMS pre-sales QA

## Decision

**GO for controlled client demonstrations.**

This decision applies only to the isolated fictional demo environment. It is
not approval for production hosting, real patient data, regulatory claims, or
an implementation commitment.

## Verified release scope

- Authentication and seven role-based demo accounts
- Patient registration and records
- Doctors, departments, schedules, appointments, check-in, and queue
- Consultations, history, vital signs, diagnosis, prescription, and follow-up
- Laboratory catalog, orders, processing, results, and verification
- Medicine catalog, batch stock, expiry controls, and dispensing
- Wards, rooms, beds, admission, transfer, and discharge
- Service pricing, invoices, payments, receipts, reports, and CSV export
- Hospital settings, users, roles, and audit logs

## Automated acceptance gates

Run after resetting the demo database and recording its new temporary password:

```powershell
powershell -ExecutionPolicy Bypass -File .\tests\pre_sales_qa.ps1 `
  -DemoPassword "<temporary password printed by setup_demo.ps1>"
```

The gate checks:

- PHP syntax and local HTTP availability
- local Bootstrap availability
- blocking of sensitive web paths
- operational database invariants
- the same database invariants against the isolated demo database
- all seven expected roles, account status, and password verification
- representative data for every part of the client walkthrough
- use of the reserved demo email domain
- required presentation and onboarding documents
- screenshot presence and minimum file size
- absence of generated demo passwords from tracked files

Any failure is a **NO-GO** until corrected and rerun.

## Manual presentation gates

- [ ] Reset the demo database immediately before the meeting.
- [ ] Run the automated pre-sales QA command successfully.
- [ ] Confirm the application is pointed at `passioncore_hms_demo`.
- [ ] Sign in once with every role required for the planned walkthrough.
- [ ] Check browser zoom and the presentation display.
- [ ] Disable notifications and hide unrelated applications, tabs, and files.
- [ ] Keep the client presentation and a backup copy of the screenshots ready.
- [ ] Use only fictional information; never enter prospect or patient data.
- [ ] State that production, integrations, migration, compliance, hosting, and
  pricing require discovery and written scope.

## Stop-demo conditions

Stop and reschedule rather than improvising if:

- the automated gate fails;
- the application is connected to a non-demo database;
- the temporary password is exposed outside the intended presentation;
- a required workflow returns an error or unexpected access;
- real patient or confidential prospect information is entered;
- the prospect requests production access or data migration before scope and
  security responsibilities are agreed.

## Residual items before a client contract

- Complete discovery using `CLIENT_ONBOARDING.md`.
- Replace every commercial placeholder in `PRICING_TEMPLATE.md`.
- Agree hosting, data residency, privacy, security, backup, support, and
  acceptance responsibilities.
- Scope integrations and migration separately.
- Perform capacity and production-security testing against the agreed design.

## Post-demo closure

- Record questions and requested changes without retaining confidential data.
- Remove downloaded exports created during the meeting.
- Reset the demo database to discard changes and rotate the password.
- Return the local application to the normal development database when the
  demonstration is finished.
