# 🚀 Foreign Key Implementation Guide

## 📋 Prerequisites

Before implementing foreign keys, ensure:
- ✅ Database backup is created
- ✅ No active transactions are running
- ✅ You have MySQL admin privileges
- ✅ All tables are using InnoDB engine (required for foreign keys)

---

## 🔧 Step-by-Step Implementation

### **Step 1: Backup Your Database** ⚠️

```bash
# Windows (Command Prompt)
cd C:\xampp\mysql\bin
mysqldump -u root -p ckcmclinic_db > C:\backup_before_fk_%date:~-4,4%%date:~-10,2%%date:~-7,2%.sql

# Or use phpMyAdmin: Export → SQL → Save as file
```

**Why?** If something goes wrong, you can restore your data.

---

### **Step 2: Verify Table Engines**

Run this in phpMyAdmin SQL tab or MySQL command line:

```sql
USE ckcmclinic_db;

SELECT 
    TABLE_NAME, 
    ENGINE 
FROM 
    INFORMATION_SCHEMA.TABLES 
WHERE 
    TABLE_SCHEMA = 'ckcmclinic_db' 
    AND TABLE_TYPE = 'BASE TABLE';
```

**Expected Result:** All tables should show `ENGINE = InnoDB`

**If any table is MyISAM**, convert it:
```sql
ALTER TABLE table_name ENGINE=InnoDB;
```

---

### **Step 3: Check for Orphaned Records**

Navigate to your project folder and run:

```bash
# Windows (Command Prompt)
cd C:\xampp\mysql\bin
mysql -u root -p ckcmclinic_db < "C:\Users\John Rafael\OneDrive\Documents\pm\htdocs\ckcmclinic\database\cleanup_orphaned_records.sql"
```

**Or use phpMyAdmin:**
1. Open phpMyAdmin
2. Select `ckcmclinic_db` database
3. Click **SQL** tab
4. Copy contents of `cleanup_orphaned_records.sql`
5. Click **Go**

**Review the results:**
- If you see orphaned records, you need to fix them first
- Uncomment the cleanup queries in the SQL file to delete orphaned records
- Re-run the cleanup script

---

### **Step 4: Add Foreign Keys**

```bash
# Windows (Command Prompt)
cd C:\xampp\mysql\bin
mysql -u root -p ckcmclinic_db < "C:\Users\John Rafael\OneDrive\Documents\pm\htdocs\ckcmclinic\database\add_foreign_keys.sql"
```

**Or use phpMyAdmin:**
1. Open phpMyAdmin
2. Select `ckcmclinic_db` database
3. Click **SQL** tab
4. Copy contents of `add_foreign_keys.sql`
5. Click **Go**

**Expected Output:**
```
Query OK, 0 rows affected
Query OK, 0 rows affected
...
(Multiple success messages)
```

---

### **Step 5: Verify Foreign Keys**

Run this verification query:

```sql
SELECT 
    CONCAT(TABLE_NAME, '.', COLUMN_NAME) AS 'Foreign Key',
    CONCAT(REFERENCED_TABLE_NAME, '.', REFERENCED_COLUMN_NAME) AS 'References',
    CONSTRAINT_NAME AS 'Constraint Name'
FROM
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE
    REFERENCED_TABLE_SCHEMA = 'ckcmclinic_db'
    AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY
    TABLE_NAME, CONSTRAINT_NAME;
```

**Expected Result:** You should see 16 foreign key relationships listed.

---

### **Step 6: Test ER Diagram in Lucidchart**

1. Go to your Lucidchart ER diagram
2. Click **ERD Import** or **Import Data**
3. Select **MySQL** as database type
4. Enter connection details:
   - Host: `localhost` or `127.0.0.1`
   - Port: `3306`
   - Database: `ckcmclinic_db`
   - Username: `root`
   - Password: (your MySQL password)
5. Click **Import**

**Expected Result:** Lucidchart will now show connecting lines between related tables! 🎉

---

## 🎨 Alternative ER Diagram Tools

### **Option 1: MySQL Workbench** (Recommended)

1. Download MySQL Workbench (free)
2. Open MySQL Workbench
3. Create new connection to `localhost`
4. Go to **Database** → **Reverse Engineer**
5. Select `ckcmclinic_db`
6. Click **Execute**
7. View the auto-generated ER diagram with relationships

### **Option 2: phpMyAdmin Designer**

1. Open phpMyAdmin
2. Select `ckcmclinic_db` database
3. Click **Designer** tab (top menu)
4. Click **Create relation** button
5. All relationships will be displayed automatically

### **Option 3: dbdiagram.io**

1. Go to https://dbdiagram.io
2. Use this DBML code generator:

```sql
-- Run this in phpMyAdmin to generate DBML code
SELECT CONCAT(
    'Table ', TABLE_NAME, ' {\n',
    GROUP_CONCAT(
        CONCAT('  ', COLUMN_NAME, ' ', COLUMN_TYPE, 
        IF(COLUMN_KEY = 'PRI', ' [pk]', ''),
        IF(COLUMN_KEY = 'UNI', ' [unique]', ''),
        IF(IS_NULLABLE = 'NO', ' [not null]', ''))
        SEPARATOR '\n'
    ),
    '\n}\n'
) AS dbml_code
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'ckcmclinic_db'
GROUP BY TABLE_NAME;
```

---

## ⚠️ Common Errors & Solutions

### **Error 1: Cannot add foreign key constraint**

```
ERROR 1215 (HY000): Cannot add foreign key constraint
```

**Causes:**
1. Data type mismatch (e.g., INT vs BIGINT)
2. Orphaned records exist
3. Referenced column is not indexed
4. Parent table doesn't exist

**Solution:**
- Run `cleanup_orphaned_records.sql`
- Verify data types match exactly
- Ensure parent table has PRIMARY KEY or UNIQUE KEY on referenced column

---

### **Error 2: Duplicate key name**

```
ERROR 1061 (42000): Duplicate key name 'fk_student_academic_year'
```

**Cause:** Foreign key already exists

**Solution:**
```sql
-- Check existing foreign keys
SHOW CREATE TABLE table_name;

-- Drop existing foreign key if needed
ALTER TABLE table_name DROP FOREIGN KEY constraint_name;
```

---

### **Error 3: Table is referenced by a foreign key**

```
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
```

**Cause:** Trying to delete a record that has child records

**Solution:** This is expected behavior! Foreign keys are working correctly.
- Delete child records first, OR
- Use CASCADE delete (already configured in our script)

---

## 🔄 Rollback Instructions

If you need to remove all foreign keys:

```bash
# Windows (Command Prompt)
cd C:\xampp\mysql\bin
mysql -u root -p ckcmclinic_db < "C:\Users\John Rafael\OneDrive\Documents\pm\htdocs\ckcmclinic\database\remove_foreign_keys.sql"
```

**Or restore from backup:**
```bash
mysql -u root -p ckcmclinic_db < C:\backup_before_fk_YYYYMMDD.sql
```

---

## ✅ Post-Implementation Checklist

After adding foreign keys, verify:

- [ ] All 16 foreign keys are created successfully
- [ ] ER diagram tools show relationship lines
- [ ] Application still works correctly
- [ ] Can insert new records without errors
- [ ] Cascade deletes work as expected
- [ ] No orphaned records remain

---

## 🧪 Testing Foreign Key Constraints

### **Test 1: Cascade Delete**

```sql
-- Create a test student
INSERT INTO student_tbl (student_id, first_name, last_name, email, gender, birthdate, age, address, department, year_level, datetime_recorded)
VALUES (999999, 'Test', 'Student', 'test@test.com', 'male', '2000-01-01', 25, 'Test Address', 'Test Dept', '1st', NOW());

-- Add a vital record for the test student
INSERT INTO vital_tbl (student_id, blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status)
VALUES (999999, '120/80', '36.5', '70', '16', '170', '65', NOW(), 'new');

-- Delete the test student (should cascade delete vital record)
DELETE FROM student_tbl WHERE student_id = 999999;

-- Verify vital record was deleted
SELECT * FROM vital_tbl WHERE student_id = 999999;
-- Expected: Empty result (0 rows)
```

### **Test 2: Restrict Delete**

```sql
-- Try to delete a medicine that has requests
DELETE FROM medicines_tbl WHERE medicine_id = 6;
-- Expected: ERROR 1451 (Cannot delete or update a parent row)
```

---

## 📞 Need Help?

If you encounter issues:

1. **Check MySQL Error Log:**
   - Windows: `C:\xampp\mysql\data\mysql_error.log`

2. **Verify Foreign Keys:**
   ```sql
   SHOW CREATE TABLE table_name;
   ```

3. **Check for Orphaned Records:**
   - Re-run `cleanup_orphaned_records.sql`

4. **Restore from Backup:**
   - Use the backup created in Step 1

---

## 🎉 Success Indicators

You'll know it worked when:

1. ✅ Lucidchart shows **connecting lines** between tables
2. ✅ MySQL Workbench displays **relationship arrows**
3. ✅ phpMyAdmin Designer shows **table connections**
4. ✅ Verification query returns **16 foreign key relationships**
5. ✅ Application continues to work normally

---

**Implementation Date:** _________________  
**Implemented By:** _________________  
**Status:** ⬜ Pending | ⬜ In Progress | ⬜ Completed | ⬜ Rolled Back

---

**System Tag:** `#database-migration` `#foreign-keys` `#er-diagram-fix`
