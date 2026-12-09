# Database ERD

The entity relationship diagram for ClassFlow will be documented here.

> **Placeholder:** the ERD content is provided separately and will be added to this file.

When the diagram is available, include it as a Mermaid `erDiagram` block so it renders on
GitHub, for example:

````markdown
```mermaid
erDiagram
    USERS ||--o{ STUDENTS : manages
```
````

Alongside the diagram, document:

- the tenant model and which tables are tenant-scoped;
- primary keys, foreign keys, and unique constraints;
- enums and status columns and where they are defined in `app/Enums`;
- soft deletes and audit columns.
