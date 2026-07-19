# Smart Computer Lab Management System
## Complete Setup Guide

---

## 📁 Folder Structure

```
lab_management/               ← Place this in C:\xampp\htdocs\
│
├── index.php                 ← Login page
├── logout.php                ← Session destroy
├── database.sql              ← Import this into phpMyAdmin
│
├── css/
│   └── style.css             ← All styles (dark theme)
│
├── js/
│   └── main.js               ← JavaScript (modals, attendance logic)
│
├── includes/
│   ├── db.php                ← Database connection
│   ├── auth.php              ← Session guard
│   └── sidebar.php           ← Reusable sidebar navigation
│
├── pages/
│   ├── dashboard.php         ← Main dashboard with stats
│   ├── batches.php           ← Batch management (Add/Edit/Delete)
│   ├── students.php          ← Student management
│   ├── computers.php         ← Computer management
│   └── attendance.php        ← ⭐ Core feature: batch-wise attendance
│
└── reports/
    └── index.php             ← Reports (Daily/Batch/Monthly/System)
```

---

## ⚙️ Setup Instructions (Step by Step)

### Step 1 — Install XAMPP
1. Download XAMPP from https://www.apachefriends.org
2. Install it (default path: `C:\xampp`)
3. Open XAMPP Control Panel
4. Start **Apache** and **MySQL**

### Step 2 — Copy Project Files
1. Open File Explorer
2. Go to `C:\xampp\htdocs\`
3. Copy the entire `lab_management` folder here
4. Final path should be: `C:\xampp\htdocs\lab_management\`

### Step 3 — Import Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left panel
3. Name it `lab_management` → Click **"Create"**
4. Click the new `lab_management` database
5. Click **"Import"** tab at the top
6. Click **"Choose File"** → select `database.sql` from the project folder
7. Click **"Go"** / **"Import"**
8. You should see: "Import has been successfully finished"

### Step 4 — Open the Application
Open browser and go to:
```
http://localhost/lab_management/
```

### Step 5 — Login
```
Username: admin
Password: admin123
```

---

## 🚀 How to Use the System

### Dashboard
After login, you'll see stats for:
- Total students, batches, present/absent today
- Available and assigned computers
- Recent attendance activity

### Batch Management
- Go to **Batches** in sidebar
- Click **"Add Batch"** to create course batches
- Example: Batch Name = "BCA 1st Sem", Course = "BCA", Semester = "1st Semester"

### Student Management
- Go to **Students** → Click **"Add Student"**
- Assign each student to a batch
- Use the **batch filter dropdown** to see students by batch

### Computer Management
- Go to **Computers** → Add your lab PCs
- Set status: Working / Under Maintenance / Not Working
- Only "Working" PCs appear in attendance PC dropdown

### Marking Attendance ⭐ (Main Feature)
1. Go to **Attendance** page
2. Select a **Batch** from the dropdown
3. Select the **Date** (defaults to today)
4. Click **"Load Students"**
5. For each student, choose **Present** or **Absent**
6. If Present: select a PC from the dropdown (only available PCs shown)
7. Quick options:
   - **"Mark All Present"** — marks everyone present
   - **"Auto-Assign PCs"** — automatically assigns PCs in order
8. Click **"Save Attendance"**

### Reports
- **Daily** — all attendance on a selected date
- **Batch-wise** — all attendance history for one batch
- **Monthly** — attendance for a full month
- **System Allocation** — which PC was assigned to whom on a date
- Click 🖨 **Print** to print/save as PDF

---

## 🔒 Security Notes

- Passwords are stored as SHA-256 hashes
- All SQL queries use prepared statements (prevents SQL injection)
- Session-based authentication on every protected page
- HTML output is escaped with `htmlspecialchars()`

---

## 🛠️ Troubleshooting

| Problem | Solution |
|---------|----------|
| "Database Connection Failed" | Make sure MySQL is running in XAMPP |
| Page shows blank / errors | Check PHP errors in XAMPP error log |
| "Access denied" on login | Re-import `database.sql` cleanly |
| PCs not showing in dropdown | Ensure computers have "working" status |
| Can't delete a batch | The batch has students or attendance linked |

---

## 📊 Database Tables

| Table | Purpose |
|-------|---------|
| `admin` | Admin login credentials |
| `batches` | Course batches (BCA 1st Sem, etc.) |
| `students` | Students linked to batches |
| `computers` | Lab PCs with status |
| `attendance` | Attendance + PC assignment records |

---

## 👨‍💻 Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 7.4+ |
| Database | MySQL 5.7+ |
| Server | XAMPP (Apache + MySQL) |

---

## 📝 Default Login

```
URL:      http://localhost/lab_management/
Username: admin
Password: admin123
```

To change password: update in phpMyAdmin → `admin` table → set `password` to `SHA2('newpassword', 256)`
