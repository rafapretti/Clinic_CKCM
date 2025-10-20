# 📋 Database Changes Summary

## 🎯 Quick Start

**Run this ONE file in phpMyAdmin:**
```
config/COMPLETE_DATABASE_UPDATE.sql
```

That's it! This file contains ALL the database changes needed.

---

## 📝 What Changes Will Be Made

### 1. **Add Email Column** 📧
```sql
ALTER TABLE `admin_tbl` 
ADD COLUMN `email` VARCHAR(150) NULL AFTER `admin_position`;
```
**Purpose:** Allows nurse to store email address in settings

---

### 2. **Add Role Column** 👥
```sql
ALTER TABLE `admin_tbl` 
ADD COLUMN `role` ENUM('admin', 'nurse') DEFAULT 'nurse' AFTER `email`;
```
**Purpose:** Distinguishes between admin (system oversight) and nurse (clinical staff)

---

### 3. **Update Existing Nurse Account** 🩺
```sql
UPDATE `admin_tbl` 
SET `role` = 'nurse' 
WHERE `admin_username` = 'admin_nurse';
```
**Purpose:** Sets role='nurse' for your existing nurse account

---

### 4. **Create Admin Account** 👔
```sql
INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, 
 `admin_position`, `admin_pic`, `email`, `role`) 
VALUES 
('admin', 'admin123', 'System', '', 'Administrator', 
 'School Administrator', 'admin.png', 'admin@ckcm.edu', 'admin');
```
**Purpose:** Creates new admin account with username 'admin'

---

## 🔑 Login Credentials After Update

### Nurse Account (Clinical Operations)
- **Username:** `admin_nurse`
- **Password:** `admin`
- **Role:** `nurse`
- **Access:** `/nurse/` folder

### Admin Account (System Oversight)
- **Username:** `admin`
- **Password:** `admin123` ⚠️ **CHANGE THIS!**
- **Role:** `admin`
- **Access:** `/admin/` folder (to be created)

---

## 📊 Database Schema Changes

### Before:
```
admin_tbl
├── admin_id
├── admin_username
├── admin_password
├── first_name
├── middle_name
├── last_name
├── admin_position
└── admin_pic
```

### After:
```
admin_tbl
├── admin_id
├── admin_username
├── admin_password
├── first_name
├── middle_name
├── last_name
├── admin_position
├── email          ← NEW
├── role           ← NEW (admin/nurse)
└── admin_pic
```

---

## 🚀 How to Run

### Method 1: Import SQL File (Recommended)
1. Open **phpMyAdmin**
2. Select your database (`ckcmclinic`)
3. Click **Import** tab
4. Choose file: `config/COMPLETE_DATABASE_UPDATE.sql`
5. Click **Go**

### Method 2: Copy & Paste
1. Open **phpMyAdmin**
2. Select your database (`ckcmclinic`)
3. Click **SQL** tab
4. Open `COMPLETE_DATABASE_UPDATE.sql` in a text editor
5. Copy ALL the SQL code
6. Paste into phpMyAdmin SQL box
7. Click **Go**

---

## ✅ Verification

After running the SQL, verify it worked:

```sql
-- Check table structure
DESCRIBE admin_tbl;

-- View all accounts
SELECT admin_id, admin_username, first_name, last_name, email, role 
FROM admin_tbl;
```

**Expected Result:**
- You should see 2 accounts:
  1. `admin_nurse` with role='nurse'
  2. `admin` with role='admin'

---

## 🔍 Troubleshooting

### Error: "Column 'email' already exists"
**Solution:** The column already exists. You can skip that part or use:
```sql
ALTER TABLE `admin_tbl` 
ADD COLUMN IF NOT EXISTS `email` VARCHAR(150) NULL;
```

### Error: "Duplicate entry 'admin'"
**Solution:** Admin account already exists. You can update it:
```sql
UPDATE `admin_tbl` 
SET `admin_password` = 'admin123', `role` = 'admin' 
WHERE `admin_username` = 'admin';
```

### Error: "Unknown column 'role'"
**Solution:** The role column wasn't created. Run:
```sql
ALTER TABLE `admin_tbl` 
ADD COLUMN `role` ENUM('admin', 'nurse') DEFAULT 'nurse';
```

---

## 📁 Related Files

All SQL files are in the `config/` folder:

1. **COMPLETE_DATABASE_UPDATE.sql** ⭐ (Run this one!)
2. add_email_to_admin.sql (included in complete file)
3. create_admin_account.sql (included in complete file)
4. ADMIN_SETUP_INSTRUCTIONS.md (documentation)
5. DATABASE_CHANGES_SUMMARY.md (this file)

---

## ⚠️ Important Notes

1. **Backup your database first!** (Export before running SQL)
2. **Change admin password** after first login
3. **Test both logins** after running SQL
4. The `/admin/` folder doesn't exist yet (to be created later)

---

## 📞 Need Help?

If you encounter issues:
1. Check phpMyAdmin error messages
2. Verify you selected the correct database
3. Make sure you have permission to ALTER tables
4. Try running each SQL statement one at a time

---

**Last Updated:** 2025-10-12
**Database Version:** v1.1
