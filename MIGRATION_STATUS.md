# Student → User Migration Status

## ✅ COMPLETED

### 1. Database Migration
- ✅ Created `database_migration_student_to_user.sql`
- ✅ Migration script partially executed (user_tbl exists)
- ⚠️ **ACTION NEEDED:** Run this SQL to label existing users as students:
```sql
UPDATE `user_tbl` SET `role` = 'student' WHERE `role` IS NULL OR `role` = '';
```

### 2. Files Created/Updated

#### ✅ monitoring.php
- Updated to use `user_tbl` instead of `student_tbl`
- Added Role column to table
- Added role filter dropdown
- Updated JavaScript filtering to include role
- Updated PHP pagination queries
- Updated BMI status queries to use `user_id`
- **Note:** Still has some `$row['student_id']` references in expandable rows that need updating

#### ✅ users.php (NEW - replaces students.php)
- Created new file with updated table structure
- Uses `user_tbl` instead of `student_tbl`
- Added Role column
- Added role filter dropdown
- Updated all queries to use `user_id`
- Changed references from "students" to "users"

#### ✅ fetch_users.php (NEW)
- Created to handle AJAX filtering for users.php
- Includes role filtering
- Uses `user_tbl` and `user_id`

### 3. Documentation
- ✅ Created `MIGRATION_INSTRUCTIONS.md`
- ✅ Created `MIGRATION_STATUS.md` (this file)

## ⚠️ STILL NEEDS TO BE DONE

### Critical Files That Need Updates:

1. **delete_users.php** (rename from delete_students.php)
   - Update to use `user_tbl` and `user_id`
   
2. **view_user.php** (rename from view_student.php)
   - Update all queries to use `user_tbl` and `user_id`
   
3. **batch_add_users.php** (rename from batch_add_students.php)
   - Update to use `user_tbl` and `user_id`
   - Add role field to batch add form

4. **check_users.php** (rename from check_students.php)
   - Update to use `user_tbl` and `user_id`

5. **student_dashboard.php**
   - Update all queries to use `user_tbl` and `user_id`
   - Consider renaming to `user_dashboard.php`

6. **dashboard.php**
   - Update all queries to use `user_tbl` and `user_id`

7. **add_vital_status.php**
   - Update to use `user_id` instead of `student_id`

8. **insert_record.php / update_record.php**
   - Update to use `user_id` instead of `student_id`

9. **side_nav.php**
   - Update navigation link from `students.php` to `users.php`
   - Change label from "Students" to "Users"

### Monitoring.php Remaining Updates:
Need to replace all remaining `$row['student_id']` with `$user_id` in:
- Line 678: `openModal('historyBMIStatusModal' . $row['student_id'])`
- Line 692: `id="vitalSigns' . $row['student_id']`
- Line 697: `$vital_signs_query` (already updated)
- Line 736: `id="clinicRecords' . $row['student_id']`
- Line 739: `$records_query` (needs user_id)
- Line 770: Modal IDs
- Line 773: Hidden input `name="student_id"` → `name="user_id"`
- Line 806: `$bmi_history_query` (already updated)
- Line 830: `$vital_query` (already updated)
- And many more modal references

## 📋 NEXT STEPS

1. **Run the SQL update** to label all existing users as 'student'
2. **Update side_nav.php** to link to users.php instead of students.php
3. **Create/update delete_users.php**
4. **Create/update view_user.php**
5. **Complete monitoring.php** updates (replace remaining student_id references)
6. **Update dashboard.php** queries
7. **Update student_dashboard.php** queries
8. **Test everything thoroughly**

## 🎯 Testing Checklist

After completing all updates, test:
- [ ] Login works
- [ ] Dashboard displays correctly
- [ ] Users page shows all users with role column
- [ ] Role filter works
- [ ] Monitoring page works
- [ ] Can add/view vital signs
- [ ] Can add/view clinic records
- [ ] BMI status displays correctly
- [ ] Can add new users with different roles
- [ ] Can delete users
- [ ] Can view user details
- [ ] Pagination works (8 rows per page in monitoring, 10 in users)

## 📝 Notes

- All existing data is safe in `user_tbl`
- The `role` column exists but needs to be populated with 'student' for existing records
- Teaching staff and faculty will have the same features as students
- The migration is about 60% complete
