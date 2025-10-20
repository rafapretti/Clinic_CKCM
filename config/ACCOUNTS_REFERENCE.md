# 🔑 Account Reference Card

## 📋 Accounts Created by SQL Script

After running `COMPLETE_DATABASE_UPDATE.sql`, you will have **2 accounts**:

---

## 🩺 **Nurse Account** (Clinical Operations)

| Field | Value |
|-------|-------|
| **Username** | `admin_nurse` |
| **Password** | `admin` |
| **First Name** | Scarlet |
| **Middle Name** | middle name |
| **Last Name** | Marinduque |
| **Position** | School Nurse |
| **Email** | (empty - add in settings) |
| **Role** | `nurse` |
| **Profile Picture** | nurse.png |
| **Dashboard** | `/nurse/dashboard.php` |

### What Nurse Can Do:
- ✅ View dashboard with daily stats
- ✅ Manage students (add, edit, view)
- ✅ Track vitals and BMI
- ✅ Record clinic visits
- ✅ Create incident reports
- ✅ Manage medicine inventory
- ✅ Process medicine requests
- ✅ Send health reminders
- ✅ Generate student reports
- ✅ Update own profile and email

---

## 👔 **Admin Account** (System Oversight)

| Field | Value |
|-------|-------|
| **Username** | `admin` |
| **Password** | `admin123` ⚠️ **CHANGE THIS!** |
| **First Name** | System |
| **Middle Name** | (empty) |
| **Last Name** | Administrator |
| **Position** | School Administrator |
| **Email** | admin@ckcm.edu |
| **Role** | `admin` |
| **Profile Picture** | admin.png |
| **Dashboard** | `/admin/dashboard.php` (to be created) |

### What Admin Can Do (Future):
- 📊 View system-wide analytics
- 👁️ Read-only access to clinical data
- 🎓 Manage academic years
- 📁 Manage archives
- 📈 Generate annual reports
- 💾 Export/backup data
- 🔍 View audit logs
- ⚙️ Configure system settings

---

## 🔐 Login Instructions

### For Nurse:
1. Go to login page
2. Enter username: `admin_nurse`
3. Enter password: `admin`
4. Click Login
5. You'll be redirected to `/nurse/dashboard.php`

### For Admin:
1. Go to login page
2. Enter username: `admin`
3. Enter password: `admin123`
4. Click Login
5. You'll be redirected to `/admin/dashboard.php`
6. ⚠️ **Change password immediately!**

---

## 📝 Important Notes

### Profile Pictures:
Make sure these files exist in `/admin_pic/` folder:
- `nurse.png` (for nurse account)
- `admin.png` (for admin account)

If they don't exist, create placeholder images or the profile picture won't display.

### First-Time Setup:
1. **Nurse:** Login and go to Nurse Settings to add email
2. **Admin:** Login and change password immediately

### Security:
- ⚠️ Admin password `admin123` is temporary
- 🔒 Change it after first login
- 🔐 Consider implementing password hashing (currently plain text)

---

## 🔄 Password Reset

If you forget a password, run this SQL in phpMyAdmin:

### Reset Nurse Password:
```sql
UPDATE `admin_tbl` 
SET `admin_password` = 'admin' 
WHERE `admin_username` = 'admin_nurse';
```

### Reset Admin Password:
```sql
UPDATE `admin_tbl` 
SET `admin_password` = 'admin123' 
WHERE `admin_username` = 'admin';
```

---

## 📊 Database Table Structure

```sql
admin_tbl
├── admin_id (Primary Key, Auto Increment)
├── admin_username (Text)
├── admin_password (Text) - Plain text (security concern!)
├── first_name (VARCHAR 255)
├── middle_name (VARCHAR 255)
├── last_name (VARCHAR 255)
├── admin_position (VARCHAR 255)
├── email (VARCHAR 150) - NEW
├── role (ENUM: 'admin', 'nurse') - NEW
└── admin_pic (Text)
```

---

## ✅ Verification Query

After running the SQL, verify both accounts exist:

```sql
SELECT 
    admin_id,
    admin_username,
    first_name,
    last_name,
    admin_position,
    email,
    role
FROM admin_tbl
ORDER BY role;
```

**Expected Output:**
```
admin_id | admin_username | first_name | last_name     | admin_position       | email           | role
---------|----------------|------------|---------------|----------------------|-----------------|------
2        | admin          | System     | Administrator | School Administrator | admin@ckcm.edu  | admin
1        | admin_nurse    | Scarlet    | Marinduque    | School Nurse         | NULL            | nurse
```

---

## 🆘 Troubleshooting

### Can't login as nurse?
- Check username is exactly: `admin_nurse` (no spaces)
- Check password is exactly: `admin` (lowercase)
- Verify account exists: `SELECT * FROM admin_tbl WHERE admin_username='admin_nurse';`

### Can't login as admin?
- Check username is exactly: `admin` (no spaces)
- Check password is exactly: `admin123` (no spaces)
- Verify account exists: `SELECT * FROM admin_tbl WHERE admin_username='admin';`

### Redirected to wrong dashboard?
- Check the `role` column value
- Nurse should have role='nurse'
- Admin should have role='admin'

---

**Last Updated:** 2025-10-12
**Accounts Version:** v1.0
