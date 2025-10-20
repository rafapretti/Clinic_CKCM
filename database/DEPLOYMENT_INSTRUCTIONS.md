# 🚀 Foreign Keys - Deployment Instructions

## 📌 Quick Fix for Your Error

The error you encountered:
```
#1044 - Access denied for user 'u379975420_smc'@'127.0.0.1' to database 'ckcmclinic_db'
```

**Cause:** The SQL script tried to switch to `ckcmclinic_db`, but your deployed database has a different name.

---

## ✅ **Solution: Use Deployment-Ready Scripts**

I've created special versions without the `USE` statement:

1. ✅ `cleanup_orphaned_records_DEPLOYMENT.sql`
2. ✅ `add_foreign_keys_DEPLOYMENT.sql`

---

## 🎯 **Step-by-Step for Deployment**

### **Step 1: Select Your Database First**

In phpMyAdmin:
1. Click on your database name in the left sidebar (e.g., `u379975420_ckcmclinic_db`)
2. Make sure it's highlighted/selected
3. **Then** go to the SQL tab

**Important:** phpMyAdmin automatically uses the selected database, so we don't need the `USE` statement.

---

### **Step 2: Run Cleanup Script**

1. Open `cleanup_orphaned_records_DEPLOYMENT.sql` in a text editor
2. Copy **ALL** the contents
3. In phpMyAdmin:
   - Make sure your database is selected (left sidebar)
   - Click **SQL** tab
   - Paste the entire script
   - Click **Go**

**Expected Result:**
- Multiple result sets showing orphaned records (if any)
- Last message: "Data integrity check complete!"

**If you see orphaned records:**
- Review them carefully
- Uncomment the cleanup queries in the script
- Re-run the script

**If you see "Empty set (0 rows)":**
- ✅ Perfect! No orphaned records. Proceed to Step 3.

---

### **Step 3: Backup Your Database** ⚠️

**CRITICAL:** Before adding foreign keys, backup your database!

In phpMyAdmin:
1. Select your database
2. Click **Export** tab
3. Choose **Quick** export method
4. Format: **SQL**
5. Click **Go**
6. Save the file as `backup_before_fk_YYYYMMDD.sql`

---

### **Step 4: Add Foreign Keys**

1. Open `add_foreign_keys_DEPLOYMENT.sql` in a text editor
2. Copy **ALL** the contents
3. In phpMyAdmin:
   - Make sure your database is selected (left sidebar)
   - Click **SQL** tab
   - Paste the entire script
   - Click **Go**

**Expected Result:**
```
Query OK, 0 rows affected (0.05 sec)
Query OK, 0 rows affected (0.03 sec)
Query OK, 0 rows affected (0.04 sec)
...
(Multiple success messages)
```

**At the end, you'll see a table showing all 16 foreign key relationships!**

---

### **Step 5: Verify Foreign Keys**

Run this verification query in phpMyAdmin SQL tab:

```sql
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME;
```

**Expected:** 16 rows showing all foreign key relationships.

---

### **Step 6: Update Lucidchart**

Now go back to your Lucidchart ER diagram:

1. Click **ERD Import** or **Import Data**
2. Select **MySQL**
3. Enter your **deployment database credentials**:
   - Host: (your hosting provider's MySQL host)
   - Port: `3306`
   - Database: `u379975420_ckcmclinic_db` (or your actual database name)
   - Username: `u379975420_smc` (or your actual username)
   - Password: (your database password)
4. Click **Import**

**Result:** All relationship lines will appear! 🎉

---

## 🔧 **Alternative: Run on Local XAMPP First**

If you're nervous about running on production, test locally first:

1. Use the **original** scripts (without `_DEPLOYMENT` suffix)
2. Run on your local XAMPP database
3. Verify everything works
4. Export the updated schema
5. Import to production

---

## ⚠️ **Common Issues**

### **Issue 1: "Duplicate key name" Error**

```
ERROR 1061 (42000): Duplicate key name 'student_id_unique'
```

**Solution:** The index already exists. Remove that specific `ALTER TABLE` statement and re-run.

---

### **Issue 2: "Cannot add foreign key constraint"**

```
ERROR 1215 (HY000): Cannot add foreign key constraint
```

**Possible causes:**
1. Orphaned records exist (run cleanup script)
2. Data type mismatch (script handles this automatically)
3. Referenced column not indexed (script adds indexes)

**Solution:** 
- Check which specific ALTER TABLE failed
- Run the cleanup script again
- Verify the parent table exists

---

### **Issue 3: "Table is referenced by a foreign key"**

```
ERROR 1451 (23000): Cannot delete or update a parent row
```

**This is GOOD!** It means foreign keys are working correctly.

---

## 📋 **Checklist**

Before running on deployment:

- [ ] Database is backed up
- [ ] Selected correct database in phpMyAdmin
- [ ] Using `_DEPLOYMENT.sql` versions (no `USE` statement)
- [ ] Ran cleanup script first
- [ ] No orphaned records found (or cleaned up)
- [ ] Ready to add foreign keys

After running:

- [ ] All queries executed successfully
- [ ] Verification query shows 16 foreign keys
- [ ] Application still works correctly
- [ ] Lucidchart shows relationship lines

---

## 🆘 **Need to Rollback?**

If something goes wrong:

1. **Restore from backup:**
   - phpMyAdmin → Import → Choose your backup file

2. **Or remove foreign keys:**
   - Use `remove_foreign_keys.sql` (remove the `USE` statement first)

---

## 📞 **Quick Reference**

**Files to use on deployment:**
- ✅ `cleanup_orphaned_records_DEPLOYMENT.sql`
- ✅ `add_foreign_keys_DEPLOYMENT.sql`

**Files to use on local XAMPP:**
- ✅ `cleanup_orphaned_records.sql`
- ✅ `add_foreign_keys.sql`

**Key difference:** Deployment versions don't have `USE database_name;` statement.

---

## 🎉 **Success Indicators**

You'll know it worked when:

1. ✅ phpMyAdmin shows no errors
2. ✅ Verification query returns 16 rows
3. ✅ Application works normally
4. ✅ Lucidchart shows connecting lines between tables

---

**Ready to proceed? Follow Steps 1-6 above!** 🚀
