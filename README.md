# CareQueue

A Digital Clinic Appointment, Queue, and Patient Service Management System — The Hatch 2026.

**Team:** Aquiler, Andrew · Dela Cruz, Angelo · Dela Peña, Jeremy Clyde M. · Minay, Tristan · Lozada, Luis

## Stack
PHP 8.2 + MySQL/MariaDB (XAMPP). No framework, no build step.

## Setup
1. Start Apache and MySQL in XAMPP.
2. Import the database:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root < database\carequeue.sql
   ```
   (Re-running this resets all demo data to "today".)
3. Open: http://localhost/Project%20Management/

## Demo accounts (password: `password123`)
| Role    | Email                 |
|---------|-----------------------|
| Admin   | admin@carequeue.ph    |
| Staff   | staff@carequeue.ph    |
| Patient | juan@example.com      |
| Patient | maria@example.com     |
| Patient | jose@example.com      |

## Pages
- `index.php` — landing page · `display.php` — public live queue board (for clinic TV)
- `patient/` — dashboard, book, join_queue, queue_status, history (cancel/reschedule), notifications (reminders)
- `staff/` — dashboard, queue (Call Next Patient, walk-in check-in), appointments, walkin, schedules (doctors & services), patients (history), reports (daily/monthly, printable)

## Suggested demo video flow
1. Landing page → explain the problem and the CareQueue flow.
2. Register / login as patient → Book appointment (pick service, date, slot) → Join today's queue → show My Queue status.
3. Login as staff in another tab → Dashboard → Queue → **Call Next Patient** → show the patient's status page update + the public Queue Board.
4. Walk-in registration → print ticket.
5. Appointments management (confirm / complete / cancel), Schedules, Patient records.
6. Reports (daily & monthly) → Print.
