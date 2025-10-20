# 📊 CKCM Clinic Database Relationships

## 🎯 Overview
This document describes all foreign key relationships in the CKCM Clinic database system.

---

## 🔑 Core Relationships

### 1️⃣ **Student Management**

```
academic_year (1) ----< (many) student_tbl
    academic_year_id ----< academic_year_id
```

**Relationship**: One academic year can have many students  
**Cascade**: ON DELETE SET NULL (students remain if year is deleted)

---

### 2️⃣ **Student Health Records**

```
student_tbl (1) ----< (many) vital_tbl
    student_id ----< student_id

student_tbl (1) ----< (many) bmi_history
    student_id ----< student_id

student_tbl (1) ----< (many) health_status_tbl
    student_id ----< student_id
```

**Relationship**: One student can have many vital signs, BMI records, and health statuses  
**Cascade**: ON DELETE CASCADE (records deleted when student is deleted)

---

### 3️⃣ **Clinic Records & Incidents**

```
student_tbl (1) ----< (many) record_tbl
    student_id ----< student_id

student_tbl (1) ----< (many) incident_report
    student_id ----< student_id
```

**Relationship**: One student can have many clinic records and incident reports  
**Cascade**: ON DELETE CASCADE (records deleted when student is deleted)

---

### 4️⃣ **Medicine Management**

```
student_tbl (1) ----< (many) medicine_requests
    student_id ----< student_id

medicines_tbl (1) ----< (many) medicine_requests
    medicine_id ----< medicine_id
```

**Relationship**: 
- One student can make many medicine requests
- One medicine can be requested many times

**Cascade**: 
- Student deletion: CASCADE (requests deleted)
- Medicine deletion: RESTRICT (cannot delete if requests exist)

---

### 5️⃣ **Year Progression Tracking**

```
student_tbl (1) ----< (many) year_progression_log
    student_id ----< student_id

academic_year (1) ----< (many) year_progression_log
    academic_year_id ----< academic_year_id
```

**Relationship**: One student can have many year progression records  
**Cascade**: 
- Student deletion: CASCADE
- Academic year deletion: RESTRICT

---

### 6️⃣ **Archive System**

All archived tables link to `academic_year`:

```
academic_year (1) ----< (many) archived_students
academic_year (1) ----< (many) archived_vitals
academic_year (1) ----< (many) archived_records
academic_year (1) ----< (many) archived_incidents
academic_year (1) ----< (many) archived_medicine_requests
academic_year (1) ----< (many) archived_health_status
```

**Relationship**: One academic year can have many archived records  
**Cascade**: ON DELETE RESTRICT (cannot delete year if archives exist)

**Note**: Archived tables do NOT link to `student_tbl` because they contain historical data of students who may no longer exist in the active system.

---

## 📋 Complete Foreign Key List

| **Child Table** | **FK Column** | **Parent Table** | **Parent Column** | **On Delete** | **On Update** |
|---|---|---|---|---|---|
| `student_tbl` | `academic_year_id` | `academic_year` | `academic_year_id` | SET NULL | CASCADE |
| `vital_tbl` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `bmi_history` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `record_tbl` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `incident_report` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `medicine_requests` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `medicine_requests` | `medicine_id` | `medicines_tbl` | `medicine_id` | RESTRICT | CASCADE |
| `health_status_tbl` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `year_progression_log` | `student_id` | `student_tbl` | `student_id` | CASCADE | CASCADE |
| `year_progression_log` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_students` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_vitals` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_records` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_incidents` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_medicine_requests` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |
| `archived_health_status` | `academic_year_id` | `academic_year` | `academic_year_id` | RESTRICT | CASCADE |

---

## 🛠️ Cascade Behavior Explained

### **CASCADE**
- When parent record is deleted, all child records are automatically deleted
- Example: Deleting a student deletes all their vital signs

### **RESTRICT**
- Prevents deletion of parent if child records exist
- Example: Cannot delete a medicine if there are pending requests

### **SET NULL**
- Sets foreign key to NULL when parent is deleted
- Example: Student's `academic_year_id` becomes NULL if year is deleted

---

## 🔍 ER Diagram Tools

After running `add_foreign_keys.sql`, these tools will automatically detect relationships:

1. **Lucidchart** - Use "ERD Import" feature
2. **MySQL Workbench** - Database → Reverse Engineer
3. **dbdiagram.io** - Import from MySQL
4. **phpMyAdmin** - Designer tab
5. **DBeaver** - ER Diagram view

---

## 📝 Implementation Steps

### **Step 1: Backup Database**
```sql
mysqldump -u root -p ckcmclinic_db > backup_before_fk.sql
```

### **Step 2: Check for Orphaned Records**
```bash
mysql -u root -p ckcmclinic_db < database/cleanup_orphaned_records.sql
```

### **Step 3: Add Foreign Keys**
```bash
mysql -u root -p ckcmclinic_db < database/add_foreign_keys.sql
```

### **Step 4: Verify Relationships**
```sql
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = 'ckcmclinic_db'
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME;
```

---

## ⚠️ Important Notes

1. **Data Type Mismatch**: `bmi_history.student_id` was VARCHAR, changed to BIGINT to match `student_tbl.student_id`

2. **Orphaned Records**: If foreign key creation fails, you have orphaned records (child records referencing non-existent parents)

3. **Performance**: Foreign keys add slight overhead but ensure data integrity

4. **Deletion Protection**: Some tables use RESTRICT to prevent accidental data loss

---

## 🔄 Rollback

If you need to remove foreign keys:
```bash
mysql -u root -p ckcmclinic_db < database/remove_foreign_keys.sql
```

---

## 📞 Support

If you encounter errors during foreign key creation:
1. Run `cleanup_orphaned_records.sql` to identify issues
2. Fix data inconsistencies
3. Re-run `add_foreign_keys.sql`

---

**Last Updated**: October 18, 2025  
**Database Version**: ckcmclinic_db v1.0  
**System Tag**: `#vanilla-php` `#database-relationships` `#foreign-keys`
