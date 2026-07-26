# PassionCore HMS client presentation

## Product summary

PassionCore HMS is a browser-based hospital management system for small and
medium healthcare facilities. It connects reception, clinical care,
laboratory, pharmacy, inpatient management, billing, reporting, and
administration in one role-controlled application.

The current release is a client-demonstration build. It is not a hosted
production service and must not be presented as certified for a particular
healthcare regulation until the prospective client's legal, security, and
data-residency requirements have been reviewed.

## Value proposition

- One patient record follows the operational journey from registration to
  payment.
- Role-based dashboards keep each staff member focused on permitted work.
- Appointment queues, clinical records, laboratory work, prescriptions,
  admissions, and billing share the same data.
- Audit logs provide traceability for important activity.
- Local Bootstrap assets avoid a runtime dependency on a public CDN.
- Backup, restore, regression, and isolated-demo procedures are documented.

## Confirmed modules

| Area | Confirmed capability |
| --- | --- |
| Administration | Hospital settings, departments, users, roles, audit logs |
| Front desk | Patient registration, appointment booking, check-in, queues |
| Clinical | Consultations, history, vital signs, diagnosis, follow-up |
| Laboratory | Test catalog, orders, sample processing, results |
| Pharmacy | Medicine catalog, batches, stock, expiry, dispensing |
| Inpatient | Wards, rooms, beds, admissions, transfers, discharge |
| Finance | Service pricing, invoices, payments, receipts |
| Reporting | Clinical, operational, and financial summaries with CSV export |

## Role coverage

The demo provides Administrator, Receptionist, Doctor, Nurse, Laboratory,
Pharmacist, and Accountant accounts. Access is restricted by the application's
role checks. Demonstrate only the tasks available to the selected role.

## Product screens

### Administrator dashboard

![Administrator dashboard](screenshots/dashboard.jpg)

### Patient register

![Patient register](screenshots/patients.jpg)

### Appointment management

![Appointment management](screenshots/appointments.jpg)

### Laboratory workflow

![Laboratory workflow](screenshots/laboratory.jpg)

### Billing

![Billing](screenshots/billing.jpg)

### Reports

![Reports](screenshots/reports.jpg)

All displayed names and clinical information come from the fictional demo
database.

## Recommended 20-minute presentation

### 0–2 minutes: establish the need

Ask how the facility currently handles registration, queues, clinical notes,
laboratory work, stock, admissions, and billing. State that the demonstration
will follow one connected patient journey.

### 2–4 minutes: administration

Sign in as Administrator. Show the dashboard, user roles, hospital settings,
and audit-log entry point. Emphasize controlled access and shared operational
data.

### 4–7 minutes: reception

Sign in as Receptionist. Open the patient register, show the fictional patient
record, book an appointment, and demonstrate check-in and the daily queue.

### 7–10 minutes: clinical care

Use the Nurse account to show vital signs. Use the Doctor account to open the
consultation, review history, record a diagnosis, prescribe medicine, and
request a laboratory test.

### 10–12 minutes: laboratory and pharmacy

Use the Laboratory account to show the ordered test, sample workflow, result,
and verification. Use the Pharmacist account to show batches, stock/expiry
controls, and dispensing.

### 12–14 minutes: inpatient workflow

Show wards, rooms, beds, the fictional admission, transfer controls, and
discharge workflow.

### 14–17 minutes: billing and reporting

Use the Accountant account to show the invoice, payment, balance, receipt, and
reports. Explain that CSV export supports further analysis without claiming
integration with a specific accounting product.

### 17–20 minutes: control and discovery

Return to Administrator and show audit logs. Ask which workflow matters most,
what integrations are required, how many locations and users are expected,
and which regulatory or hosting constraints apply.

## Presenter rules

- Reset the demo before and after every presentation.
- Use only the generated temporary password and fictional `.test` accounts.
- Never enter a prospect's real patient information.
- Describe only implemented features as available.
- Describe requested integrations, mobile apps, portals, cloud hosting,
  messaging, insurance, and regulatory certification as discovery items until
  separately scoped and verified.
- Do not quote a final price until the discovery checklist is complete.

## Pre-demo checklist

- [ ] Demo database reset completed and new temporary password recorded.
- [ ] Apache and MySQL running.
- [ ] Regression suite passes.
- [ ] All required demo roles can sign in.
- [ ] Browser zoom, display resolution, and internet connection checked.
- [ ] Notifications, unrelated tabs, terminals, and configuration files hidden.
- [ ] Presentation order rehearsed and a backup screen capture available.

## Post-demo checklist

- [ ] Prospect questions and requested changes recorded.
- [ ] Demo database reset and password rotated.
- [ ] Any downloaded CSV or receipt containing session data removed.
- [ ] No real patient or prospect confidential data retained.
- [ ] Follow-up scope, owners, and target date agreed.

## Known boundaries for client conversations

- Production hosting has intentionally not been activated.
- Client-specific security, privacy, backup retention, and compliance controls
  require discovery and written acceptance.
- Data migration, third-party integrations, training, support hours, and
  service levels are not included until placed in a signed scope.
- Performance and capacity must be tested against the client's expected user
  count and data volume.

## Next decision

After a successful demonstration, complete `CLIENT_ONBOARDING.md`, replace the
placeholders in `PRICING_TEMPLATE.md`, and obtain written scope approval before
production configuration or client-data migration begins.
