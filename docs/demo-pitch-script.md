# CareQueue — Demo Pitch Video Script (5 minutes)

**Team:** Andrew Aquiler · Angelo Dela Cruz · Jeremy Clyde Dela Peña · Tristan Minay · Luis Lozada
**Base URL:** `http://localhost/Project%20Management/`
**Password for all demo accounts:** `password123`

## Before recording
1. Re-import the database so all sample data is dated today:
   `C:\xampp\mysql\bin\mysql.exe -u root < database\carequeue.sql`
2. Open **three browser windows**, side by side or as tabs:
   - **Window A (Patient):** logged out, on the landing page
   - **Window B (Staff):** logged in as `staff@carequeue.ph`, on `staff/dashboard.php`
   - **Window C (Board):** `display.php` (public Queue Board)
3. Use Ctrl+F5 once on each page so the new theme loads.
4. Speaking pace: about 130 words per minute. Each segment below is ~1 minute.

---

## Segment 1 — The Problem (0:00 – 1:00)
**Speaker: Andrew Aquiler**
**Show:** Landing page `index.php` — scroll slowly to the "Traditional process vs. With CareQueue" comparison.

> Good day. We are Team CareQueue, and this is our entry for The Hatch 2026.
>
> Think about the last time you visited a clinic. You go there early, you write your name on a logbook, you get a number — and then you wait. You don't know how many people are ahead of you, you don't know if the doctor is running late, and you can't leave because you might miss your turn.
>
> It's not only a problem for patients. Clinic staff juggle appointments, walk-ins, and the queue all at the same time — usually on paper or separate tools. That leads to scheduling conflicts, confusion at the front desk, and hours spent preparing daily and monthly reports by hand.
>
> The World Health Organization has identified digital transformation of health information systems as a priority for the Philippines. CareQueue is our answer at the clinic level.

---

## Segment 2 — The Solution & Patient Booking (1:00 – 2:00)
**Speaker: Angelo Dela Cruz**
**Show (Window A):**
1. Click **Login** → sign in as `juan@example.com`
2. Patient **Dashboard** — point out "Now Serving", "My Queue Number", "People Ahead of Me"
3. Click **Book** → choose *General Consultation*, tomorrow's date → time slots appear → select one → **Confirm Appointment**
4. Land on **History** → point at the new appointment with the Reschedule and Cancel buttons

> CareQueue is a digital clinic appointment, queue, and patient service management system. It connects patients and clinic staff through one platform.
>
> This is the patient side. After registering, a patient sees their dashboard: who is currently being served, their own queue number, and how many people are ahead of them.
>
> Booking is simple. I pick a service, optionally a doctor, and a date. The system only shows time slots that are still available based on the doctor's schedule — so there are no double bookings. One click, and the appointment is confirmed.
>
> Everything is recorded in the patient's history. If plans change, the patient can reschedule or cancel right here — no phone call needed. And every change triggers a notification, including a reminder before the visit.

---

## Segment 3 — Join Queue & Live Monitoring (2:00 – 3:00)
**Speaker: Jeremy Clyde Dela Peña**
**Show (Window A):**
1. Click **Join Queue** → pick a service → **Get My Queue Number**
2. Land on **My Queue** — point at the big queue number, "People Ahead", "Estimated Wait", and the waiting list with "(You)" highlighted
3. Click **Reminders** → show the "Queue Number Issued" notification

> But not every visit is planned. For same-day visits, the patient can join today's queue before leaving the house.
>
> I select a service, press one button, and I immediately receive a queue number — in this case, A-zero-zero-four.
>
> This is the page the patient keeps open on their phone. It shows the number currently being served, how many people are ahead, and an estimated waiting time. It refreshes automatically. The patient can see exactly where they stand in the waiting list, and can arrive at the clinic when it's almost their turn — instead of sitting in the waiting room for an hour.
>
> Every update — the queue number, "it's your turn", appointment reminders — also lands in the patient's notifications.

---

## Segment 4 — Staff Side: Queue, Next Patient, Walk-in (3:00 – 4:00)
**Speaker: Tristan Minay**
**Show (Window B, staff):**
1. **Staff Dashboard** — point at Waiting, Served Today, Up Next
2. Click **Queue** → press **Call Next Patient** → the "Now Serving" number changes
3. Switch to **Window C (Board)** — show the same number on the public board
4. Switch to **Window A (Patient)** → My Queue — show "People Ahead" went down by one
5. Back to Window B → **Walk-in** → type a name, pick a service → **Issue Queue Number** → show the printable ticket

> Now the clinic side. Staff log in to a dashboard that shows the whole day at a glance: how many are waiting, how many have been served, and who is next.
>
> The heart of the system is this button — Call Next Patient. One click moves the queue forward. Watch what happens: the public Queue Board in the waiting area updates instantly… and on the patient's phone, "People Ahead" just went down by one. Patients, staff, and the waiting room are all looking at the same live queue.
>
> Staff can also mark a visit as done, skip a patient who isn't present, or return them to the queue.
>
> For patients who simply show up, there's Walk-in Registration. Name, service, one click — and they get a printable queue ticket, in the same queue as everyone else.

---

## Segment 5 — Management, Reports & Call to Action (4:00 – 5:00)
**Speaker: Luis Lozada**
**Show (Window B, staff):**
1. **Appointments** — click **Confirm** on a pending appointment; point at status badges
2. **Schedules** — show the doctor's weekly availability table and the "Set On Leave" button
3. **Patients** → click **View History** on one patient
4. **Reports** → switch to **Monthly** → **Generate** → scroll to the per-day chart → hover over **Print / PDF**
5. End on the landing page `index.php`

> Beyond the queue, CareQueue gives staff full control of operations.
>
> In Appointment Management, staff can confirm, complete, or cancel appointments and assign doctors — every status change notifies the patient automatically.
>
> In Schedule Management, they set each doctor's weekly hours. If a doctor goes on leave, one click removes their slots from booking, which prevents scheduling conflicts.
>
> Authorized staff can view a patient's complete appointment history.
>
> And the reports that used to take hours are now instant: daily or monthly totals, completed and cancelled appointments, walk-ins versus online, average waiting time, breakdown by service and by doctor — all printable as PDF.
>
> This is CareQueue: a working system built for real clinics in the Philippines. We are looking for a partner clinic to pilot it, gather feedback from staff and patients, and refine it before wider rollout. With the support of The Hatch 2026, we can make waiting in line a thing of the past.
>
> Thank you.

---

## Timing cheat sheet
| Time | Speaker | Pages |
|------|---------|-------|
| 0:00–1:00 | Andrew | `index.php` |
| 1:00–2:00 | Angelo | `login.php` → `patient/dashboard.php` → `patient/book.php` → `patient/history.php` |
| 2:00–3:00 | Jeremy | `patient/join_queue.php` → `patient/queue_status.php` → `patient/notifications.php` |
| 3:00–4:00 | Tristan | `staff/dashboard.php` → `staff/queue.php` → `display.php` → `patient/queue_status.php` → `staff/walkin.php` |
| 4:00–5:00 | Luis | `staff/appointments.php` → `staff/schedules.php` → `staff/patients.php` → `staff/reports.php` → `index.php` |

## Tips
- Record the screen first, then narrate over it; it's easier to hit 5 minutes.
- If a segment runs long, cut the Notifications page (Segment 3) or Patients page (Segment 5) first.
- Don't click "Call Next Patient" before Segment 4 — the live update is the money shot.
- Juan (`juan@example.com`) already has an A001 queue entry marked done; using `jose@example.com` for the patient demo gives a cleaner "join queue" moment.
