# Database Migration Instructions: student_tbl → user_tbl

## ⚠️ IMPORTANT: Read Before Proceeding

This migration will rename the student_tbl to user_tbl and add role-based access for teaching staff, faculty, and department heads.

## Step 1: Backup Your Database
**CRITICAL:** Before running any migration, backup your database!
```bash
# Using phpMyAdmin: Export > Custom > Save
# Or using command line:
mysqldump -u your_username -p your_database > backup_before_migration.sql
```

## Step 2: Run the Migration SQL Script
1. Open phpMyAdmin or your MySQL client
2. Select your database (ckcmclinic)
3. Go to SQL tab
4. Open the file: `database_migration_student_to_user.sql`
5. Execute the script

## Step 3: Verify the Migration
Run these queries to verify:
```sql
-- Check user_tbl structure
DESCRIBE user_tbl;

-- Check all users and their roles
SELECT user_id, first_name, last_name, role FROM user_tbl LIMIT 10;

-- Check vital_tbl structure
DESCRIBE vital_tbl;

-- Check record_tbl structure
DESCRIBE record_tbl;

-- Check bmi_history structure
DESCRIBE bmi_history;
```

## Step 4: Update Remaining PHP Files

The following files still need to be updated to use `user_tbl` instead of `student_tbl`:

### Files Already Updated:
- ✅ monitoring.php (partially - needs completion)
- ✅ database_migration_student_to_user.sql (created)

### Files That Need Updates:
- ❌ students.php → Should be renamed to users.php
- ❌ student_dashboard.php → Update all queries
- ❌ dashboard.php → Update all queries
- ❌ add_vital_status.php → Update student_id to user_id
- ❌ update_record.php → Update student_id to user_id
- ❌ Any other files that query student_tbl

### Search and Replace Needed in monitoring.php:
Replace all remaining instances of:
- `$row['student_id']` → `$user_id`
- `student_id =` → `user_id =` (in SQL queries)
- `name="student_id"` → `name="user_id"` (in forms)
- `'vitalSigns' . $row['student_id']` → `'vitalSigns' . $user_id`
- `'clinicRecords' . $row['student_id']` → `'clinicRecords' . $user_id`
- `'addVitalModal' . $row['student_id']` → `'addVitalModal' . $user_id`
- `'historyBMIStatusModal' . $row['student_id']` → `'historyBMIStatusModal' . $user_id`

## Step 5: Update JavaScript Filter Function

Add role filtering logic in monitoring.php JavaScript:
```javascript
const roleVal = tds[6].textContent.trim(); // Role is now column 6 (0-indexed)
if (role && role.toLowerCase() !== roleVal.toLowerCase()) show = false;
```

## Step 6: Add Event Listener for Role Filter
```javascript
roleFilter.addEventListener('change', filterTable);
```

## Step 7: Test Everything

After migration, test:
1. ✅ Login still works
2. ✅ Dashboard displays correctly
3. ✅ Monitoring page shows all users
4. ✅ Role filter works
5. ✅ Vital signs can be added/viewed
6. ✅ Clinic records can be added/viewed
7. ✅ BMI status displays correctly
8. ✅ Pagination works (8 rows per page)

## Rollback Plan

If something goes wrong, run the rollback script in `database_migration_student_to_user.sql` (commented section at bottom).

## Next Steps

1. Run the database migration SQL script
2. Complete the monitoring.php updates (replace all student_id references)
3. Update other PHP files
4. Test thoroughly
5. Add new users with role='teaching_staff' or 'faculty'

## Notes

- All existing records will have role='student' after migration
- Teaching staff and faculty will have the same features as students
- The user_id column replaces student_id everywhere
- Forms and queries must be updated to use user_id
