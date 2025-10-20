# Audit Logs Setup Instructions

## 📋 **How to Create the Audit Logs Table**

### **Step 1: Open phpMyAdmin**
1. Go to: `http://localhost/phpmyadmin`
2. Login with your MySQL credentials
3. Select your database: `ckcm_clinic` (or whatever your database name is)

### **Step 2: Run the SQL File**
1. Click on the **"SQL"** tab at the top
2. Open the file: `create_audit_logs.sql` (in this same folder)
3. Copy all the SQL code
4. Paste it into the SQL query box
5. Click **"Go"** button

### **Step 3: Verify**
1. Click on the **"Structure"** tab
2. You should see a new table called `audit_logs`
3. Click on the table name to see the sample data

### **Step 4: Test**
1. Go to: `http://localhost/ckcmclinic/admin/audit_logs.php`
2. You should now see the audit logs page with data!

---

## 🔧 **Alternative Method: Direct Import**

1. In phpMyAdmin, select your database
2. Click the **"Import"** tab
3. Click **"Choose File"**
4. Select `create_audit_logs.sql`
5. Click **"Go"**

---

## 📊 **What the Table Contains**

The `audit_logs` table tracks:
- **Timestamp** - When the action occurred
- **User ID & Name** - Who performed the action
- **User Type** - Admin, Nurse, Student, or System
- **Action** - What was done (e.g., "Recorded Clinic Visit")
- **Action Type** - Create, Read, Update, Delete, etc.
- **Target** - What was affected (e.g., "Student: 2021-001")
- **Result** - Success, Failed, or Error
- **IP Address** - Where the action came from
- **Details** - Additional information

---

## ✅ **Sample Data Included**

The SQL file includes 8 sample audit log entries to demonstrate the functionality.

---

## 🚀 **Next Steps**

After creating the table, you can:
1. View audit logs in the admin panel
2. Filter by date, user, or action type
3. Monitor system activities
4. Track security and compliance

---

**Need Help?** If you encounter any errors, check:
- Database connection in `config/db_connect.php`
- MySQL service is running
- Database name is correct
