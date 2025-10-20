# Entity Relationship Diagram - CKCM Clinic System

## Database: `ckcmclinic_db`

---

## **Core Entities**

### 1. **student_tbl** (Users/Students)
**Primary Key:** `user_id`  
**Unique Keys:** `google_id`, `student_id`

| Column | Type | Description |
|--------|------|-------------|
| user_id | INT(11) | Primary Key, Auto Increment |
| google_id | VARCHAR(255) | Google OAuth ID (Unique) |
| oauth_provider | VARCHAR(50) | OAuth provider name |
| is_google_user | TINYINT(1) | Flag for Google users |
| student_id | BIGINT(255) | Student ID Number (Unique) |
| password | TEXT | Hashed password |
| first_name | VARCHAR(255) | First name |
| middle_name | VARCHAR(255) | Middle name |
| last_name | VARCHAR(255) | Last name |
| extension | TEXT | Name extension (Jr., Sr., etc.) |
| email | TEXT | Email address |
| gender | VARCHAR(50) | Gender |
| birthdate | DATE | Date of birth |
| age | INT(255) | Age |
| birth_place | TEXT | Place of birth |
| marital_status | TEXT | Marital status |
| address | TEXT | Address |
| religion | TEXT | Religion |
| additional_info | TEXT | Additional information |
| department | TEXT | Department/Course |
| year_level | TEXT | Year level |
| profile_picture | TEXT | Profile picture filename |
| eperson1_name | TEXT | Emergency contact 1 name |
| eperson1_phone | BIGINT(20) | Emergency contact 1 phone |
| eperson1_relationship | TEXT | Emergency contact 1 relationship |
| eperson2_name | TEXT | Emergency contact 2 name |
| eperson2_phone | BIGINT(20) | Emergency contact 2 phone |
| eperson2_relationship | TEXT | Emergency contact 2 relationship |
| datetime_recorded | DATETIME | Registration date |
| academic_year_id | INT(11) | FK to academic_year |

**Relationships:**
- ONE student → MANY vital_tbl (1:N)
- ONE student → MANY health_status_tbl (1:N)
- ONE student → MANY record_tbl (1:N)
- ONE student → MANY incident_report (1:N)
- ONE student → MANY medicine_requests (1:N)
- ONE student → MANY bmi_history (1:N)
- ONE student → MANY year_progression_log (1:N)
- ONE student → ONE academic_year (N:1)

---

### 2. **admin_tbl** (Nurses/Admin)
**Primary Key:** `admin_id`

| Column | Type | Description |
|--------|------|-------------|
| admin_id | INT(11) | Primary Key, Auto Increment |
| admin_username | TEXT | Username |
| admin_password | TEXT | Password |
| first_name | VARCHAR(255) | First name |
| middle_name | VARCHAR(255) | Middle name |
| last_name | VARCHAR(255) | Last name |
| admin_position | VARCHAR(255) | Position (e.g., School Nurse) |
| admin_pic | TEXT | Profile picture filename |

**Relationships:**
- Manages all student records (implicit)

---

### 3. **vital_tbl** (Vital Signs)
**Primary Key:** `vital_id`  
**Foreign Key:** `student_id` → student_tbl.student_id

| Column | Type | Description |
|--------|------|-------------|
| vital_id | INT(11) | Primary Key, Auto Increment |
| student_id | INT(255) | FK to student_tbl |
| blood_pressure | TEXT | Blood pressure reading |
| temperature | TEXT | Temperature reading |
| pulse_rate | TEXT | Pulse rate |
| respiratory_rate | TEXT | Respiratory rate |
| height | TEXT | Height in cm |
| weight | TEXT | Weight in kg |
| datetime_created | DATETIME | Date recorded |
| vital_status | TEXT | Status (new/old) |

**Relationships:**
- MANY vital_tbl → ONE student_tbl (N:1)

---

### 4. **bmi_history** (BMI History)
**Primary Key:** `bmi_history_id`  
**Foreign Key:** `student_id` → student_tbl.student_id

| Column | Type | Description |
|--------|------|-------------|
| bmi_history_id | INT(11) | Primary Key, Auto Increment |
| student_id | VARCHAR(255) | FK to student_tbl |
| bmi | DECIMAL(5,2) | BMI value |
| bmi_status | VARCHAR(50) | BMI status (Underweight, Normal, etc.) |
| date_recorded | DATETIME | Date recorded |

**Relationships:**
- MANY bmi_history → ONE student_tbl (N:1)

---

### 5. **health_status_tbl** (Health Status)
**Primary Key:** `health_status_id`  
**Foreign Key:** `student_id` → student_tbl.student_id

| Column | Type | Description |
|--------|------|-------------|
| health_status_id | INT(11) | Primary Key, Auto Increment |
| student_id | INT(255) | FK to student_tbl |
| health_status_name | TEXT | Status (Healthy, Sick, etc.) |
| heal_status_status | TEXT | Status flag (new/old) |
| datetime_created | DATETIME | Date recorded |

**Relationships:**
- MANY health_status_tbl → ONE student_tbl (N:1)

---

### 6. **record_tbl** (Clinic Visit Records)
**Primary Key:** `record_id`  
**Foreign Key:** `student_id` → student_tbl.student_id

| Column | Type | Description |
|--------|------|-------------|
| record_id | INT(11) | Primary Key, Auto Increment |
| record_type | TEXT | Type (walk-in, emergency) |
| student_id | BIGINT(255) | FK to student_tbl |
| record_date | DATE | Date of visit |
| record_time | TIME | Time of visit |
| student_name | TEXT | Student name |
| student_department | TEXT | Student department |
| chief_complaint | TEXT | Chief complaint |
| treatment | TEXT | Treatment given |
| medicine_taken | TEXT | Medicines administered |
| record_datetime | DATETIME | Full datetime |

**Relationships:**
- MANY record_tbl → ONE student_tbl (N:1)

---

### 7. **incident_report** (Incident Reports)
**Primary Key:** `incident_id`  
**Foreign Key:** `student_id` → student_tbl.student_id

| Column | Type | Description |
|--------|------|-------------|
| incident_id | INT(11) | Primary Key, Auto Increment |
| student_id | BIGINT(20) | FK to student_tbl |
| incident_date | DATE | Date of incident |
| incident_time | TIME | Time of incident |
| incident_type | VARCHAR(255) | Type of incident |
| description | TEXT | Incident description |
| action_taken | TEXT | Action taken |
| reported_by | VARCHAR(255) | Reporter name |
| created_at | DATETIME | Record creation time |

**Relationships:**
- MANY incident_report → ONE student_tbl (N:1)

---

### 8. **medicines_tbl** (Medicine Inventory)
**Primary Key:** `medicine_id`

| Column | Type | Description |
|--------|------|-------------|
| medicine_id | INT(11) | Primary Key, Auto Increment |
| medicine_name | VARCHAR(255) | Medicine name |
| medicine_description | TEXT | Description |
| medicine_pic | TEXT | Picture filename |
| stocks | INT(255) | Stock quantity |
| created_at | DATETIME | Date added |

**Relationships:**
- ONE medicine → MANY medicine_requests (1:N)

---

### 9. **medicine_requests** (Medicine Requests)
**Primary Key:** `request_id`  
**Foreign Keys:** 
- `student_id` → student_tbl.student_id
- `medicine_id` → medicines_tbl.medicine_id

| Column | Type | Description |
|--------|------|-------------|
| request_id | INT(11) | Primary Key, Auto Increment |
| student_id | INT(255) | FK to student_tbl |
| medicine_id | INT(11) | FK to medicines_tbl |
| quantity | INT(11) | Quantity requested |
| reason | TEXT | Reason for request |
| status | VARCHAR(32) | Status (pending, approved, denied) |
| requested_at | DATETIME | Request timestamp |

**Relationships:**
- MANY medicine_requests → ONE student_tbl (N:1)
- MANY medicine_requests → ONE medicines_tbl (N:1)

---

### 10. **academic_year** (Academic Years)
**Primary Key:** `academic_year_id`  
**Unique Key:** `year_name`

| Column | Type | Description |
|--------|------|-------------|
| academic_year_id | INT(11) | Primary Key, Auto Increment |
| year_name | VARCHAR(50) | Year name (e.g., 2024-2025) |
| start_date | DATE | Start date |
| end_date | DATE | End date |
| status | ENUM | Status (active, upcoming, ended) |
| created_at | DATETIME | Creation timestamp |
| updated_at | DATETIME | Update timestamp |

**Relationships:**
- ONE academic_year → MANY student_tbl (1:N)
- ONE academic_year → MANY archived_* tables (1:N)
- ONE academic_year → MANY year_progression_log (1:N)

---

### 11. **year_progression_log** (Year Progression Log)
**Primary Key:** `log_id`  
**Foreign Keys:**
- `student_id` → student_tbl.student_id
- `academic_year_id` → academic_year.academic_year_id

| Column | Type | Description |
|--------|------|-------------|
| log_id | INT(11) | Primary Key, Auto Increment |
| student_id | BIGINT(255) | FK to student_tbl |
| academic_year_id | INT(11) | FK to academic_year |
| old_year_level | VARCHAR(50) | Previous year level |
| new_year_level | VARCHAR(50) | New year level |
| progression_date | DATETIME | Progression date |
| status | ENUM | Status (promoted, graduated, retained) |

**Relationships:**
- MANY year_progression_log → ONE student_tbl (N:1)
- MANY year_progression_log → ONE academic_year (N:1)

---

### 12. **reminder_tbl** (Reminders/Notifications)
**Primary Key:** `reminder_id`

| Column | Type | Description |
|--------|------|-------------|
| reminder_id | INT(11) | Primary Key, Auto Increment |
| reminder_title | TEXT | Reminder title |
| reminder_type | TEXT | Type of reminder |
| reminder_description | TEXT | Description |
| reminder_pic | TEXT | Picture filename |
| reminder_timedate_sched | DATETIME | Scheduled time |
| reminder_timedate_expiration | DATETIME | Expiration time |
| reminder_status | TEXT | Status |
| reminder_datetime_created | DATETIME | Creation time |

---

### 13. **password_resets** (Password Reset Tokens)
**Primary Key:** `id`  
**Indexes:** `email`, `token`

| Column | Type | Description |
|--------|------|-------------|
| id | INT(11) | Primary Key, Auto Increment |
| email | VARCHAR(255) | User email |
| token | VARCHAR(255) | Reset token |
| expires_at | DATETIME | Token expiration |
| created_at | TIMESTAMP | Creation timestamp |

---

### 14. **audit_logs** (System Audit Logs)
**Primary Key:** `log_id`  
**Indexes:** `timestamp`, `user_id`, `action_type`, `result`

| Column | Type | Description |
|--------|------|-------------|
| log_id | INT(11) | Primary Key, Auto Increment |
| timestamp | DATETIME | Log timestamp |
| user_id | VARCHAR(50) | User ID |
| user_name | VARCHAR(100) | User name |
| user_type | ENUM | User type (admin, nurse, student, system) |
| action | VARCHAR(100) | Action performed |
| action_type | ENUM | Action type (create, read, update, delete, etc.) |
| target | VARCHAR(255) | Target of action |
| target_id | VARCHAR(50) | Target ID |
| result | ENUM | Result (success, failed, error) |
| ip_address | VARCHAR(45) | IP address |
| user_agent | TEXT | User agent string |
| details | TEXT | Additional details |

---

## **Reference Tables**

### 15. **course_tbl** (Courses/Departments)
**Primary Key:** `course_id`

| Column | Type | Description |
|--------|------|-------------|
| course_id | INT(11) | Primary Key, Auto Increment |
| course_name | VARCHAR(255) | Course name |
| course_info | VARCHAR(255) | Course information |

---

### 16. **year_lvl_tbl** (Year Levels)
**Primary Key:** `year_lvl_id`

| Column | Type | Description |
|--------|------|-------------|
| year_lvl_id | INT(11) | Primary Key, Auto Increment |
| year_lvl_name | VARCHAR(255) | Year level name (1st, 2nd, 3rd, 4th) |

---

## **Archive Tables** (Year-End Archiving)

All archive tables have the same structure as their source tables with additional columns:
- `archive_*_id` - Primary Key
- `academic_year_id` - FK to academic_year
- `archived_at` - Timestamp of archiving

### 17. **archived_students**
Archives student records at year-end with graduation status.

### 18. **archived_vitals**
Archives vital signs records.

### 19. **archived_health_status**
Archives health status records.

### 20. **archived_records**
Archives clinic visit records.

### 21. **archived_incidents**
Archives incident reports.

### 22. **archived_medicine_requests**
Archives medicine request records.

---

## **Entity Relationships Summary**

```
┌─────────────────┐
│  academic_year  │
└────────┬────────┘
         │ 1
         │
         │ N
    ┌────┴──────────────────────────────────────┐
    │                                            │
┌───▼──────────┐                                │
│  student_tbl │◄───────────────────────────────┤
└───┬──────────┘                                │
    │ 1                                         │
    │                                           │
    │ N                                         │
    ├──────────────┬──────────────┬─────────────┼──────────────┬──────────────┐
    │              │              │             │              │              │
┌───▼────────┐ ┌──▼──────────┐ ┌─▼──────────┐ ┌▼─────────────┐ ┌▼──────────┐ ┌▼────────────────┐
│ vital_tbl  │ │health_status│ │record_tbl  │ │incident_report│ │bmi_history│ │year_progression │
└────────────┘ └─────────────┘ └────────────┘ └───────────────┘ └───────────┘ └─────────────────┘
                                                                                        │
                                                                                        │ N
                                                                                        │
                                                                                        │ 1
                                                                                ┌───────▼────────┐
                                                                                │ academic_year  │
                                                                                └────────────────┘

┌──────────────┐
│ medicines_tbl│
└──────┬───────┘
       │ 1
       │
       │ N
┌──────▼──────────────┐
│ medicine_requests   │
└──────┬──────────────┘
       │ N
       │
       │ 1
┌──────▼──────┐
│ student_tbl │
└─────────────┘

┌──────────────┐
│  admin_tbl   │  (Manages all records - implicit relationship)
└──────────────┘

┌──────────────┐
│ reminder_tbl │  (Standalone - broadcasts to all users)
└──────────────┘

┌──────────────────┐
│ password_resets  │  (Standalone - temporary tokens)
└──────────────────┘

┌──────────────┐
│ audit_logs   │  (Standalone - system logging)
└──────────────┘

┌──────────────┐
│ course_tbl   │  (Reference table)
└──────────────┘

┌──────────────┐
│ year_lvl_tbl │  (Reference table)
└──────────────┘
```

---

## **Key Relationships Explained**

### **1. Student-Centric Relationships**
- Each **student** can have:
  - Multiple **vital signs** records (health monitoring over time)
  - Multiple **health status** entries (health condition tracking)
  - Multiple **clinic visit records** (walk-in and emergency visits)
  - Multiple **incident reports** (accidents, injuries)
  - Multiple **medicine requests** (medication requests)
  - Multiple **BMI history** entries (BMI tracking over time)
  - Multiple **year progression** logs (academic progression tracking)

### **2. Medicine Management**
- Each **medicine** can be requested by multiple students
- Each **medicine request** links one student to one medicine
- This creates a many-to-many relationship through the `medicine_requests` junction table

### **3. Academic Year Tracking**
- Each **academic year** can have:
  - Multiple students enrolled
  - Multiple archived records (when year ends)
  - Multiple year progression logs
- Students are associated with their enrollment academic year

### **4. Archiving System**
- At year-end, active records are copied to archive tables
- Archive tables maintain relationship with `academic_year_id`
- Original records can be deleted or retained based on policy

### **5. System Administration**
- **Admin/Nurse** manages all student records (implicit relationship)
- **Audit logs** track all system activities
- **Reminders** are broadcast notifications (no direct FK)
- **Password resets** are temporary tokens for authentication

---

## **Database Constraints**

### **Primary Keys**
All tables have auto-incrementing integer primary keys.

### **Foreign Keys**
- `student_tbl.academic_year_id` → `academic_year.academic_year_id`
- `vital_tbl.student_id` → `student_tbl.student_id`
- `health_status_tbl.student_id` → `student_tbl.student_id`
- `record_tbl.student_id` → `student_tbl.student_id`
- `incident_report.student_id` → `student_tbl.student_id`
- `medicine_requests.student_id` → `student_tbl.student_id`
- `medicine_requests.medicine_id` → `medicines_tbl.medicine_id`
- `bmi_history.student_id` → `student_tbl.student_id`
- `year_progression_log.student_id` → `student_tbl.student_id`
- `year_progression_log.academic_year_id` → `academic_year.academic_year_id`
- All `archived_*` tables have FK to `academic_year.academic_year_id`

### **Unique Constraints**
- `student_tbl.google_id` - Unique Google OAuth ID
- `student_tbl.student_id` - Unique student ID number
- `academic_year.year_name` - Unique academic year name

### **Indexes**
- `password_resets`: Indexed on `email` and `token` for fast lookups
- `audit_logs`: Indexed on `timestamp`, `user_id`, `action_type`, `result`
- `medicine_requests`: Indexed on `student_id` and `medicine_id`

---

## **Cardinality Summary**

| Relationship | Type | Description |
|--------------|------|-------------|
| student_tbl → vital_tbl | 1:N | One student, many vital records |
| student_tbl → health_status_tbl | 1:N | One student, many health statuses |
| student_tbl → record_tbl | 1:N | One student, many clinic visits |
| student_tbl → incident_report | 1:N | One student, many incidents |
| student_tbl → bmi_history | 1:N | One student, many BMI records |
| student_tbl → year_progression_log | 1:N | One student, many progression logs |
| student_tbl → medicine_requests | 1:N | One student, many requests |
| medicines_tbl → medicine_requests | 1:N | One medicine, many requests |
| academic_year → student_tbl | 1:N | One year, many students |
| academic_year → year_progression_log | 1:N | One year, many progressions |
| academic_year → archived_* | 1:N | One year, many archived records |

---

## **Notes**

1. **Multi-Role System**: The system was migrated from student-only to support multiple roles (student, teaching_staff, faculty, department_head) via a `role` column in `user_tbl` (formerly `student_tbl`).

2. **Google OAuth**: Students can register/login using Google OAuth (`google_id`, `oauth_provider`, `is_google_user` fields).

3. **Year-End Processing**: The system supports automatic archiving of records at academic year-end, moving data to archive tables while preserving relationships.

4. **BMI Tracking**: BMI is calculated from vital signs (height/weight) and stored separately in `bmi_history` for historical tracking.

5. **Medicine Workflow**: Students request medicines → Nurse approves/denies → Stock is updated → Request is logged.

6. **Audit Trail**: All system activities are logged in `audit_logs` for compliance and security.

---

**Generated:** October 17, 2025  
**Database Version:** MariaDB 10.4.32  
**Schema Version:** 2025-10-08
