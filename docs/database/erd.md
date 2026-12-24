# Database ERD

```mermaid
erDiagram
    USERS |o--o| TENANT_USERS : belongs_to
    TENANTS ||--o{ TENANT_USERS : contains
    TENANTS ||--o{ TEACHING_GROUPS : owns
    TEACHING_GROUPS ||--o{ SCHEDULES : has
    TEACHING_GROUPS ||--o{ CLASS_SESSIONS : has
    SCHEDULES ||--o{ CLASS_SESSIONS : generates
    CLASS_SESSIONS ||--o{ CLASS_SESSIONS : replaces
    CLASS_SESSIONS ||--o{ ATTENDANCES : records
    ENROLLMENTS ||--o{ ATTENDANCES : participates

    USERS {
        bigint id PK
        string name
        string email UK
        boolean is_platform_admin
    }

    TENANTS {
        bigint id PK
        string name
    }

    TENANT_USERS {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK
        timestamp created_at
        timestamp updated_at
    }

    SCHEDULES {
        bigint id PK
        bigint tenant_id FK
        bigint teaching_group_id FK
        string recurrence
        integer interval
        json weekdays
        date starts_on
        date ends_on
        time start_time
        time end_time
    }

    CLASS_SESSIONS {
        bigint id PK
        bigint tenant_id FK
        bigint teaching_group_id FK
        bigint schedule_id FK
        string type
        bigint original_session_id FK
        timestamp starts_at
        timestamp ends_at
        string status
    }

    ATTENDANCES {
        bigint id PK
        bigint tenant_id FK
        bigint session_id FK
        bigint enrollment_id FK
        string status
        boolean chargeable
        timestamp recorded_at
    }
```

Session types are `regular`, `makeup`, and `extra`. A makeup session may reference an
original session from the same tenant and teaching group; deleting the original clears
that reference.

`tenant_users.user_id` is unique, so an account can belong to only one workspace.
The composite (`tenant_id`, `user_id`) is also unique, and both foreign keys cascade on
delete. Existing users receive a workspace when the tenancy migration runs. Platform admins
(`users.is_platform_admin`) do not receive a workspace.

Future tenant-owned models should use `App\Models\Concerns\BelongsToTenant`. No
domain-specific tenant-owned tables exist yet.
