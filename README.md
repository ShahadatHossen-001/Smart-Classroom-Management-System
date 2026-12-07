# Smart Classroom and Schedule Management System (SCSMS)

A modern, workable, and responsive full-stack web application developed for **CSM 2224: Internet Programming**, Bangladesh Agricultural University (BAU).

---

## 🌟 Key Features & Interconnected Modules

1. **Role-Based Portals & Authentication**:
   - 4 Role-Specific Dashboards: **Admin**, **Teacher**, **Student**, **Maintenance**.
   - Passwords securely hashed with standard BCRYPT.
   - **1-Click Demo Login Selector** on the login page for effortless evaluation.
2. **Classroom Database (CRUD)**:
   - Full room catalog with building, floor, seating capacity, status (`Active` / `Maintenance`), and facilities (Projector, AC, PC Lab, Whiteboard).
3. **Class Schedule Management with Conflict Prevention**:
   - Prevents timetable overlaps for **Rooms**, **Instructors**, and **Student Batches** simultaneously.
   - Condition: `new_start < existing_end AND new_end > existing_start`.
4. **Automatic Classroom Recommendation Engine**:
   - Matches required student capacity, time slot, and equipment.
   - Ranks available rooms by minimal seat wastage (closest capacity match) to preserve large lecture halls for larger batches.
   - 1-Click "Book This Room" action pre-filling the reservation form.
5. **Real-time Classroom Availability Checker**:
   - Calculates live room availability on demand dynamically by cross-referencing regular schedules, approved one-off bookings, and maintenance status.
6. **Problem Reporting & Multi-Stage Resolution Pipeline**:
   - Students & faculty report equipment faults (Projector, AC, Electrical, Furniture) with optional photo uploads.
   - Visual 4-stage tracking stepper: `Reported` &rarr; `Assigned` &rarr; `In Progress` &rarr; `Resolved`.
7. **In-App Notification Center**:
   - Real-time alerts for booking approvals/rejections, routine changes, and repair updates.

---

## 👥 Default Demo Credentials

You can use the **One-Click Demo buttons** on `login.php` or log in manually:

| Role | Email | Password | Primary Duties |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@bau.edu.bd` | `password123` | Master control, schedule builder, booking approval, user & room CRUD |
| **Teacher** | `teacher@bau.edu.bd` | `password123` | View routine, smart room recommender, request extra room booking |
| **Student** | `student@bau.edu.bd` | `password123` | View class routine, find free study rooms, report classroom defects |
| **Maintenance** | `maintenance@bau.edu.bd` | `password123` | Assigned repair queue, status progression & resolution notes |

---

## 🚀 How to Run the Project

### Option A: Using XAMPP / WAMP / Laragon
1. Ensure Apache and MySQL are running in your XAMPP Control Panel.
2. If this folder is located in `htdocs` (e.g. `C:\xampp\htdocs\SCSMS`), open your browser:
   ```
   http://localhost/SCSMS/
   ```
3. **Database Initialization**:
   - Open: `http://localhost/SCSMS/database/setup.php` and click **"Run Database Initialization"** (creates `scsms_db` and pre-populates all sample seed data automatically).
   - Alternatively, import `database/scsms_db.sql` into phpMyAdmin.
4. Click **Go to Login Portal** or select any Demo Role to begin exploring!

### Option B: Using PHP Built-in Server
Open PowerShell / Command Prompt inside `c:\Users\shaha\L2S2\IP\SCSMS` and run:
```bash
php -S localhost:8000
```
Then visit: `http://localhost:8000`

---

## 🧪 Verifying Proposal Scenarios

### Scenario 1: Preventing a Double Booking (Page 6 of Proposal)
1. Log in as **Teacher** (`teacher@bau.edu.bd`).
2. Go to **Request Room Booking**.
3. Attempt to book **Room 301** on a **Monday** between **14:00 (2:00 PM)** and **15:00 (3:00 PM)**.
4. **Result**: The conflict detection engine flags an overlap with the regular class scheduled in Room 301 and immediately blocks the submission with an informative warning!

### Scenario 2: Problem Reporting & Resolution Pipeline (Page 6 of Proposal)
1. Log in as **Student** (`student@bau.edu.bd`).
2. Submit a report for **Room 302** with category **Projector**.
3. Log in as **Admin** (`admin@bau.edu.bd`) &rarr; Go to **Maintenance Issues** &rarr; Assign the ticket to technician **Rafiqul Islam** (`Reported` &rarr; `Assigned`).
4. Log in as **Maintenance** (`maintenance@bau.edu.bd`) &rarr; Update status to **In Progress**, then **Resolved** with a repair note.
5. Log back in as **Student** &rarr; View **Track Complaint Status** to see the completed progress stepper and technician notes!

### Scenario 3: Automatic Room Recommendation (Page 7 of Proposal)
1. Log in as **Teacher** (`teacher@bau.edu.bd`) &rarr; Go to **Room Recommender**.
2. Click **"Load Proposal Scenario (45 seats, Projector)"** (or enter 45 students, 14:00-15:00, Projector checked).
3. **Result**:
   - **Rank 1**: Room 204 (Capacity 50) &mdash; Best Match (only 5 spare seats).
   - **Rank 2**: Room 301 (Capacity 60)
   - **Rank 3**: Room 401 (Capacity 70)
   Matches the exact ranking table on Page 7 of the project report!

---

## 🛠️ Tech Stack
- **Frontend**: HTML5, Modern CSS3 Design System, Bootstrap 5, FontAwesome 6, Vanilla JavaScript (AJAX, Modals, Dynamic Filters).
- **Backend**: PHP (PDO, Prepared Statements, Session-based Role Middleware, Password Hashing).
- **Database**: MySQL (`scsms_db`).
