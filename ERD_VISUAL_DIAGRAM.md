# CKCM Clinic System - Visual ERD

## Entity Relationship Diagram (Mermaid Format)

Copy this code to any Mermaid viewer (like mermaid.live) to see the visual diagram:

```mermaid
erDiagram
    %% Core Entities
    ACADEMIC_YEAR ||--o{ STUDENT_TBL : "enrolls"
    ACADEMIC_YEAR ||--o{ YEAR_PROGRESSION_LOG : "tracks"
    ACADEMIC_YEAR ||--o{ ARCHIVED_STUDENTS : "archives"
    ACADEMIC_YEAR ||--o{ ARCHIVED_VITALS : "archives"
    ACADEMIC_YEAR ||--o{ ARCHIVED_HEALTH_STATUS : "archives"
    ACADEMIC_YEAR ||--o{ ARCHIVED_RECORDS : "archives"
    ACADEMIC_YEAR ||--o{ ARCHIVED_INCIDENTS : "archives"
    ACADEMIC_YEAR ||--o{ ARCHIVED_MEDICINE_REQUESTS : "archives"
    
    STUDENT_TBL ||--o{ VITAL_TBL : "has"
    STUDENT_TBL ||--o{ HEALTH_STATUS_TBL : "has"
    STUDENT_TBL ||--o{ RECORD_TBL : "has"
    STUDENT_TBL ||--o{ INCIDENT_REPORT : "has"
    STUDENT_TBL ||--o{ BMI_HISTORY : "has"
    STUDENT_TBL ||--o{ MEDICINE_REQUESTS : "requests"
    STUDENT_TBL ||--o{ YEAR_PROGRESSION_LOG : "progresses"
    
    MEDICINES_TBL ||--o{ MEDICINE_REQUESTS : "requested_in"
    
    %% Academic Year
    ACADEMIC_YEAR {
        int academic_year_id PK
        varchar year_name UK "e.g. 2024-2025"
        date start_date
        date end_date
        enum status "active, upcoming, ended"
        datetime created_at
        datetime updated_at
    }
    
    %% Student Table
    STUDENT_TBL {
        int user_id PK
        varchar google_id UK "Google OAuth"
        varchar oauth_provider
        tinyint is_google_user
        bigint student_id UK "Student ID Number"
        text password "Hashed"
        varchar first_name
        varchar middle_name
        varchar last_name
        text extension
        text email
        varchar gender
        date birthdate
        int age
        text birth_place
        text marital_status
        text address
        text religion
        text additional_info
        text department
        text year_level
        text profile_picture
        text eperson1_name
        bigint eperson1_phone
        text eperson1_relationship
        text eperson2_name
        bigint eperson2_phone
        text eperson2_relationship
        datetime datetime_recorded
        int academic_year_id FK
    }
    
    %% Admin/Nurse
    ADMIN_TBL {
        int admin_id PK
        text admin_username
        text admin_password
        varchar first_name
        varchar middle_name
        varchar last_name
        varchar admin_position
        text admin_pic
    }
    
    %% Vital Signs
    VITAL_TBL {
        int vital_id PK
        int student_id FK
        text blood_pressure
        text temperature
        text pulse_rate
        text respiratory_rate
        text height "cm"
        text weight "kg"
        datetime datetime_created
        text vital_status "new/old"
    }
    
    %% BMI History
    BMI_HISTORY {
        int bmi_history_id PK
        varchar student_id FK
        decimal bmi "5,2"
        varchar bmi_status "Underweight, Normal, etc"
        datetime date_recorded
    }
    
    %% Health Status
    HEALTH_STATUS_TBL {
        int health_status_id PK
        int student_id FK
        text health_status_name "Healthy, Sick, etc"
        text heal_status_status "new/old"
        datetime datetime_created
    }
    
    %% Clinic Records
    RECORD_TBL {
        int record_id PK
        text record_type "walk-in, emergency"
        bigint student_id FK
        date record_date
        time record_time
        text student_name
        text student_department
        text chief_complaint
        text treatment
        text medicine_taken
        datetime record_datetime
    }
    
    %% Incident Reports
    INCIDENT_REPORT {
        int incident_id PK
        bigint student_id FK
        date incident_date
        time incident_time
        varchar incident_type
        text description
        text action_taken
        varchar reported_by
        datetime created_at
    }
    
    %% Medicines
    MEDICINES_TBL {
        int medicine_id PK
        varchar medicine_name
        text medicine_description
        text medicine_pic
        int stocks
        datetime created_at
    }
    
    %% Medicine Requests
    MEDICINE_REQUESTS {
        int request_id PK
        int student_id FK
        int medicine_id FK
        int quantity
        text reason
        varchar status "pending, approved, denied"
        datetime requested_at
    }
    
    %% Year Progression
    YEAR_PROGRESSION_LOG {
        int log_id PK
        bigint student_id FK
        int academic_year_id FK
        varchar old_year_level
        varchar new_year_level
        datetime progression_date
        enum status "promoted, graduated, retained"
    }
    
    %% Reminders
    REMINDER_TBL {
        int reminder_id PK
        text reminder_title
        text reminder_type
        text reminder_description
        text reminder_pic
        datetime reminder_timedate_sched
        datetime reminder_timedate_expiration
        text reminder_status
        datetime reminder_datetime_created
    }
    
    %% Password Resets
    PASSWORD_RESETS {
        int id PK
        varchar email
        varchar token
        datetime expires_at
        timestamp created_at
    }
    
    %% Audit Logs
    AUDIT_LOGS {
        int log_id PK
        datetime timestamp
        varchar user_id
        varchar user_name
        enum user_type "admin, nurse, student, system"
        varchar action
        enum action_type "create, read, update, delete, etc"
        varchar target
        varchar target_id
        enum result "success, failed, error"
        varchar ip_address
        text user_agent
        text details
    }
    
    %% Reference Tables
    COURSE_TBL {
        int course_id PK
        varchar course_name
        varchar course_info
    }
    
    YEAR_LVL_TBL {
        int year_lvl_id PK
        varchar year_lvl_name "1st, 2nd, 3rd, 4th"
    }
    
    %% Archive Tables
    ARCHIVED_STUDENTS {
        int archive_id PK
        int academic_year_id FK
        int user_id
        bigint student_id
        varchar graduation_status "graduated, transferred, dropped, continuing"
        datetime archived_at
    }
    
    ARCHIVED_VITALS {
        int archive_vital_id PK
        int academic_year_id FK
        int vital_id
        int student_id
        datetime archived_at
    }
    
    ARCHIVED_HEALTH_STATUS {
        int archive_health_id PK
        int academic_year_id FK
        int health_status_id
        int student_id
        datetime archived_at
    }
    
    ARCHIVED_RECORDS {
        int archive_record_id PK
        int academic_year_id FK
        int record_id
        bigint student_id
        datetime archived_at
    }
    
    ARCHIVED_INCIDENTS {
        int archive_incident_id PK
        int academic_year_id FK
        int incident_id
        bigint student_id
        datetime archived_at
    }
    
    ARCHIVED_MEDICINE_REQUESTS {
        int archive_request_id PK
        int academic_year_id FK
        int request_id
        int student_id
        datetime archived_at
    }
```

---

## Simplified Core Relationships Diagram

```mermaid
erDiagram
    ACADEMIC_YEAR ||--o{ STUDENT_TBL : "enrolls"
    
    STUDENT_TBL ||--o{ VITAL_TBL : "has vitals"
    STUDENT_TBL ||--o{ BMI_HISTORY : "has BMI"
    STUDENT_TBL ||--o{ HEALTH_STATUS_TBL : "has status"
    STUDENT_TBL ||--o{ RECORD_TBL : "visits clinic"
    STUDENT_TBL ||--o{ INCIDENT_REPORT : "has incidents"
    STUDENT_TBL ||--o{ MEDICINE_REQUESTS : "requests"
    
    MEDICINES_TBL ||--o{ MEDICINE_REQUESTS : "requested"
    
    ADMIN_TBL }o--|| STUDENT_TBL : "manages"
    
    ACADEMIC_YEAR {
        int academic_year_id PK
        varchar year_name
        enum status
    }
    
    STUDENT_TBL {
        int user_id PK
        bigint student_id UK
        varchar first_name
        varchar last_name
        text email
        text department
        text year_level
        int academic_year_id FK
    }
    
    VITAL_TBL {
        int vital_id PK
        int student_id FK
        text blood_pressure
        text temperature
        text height
        text weight
    }
    
    BMI_HISTORY {
        int bmi_history_id PK
        varchar student_id FK
        decimal bmi
        varchar bmi_status
    }
    
    HEALTH_STATUS_TBL {
        int health_status_id PK
        int student_id FK
        text health_status_name
    }
    
    RECORD_TBL {
        int record_id PK
        bigint student_id FK
        text record_type
        text chief_complaint
        text treatment
    }
    
    INCIDENT_REPORT {
        int incident_id PK
        bigint student_id FK
        date incident_date
        text description
        text action_taken
    }
    
    MEDICINES_TBL {
        int medicine_id PK
        varchar medicine_name
        int stocks
    }
    
    MEDICINE_REQUESTS {
        int request_id PK
        int student_id FK
        int medicine_id FK
        int quantity
        varchar status
    }
    
    ADMIN_TBL {
        int admin_id PK
        text admin_username
        varchar admin_position
    }
```

---

## Database Flow Diagram

```mermaid
flowchart TD
    A[Student Registration] --> B[student_tbl]
    B --> C{Academic Year}
    C --> D[academic_year]
    
    B --> E[Health Monitoring]
    E --> F[vital_tbl]
    E --> G[bmi_history]
    E --> H[health_status_tbl]
    
    B --> I[Clinic Services]
    I --> J[record_tbl - Walk-in/Emergency]
    I --> K[incident_report]
    
    B --> L[Medicine System]
    L --> M[medicine_requests]
    M --> N[medicines_tbl]
    
    O[Nurse/Admin] --> P[admin_tbl]
    P --> Q[Manages All Records]
    Q --> B
    Q --> F
    Q --> J
    Q --> K
    Q --> M
    
    R[Year End Process] --> S[Archive System]
    S --> T[archived_students]
    S --> U[archived_vitals]
    S --> V[archived_records]
    S --> W[archived_incidents]
    S --> X[archived_medicine_requests]
    
    D --> S
    
    Y[System Logging] --> Z[audit_logs]
    P --> Z
    B --> Z
    
    AA[Notifications] --> AB[reminder_tbl]
    P --> AB
    
    AC[Password Recovery] --> AD[password_resets]
    B --> AD
```

---

## Medicine Request Workflow

```mermaid
sequenceDiagram
    participant S as Student
    participant MR as medicine_requests
    participant M as medicines_tbl
    participant N as Nurse/Admin
    participant AL as audit_logs
    
    S->>MR: Submit Request (medicine_id, quantity, reason)
    MR->>MR: Set status = 'pending'
    MR->>AL: Log request creation
    
    N->>MR: Review Request
    
    alt Approve Request
        N->>MR: Update status = 'approved'
        N->>M: Deduct stock quantity
        M->>M: Update stocks
        MR->>AL: Log approval
    else Deny Request
        N->>MR: Update status = 'denied'
        MR->>AL: Log denial
    end
    
    MR->>S: Notify status update
```

---

## Year-End Archiving Process

```mermaid
flowchart LR
    A[Academic Year Ends] --> B{Process Year End}
    
    B --> C[Copy student_tbl]
    C --> D[archived_students]
    
    B --> E[Copy vital_tbl]
    E --> F[archived_vitals]
    
    B --> G[Copy health_status_tbl]
    G --> H[archived_health_status]
    
    B --> I[Copy record_tbl]
    I --> J[archived_records]
    
    B --> K[Copy incident_report]
    K --> L[archived_incidents]
    
    B --> M[Copy medicine_requests]
    M --> N[archived_medicine_requests]
    
    D --> O[Link to academic_year_id]
    F --> O
    H --> O
    J --> O
    L --> O
    N --> O
    
    O --> P[Update Student Year Levels]
    P --> Q[year_progression_log]
    
    Q --> R[Create New Academic Year]
    R --> S[Set status = 'active']
```

---

## How to Use This Diagram

### **Option 1: View in Mermaid Live Editor**
1. Go to https://mermaid.live/
2. Copy any of the mermaid code blocks above
3. Paste into the editor
4. View and export as PNG/SVG

### **Option 2: View in VS Code**
1. Install "Markdown Preview Mermaid Support" extension
2. Open this file in VS Code
3. Press `Ctrl+Shift+V` to preview

### **Option 3: View in GitHub**
1. Push this file to GitHub
2. GitHub automatically renders Mermaid diagrams

### **Option 4: Export to Image**
Use online tools like:
- https://mermaid.ink/
- https://kroki.io/
- Mermaid CLI: `mmdc -i ERD_VISUAL_DIAGRAM.md -o erd.png`

---

## Legend

### Relationship Symbols
- `||--o{` : One to Many (1:N)
- `||--||` : One to One (1:1)
- `}o--||` : Many to One (N:1)
- `}o--o{` : Many to Many (N:M)

### Key Types
- **PK** = Primary Key
- **FK** = Foreign Key
- **UK** = Unique Key

### Status Values
- **Academic Year**: active, upcoming, ended
- **Medicine Request**: pending, approved, denied
- **Year Progression**: promoted, graduated, retained
- **Graduation Status**: graduated, transferred, dropped, continuing

---

**Generated:** October 17, 2025  
**Database:** ckcmclinic_db  
**Total Tables:** 22 (16 active + 6 archive)
