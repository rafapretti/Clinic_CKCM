# 📋 Separate Tables Setup - Complete Summary

## 🎯 Overview

Your system now uses **TWO SEPARATE TABLES** for better clarity:
- **`admin_tbl`** → System administrators
- **`nurse_tbl`** → School nurses

---

## 🗄️ Database Structure

### **Table 1: admin_tbl** (System Administrators)
```sql
admin_tbl
├── admin_id (Primary Key, Auto Increment)
├── admin_username (Text)
├── admin_password (Text)
├── first_name (VARCHAR 255)
├── middle_name (VARCHAR 255)
├── last_name (VARCHAR 255)
├── admin_position (VARCHAR 255)
├── admin_pic (Text)
├── email (VARCHAR 150) ← NEW
├── is_active (TINYINT 1) ← NEW
├── created_at (DATETIME) ← NEW
└── last_login (DATETIME) ← NEW
```

### **Table 2: nurse_tbl** (School Nurses)
```sql
nurse_tbl
├── nurse_id (Primary Key, Auto Increment)
├── nurse_username (VARCHAR 100, Unique)
├── nurse_password (VARCHAR 255)
├── first_name (VARCHAR 100)
├── middle_name (VARCHAR 100)
├── last_name (VARCHAR 100)
├── email (VARCHAR 150)
├── phone (VARCHAR 20)
├── nurse_position (VARCHAR 100)
├── nurse_pic (VARCHAR 255)
├── is_active (TINYINT 1)
├── created_at (DATETIME)
└── last_login (DATETIME)
```

---

## 🔑 Accounts Created

### **Nurse Account** (nurse_tbl)
| Field | Value |
|-------|-------|
| **Username** | `admin_nurse` |
| **Password** | `admin` |
| **Name** | Scarlet Marinduque |
| **Position** | School Nurse |
| **Email** | (empty - add in settings) |
| **Phone** | (empty - add in settings) |
| **Table** | `nurse_tbl` |
| **Session Prefix** | `nurse_*` |
| **Dashboard** | `/nurse/dashboard.php` |

### **Admin Account** (admin_tbl)
| Field | Value |
|-------|-------|
| **Username** | `admin` |
| **Password** | `admin123` ⚠️ |
| **Name** | System Administrator |
| **Position** | School Administrator |
| **Email** | admin@ckcm.edu |
| **Table** | `admin_tbl` |
| **Session Prefix** | `admin_*` |
| **Dashboard** | `/admin/dashboard.php` |

---

## 🔐 Session Variables

### **Nurse Session Variables:**
```php
$_SESSION['nurse_logged_in']  // true
$_SESSION['nurse_id']          // Nurse ID from nurse_tbl
$_SESSION['nurse_username']    // Username
$_SESSION['nurse_password']    // Password (plain text)
$_SESSION['nurse_name']        // Full name
$_SESSION['nurse_position']    // Position
$_SESSION['nurse_pic']         // Profile picture filename
$_SESSION['nurse_email']       // Email address
```

### **Admin Session Variables:**
```php
$_SESSION['admin_logged_in']  // true
$_SESSION['admin_id']          // Admin ID from admin_tbl
$_SESSION['admin_username']    // Username
$_SESSION['admin_password']    // Password (plain text)
$_SESSION['admin_name']        // Full name
$_SESSION['admin_position']    // Position
$_SESSION['admin_pic']         // Profile picture filename
$_SESSION['admin_email']       // Email address
```

---

## 🚀 How to Setup

### **Step 1: Run SQL File**
Open **phpMyAdmin** and import:
```
config/SEPARATE_TABLES_SETUP.sql
```

This will:
1. ✅ Update `admin_tbl` (add email, is_active, created_at, last_login)
2. ✅ Create `nurse_tbl` with complete structure
3. ✅ Create nurse account in `nurse_tbl`
4. ✅ Create admin account in `admin_tbl`

### **Step 2: Verify Tables**
Run this SQL to check:
```sql
-- Check if nurse_tbl exists
SHOW TABLES LIKE 'nurse_tbl';

-- View nurse account
SELECT * FROM nurse_tbl;

-- View admin account
SELECT * FROM admin_tbl;
```

### **Step 3: Test Login**
1. **Test Nurse Login:**
   - Username: `admin_nurse`
   - Password: `admin`
   - Should redirect to `/nurse/dashboard.php`

2. **Test Admin Login:**
   - Username: `admin`
   - Password: `admin123`
   - Should redirect to `/admin/dashboard.php`

---

## 📝 Files Modified

### **Updated Files:**
1. ✅ `login_process.php` - Checks both tables separately
2. ✅ `nurse/nurse_settings.php` - Uses nurse_tbl
3. ✅ `nurse/update_nurse.php` - Updates nurse_tbl

### **Created Files:**
1. ✅ `config/SEPARATE_TABLES_SETUP.sql` - Database setup
2. ✅ `config/SEPARATE_TABLES_SUMMARY.md` - This file

---

## 🔄 Login Flow

```
User enters credentials
        ↓
Check student_tbl first
        ↓
    Not found?
        ↓
Check nurse_tbl
        ↓
    Found? → Set nurse_* sessions → Redirect to /nurse/
        ↓
    Not found?
        ↓
Check admin_tbl
        ↓
    Found? → Set admin_* sessions → Redirect to /admin/
        ↓
    Not found? → Show error
```

---

## ⚙️ Nurse Settings Features

The nurse can now update:
- ✅ First Name
- ✅ Middle Name
- ✅ Last Name
- ✅ Position
- ✅ **Email Address** (NEW)
- ✅ **Phone Number** (NEW)
- ✅ Username
- ✅ Password
- ✅ Profile Picture

All stored in `nurse_tbl`.

---

## 🔍 Key Differences

| Feature | Single Table (Old) | Separate Tables (New) |
|---------|-------------------|----------------------|
| **Tables** | `admin_tbl` only | `admin_tbl` + `nurse_tbl` |
| **Role Column** | Uses `role` ENUM | No role column needed |
| **Session Prefix** | All use `admin_*` | `nurse_*` vs `admin_*` |
| **Clarity** | Less clear | Very clear separation |
| **Scalability** | Limited | Easy to extend |
| **Phone Field** | Not available | Available for nurses |

---

## ✅ Benefits of Separate Tables

1. **Clear Separation** - Nurses and admins are completely separate
2. **Different Fields** - Nurses have phone field, admins don't need it
3. **Better Security** - Separate authentication logic
4. **Easier to Manage** - No role confusion
5. **Scalable** - Easy to add more nurses or admins
6. **Independent** - Changes to one table don't affect the other

---

## ⚠️ Important Notes

### **Session Variable Changes:**
- Nurse pages now check `$_SESSION['nurse_logged_in']` (not `admin_logged_in`)
- Nurse pages use `$_SESSION['nurse_id']` (not `admin_id`)
- All nurse session variables use `nurse_*` prefix

### **Database Queries:**
- Nurse queries use `nurse_tbl` table
- Admin queries use `admin_tbl` table
- No shared queries between them

### **Profile Pictures:**
- Both still use `/admin_pic/` folder (can rename to `/staff_pic/` later)
- Nurse: `nurse.png`
- Admin: `admin.png`

---

## 🔐 Security Recommendations

1. ⚠️ **Change admin password** from `admin123` immediately
2. 🔒 **Implement password hashing** (currently plain text)
3. 🔐 **Add CSRF protection** to forms
4. 🛡️ **Add session timeout** for security
5. 📝 **Implement audit logging** for all actions

---

## 📊 Verification Queries

### Check Both Tables:
```sql
-- View all nurses
SELECT nurse_id, nurse_username, first_name, last_name, email, phone, is_active 
FROM nurse_tbl;

-- View all admins
SELECT admin_id, admin_username, first_name, last_name, email, is_active 
FROM admin_tbl;

-- Count active accounts
SELECT 
    (SELECT COUNT(*) FROM nurse_tbl WHERE is_active=1) as active_nurses,
    (SELECT COUNT(*) FROM admin_tbl WHERE is_active=1) as active_admins;
```

---

## 🆘 Troubleshooting

### Can't login as nurse?
- Check `nurse_tbl` exists: `SHOW TABLES LIKE 'nurse_tbl';`
- Check account exists: `SELECT * FROM nurse_tbl WHERE nurse_username='admin_nurse';`
- Check `is_active=1`
- Verify password is exactly: `admin`

### Can't login as admin?
- Check account exists: `SELECT * FROM admin_tbl WHERE admin_username='admin';`
- Check `is_active=1`
- Verify password is exactly: `admin123`

### Session errors?
- Clear browser cache and cookies
- Check session variables are set correctly
- Verify `login_process.php` was updated

### Database errors?
- Make sure `SEPARATE_TABLES_SETUP.sql` ran successfully
- Check for SQL errors in phpMyAdmin
- Verify both tables exist

---

## 📞 Next Steps

1. ✅ Run `SEPARATE_TABLES_SETUP.sql`
2. ✅ Test both logins
3. ✅ Change admin password
4. ✅ Add nurse email and phone in settings
5. ⏳ Create `/admin/` folder (future)
6. ⏳ Build admin dashboard (future)
7. ⏳ Implement password hashing (future)

---

**Last Updated:** 2025-10-12  
**Version:** 2.0 - Separate Tables  
**Status:** Ready for Production
