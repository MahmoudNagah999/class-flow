# Database ERD

```mermaid
erDiagram
    USERS ||--|| TENANT_USERS : belongs_to
    TENANTS ||--o{ TENANT_USERS : contains

    USERS {
        bigint id PK
        string name
        string email UK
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
```

`tenant_users.user_id` is unique, so an account can belong to only one workspace.
The composite (`tenant_id`, `user_id`) is also unique, and both foreign keys cascade on
delete. Existing users receive a workspace when the tenancy migration runs.

Future tenant-owned models should use `App\Models\Concerns\BelongsToTenant`. No
domain-specific tenant-owned tables exist yet.
