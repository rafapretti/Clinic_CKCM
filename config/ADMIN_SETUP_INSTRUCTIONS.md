# 🔐 Admin & Nurse Account Setup Instructions

## 📋 Overview
Your system now supports **two separate roles**:
- **Nurse** (username: `admin_nurse`) - Clinical operations
- **Admin** (username: `admin`) - System oversight and management

---

## 🗄️ Database Setup (Required)

### Step 1: Add Email Column
Run this SQL in phpMyAdmin:

```sql
ALTER TABLE `admin_tbl` 
ADD COLUMN `email` VARCHAR(150) NULL AFTER `admin_position`;
```

### Step 2: Add Role Column & Create Admin Account
Run this SQL in phpMyAdmin:

```sql
-- Add role column to distinguish admin from nurse
ALTER TABLE `admin_tbl` 
ADD COLUMN `role` ENUM('admin', 'nurse') DEFAULT 'nurse' AFTER `email`;

-- Update existing nurse account
UPDATE `admin_tbl` 
SET `role` = 'nurse' 
WHERE `admin_username` = 'admin_nurse';

-- Create new admin account
INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email`, `role`) 
VALUES 
('admin', 'admin123', 'System', '', 'Administrator', 'School Administrator', 'admin.png', 'admin@ckcm.edu', 'admin');
```

---

## 🔑 Login Credentials

### Nurse Account (Clinical Staff)
- **Username:** `admin_nurse`
- **Password:** `admin`
- **Role:** `nurse`
- **Access:** `/nurse/` folder (all clinical operations)

### Admin Account (System Oversight)
- **Username:** `admin`
- **Password:** `admin123` ⚠️ **Change this immediately!**
- **Role:** `admin`
- **Access:** `/admin/` folder (system management - to be created)

---

## 🎯 How Login Works

1. User enters username and password
2. System checks `admin_tbl` for matching username
3. If password matches, system checks the `role` column:
   - **role = 'nurse'** → Redirect to `/nurse/dashboard.php`
   - **role = 'admin'** → Redirect to `/admin/dashboard.php`

---

## 📂 Current Folder Structure

```
/ckcmclinic/
├── /nurse/                    ✅ EXISTS (clinical operations)
│   ├── dashboard.php
│   ├── students.php
│   ├── monitoring.php
│   ├── records.php
│   ├── incidents.php
│   ├── medicines.php
│   ├── reminders.php
│   ├── nurse_settings.php     ✅ NEW (with email field)
│   └── ...
│
├── /admin/                    ❌ TO BE CREATED (system oversight)
│   └── (admin features to be built)
│
├── login.php                  ✅ UPDATED (role-based routing)
└── login_process.php          ✅ UPDATED (checks role column)
```

---

## ✅ What's Been Done

1. ✅ Added email field to nurse settings
2. ✅ Created `nurse_settings.php` (renamed from admin_settings.php)
3. ✅ Created `update_nurse.php` (handles email updates)
4. ✅ Updated `side_nav.php` (links to nurse_settings.php)
5. ✅ Updated `login_process.php` (role-based routing)
6. ✅ Created SQL files for database updates

---

## 🚀 Next Steps

### Immediate (Required):
1. **Run the SQL scripts** in phpMyAdmin:
   - `add_email_to_admin.sql`
   - `create_admin_account.sql`

2. **Test the login**:
   - Login as nurse: `admin_nurse` / `admin`
   - Login as admin: `admin` / `admin123`

3. **Change admin password** after first login

### Future (Optional):
1. Create `/admin/` folder with admin-specific features
2. Build admin dashboard with system analytics
3. Add audit logging
4. Implement data export/backup features

---

## 🔐 Security Notes

⚠️ **Important:**
- The admin password `admin123` is temporary
- Change it immediately after first login
- Consider implementing password hashing (currently plain text)
- Add session timeout for security
- Implement CSRF protection

---

## 📞 Support

If you encounter any issues:
1. Check that SQL scripts ran successfully
2. Verify `role` column exists in `admin_tbl`
3. Check that both accounts exist in the database
4. Clear browser cache and try again

---

**Last Updated:** 2025-10-12
**System Version:** v1.0
