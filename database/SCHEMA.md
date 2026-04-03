# EventLink Database Schema

## Core Entities

### 1. Users

- Represents individual users who can log into the system
- Can belong to multiple organisations with different roles
- Can either be a organiser, client, sponsor, exhibitor, visitor, crew, or partner.

### 2. Organisations

- Companies or entities that organize events
- Can have multiple users (team members)
- Owns events

### 3. Events

- Core entity representing an event
- Belongs to an organisation
- Has multiple stakeholders, tasks, and communications

### 4. Teams

- Internal team members for an event
- Links users to events with specific roles

### 5. Clients

- External clients for an event
- Contains contact information and requirements

### 6. Sponsors

- Event sponsors with sponsorship details
- Tracks sponsorship tiers and benefits

### 7. Exhibitors

- Vendors/exhibitors participating in the event
- Booth assignments and requirements

### 8. Crews

- External crew members or crew companies
- Assigned to specific event tasks

### 9. Tasks

- Action items for events
- Can be assigned to any stakeholder type
- Has status tracking and due dates

### 10. Communications

- Messages/updates between organisers and stakeholders
- Supports threads and attachments

### 11. Venues

- Event locations
- Can be reused across multiple events

### 12. Documents

- File attachments for events
- Contracts, floor plans, schedules, etc.

---

## Example Schema Design

### users

| Column            | Type         | Description                  |
| ----------------- | ------------ | ---------------------------- |
| id                | bigint (PK)  | Primary key                  |
| name              | varchar(255) | User's full name             |
| email             | varchar(255) | Unique email address         |
| email_verified_at | timestamp    | Email verification timestamp |
| password          | varchar(255) | Hashed password              |
| phone             | varchar(20)  | Contact phone number         |
| avatar_url        | varchar(255) | Profile picture URL          |
| created_at        | timestamp    | Record creation time         |
| updated_at        | timestamp    | Record update time           |

### organisations

| Column      | Type         | Description                                  |
| ----------- | ------------ | -------------------------------------------- |
| id          | bigint (PK)  | Primary key                                  |
| name        | varchar(255) | Organisation name                            |
| slug        | varchar(255) | URL-friendly identifier                      |
| description | text         | Organisation description                     |
| logo_url    | varchar(255) | Organisation logo                            |
| website     | varchar(255) | Company website                              |
| industry    | varchar(100) | Industry type                                |
| size        | enum         | Company size (small/medium/large/enterprise) |
| created_at  | timestamp    | Record creation time                         |
| updated_at  | timestamp    | Record update time                           |

### events

| Column              | Type          | Description                                              |
| ------------------- | ------------- | -------------------------------------------------------- |
| id                  | bigint (PK)   | Primary key                                              |
| organisation_id     | bigint (FK)   | Organisation that owns the event                         |
| name                | varchar(255)  | Event name                                               |
| slug                | varchar(255)  | URL-friendly identifier                                  |
| description         | text          | Event description                                        |
| type                | varchar(100)  | Event type (conference/concert/exhibition/etc)           |
| status              | enum          | Event status (draft/planning/active/completed/cancelled) |
| start_date          | datetime      | Event start date and time                                |
| end_date            | datetime      | Event end date and time                                  |
| venue_id            | bigint (FK)   | Event venue                                              |
| expected_attendance | integer       | Expected number of attendees                             |
| budget              | decimal(12,2) | Total event budget                                       |
| cover_image_url     | varchar(255)  | Event cover image                                        |
| created_at          | timestamp     | Record creation time                                     |
| updated_at          | timestamp     | Record update time                                       |

### teams (event_users pivot)

| Column           | Type         | Description                                           |
| ---------------- | ------------ | ----------------------------------------------------- |
| id               | bigint (PK)  | Primary key                                           |
| event_id         | bigint (FK)  | Event reference                                       |
| user_id          | bigint (FK)  | User reference                                        |
| role             | varchar(100) | Role in the event (coordinator/manager/assistant/etc) |
| responsibilities | text         | Specific responsibilities                             |
| access_level     | enum         | Permission level (admin/write/read)                   |
| joined_at        | timestamp    | When user joined the event team                       |
| created_at       | timestamp    | Record creation time                                  |
| updated_at       | timestamp    | Record update time                                    |

### clients

| Column          | Type         | Description                                    |
| --------------- | ------------ | ---------------------------------------------- |
| id              | bigint (PK)  | Primary key                                    |
| event_id        | bigint (FK)  | Event reference                                |
| company_name    | varchar(255) | Client company name                            |
| contact_name    | varchar(255) | Primary contact person                         |
| email           | varchar(255) | Contact email                                  |
| phone           | varchar(20)  | Contact phone                                  |
| requirements    | text         | Client requirements                            |
| contract_status | enum         | Contract status (negotiating/signed/cancelled) |
| payment_status  | enum         | Payment status (pending/partial/paid)          |
| notes           | text         | Internal notes                                 |
| created_at      | timestamp    | Record creation time                           |
| updated_at      | timestamp    | Record update time                             |

### sponsors

| Column                  | Type          | Description                        |
| ----------------------- | ------------- | ---------------------------------- |
| id                      | bigint (PK)   | Primary key                        |
| event_id                | bigint (FK)   | Event reference                    |
| company_name            | varchar(255)  | Sponsor company name               |
| contact_name            | varchar(255)  | Primary contact person             |
| email                   | varchar(255)  | Contact email                      |
| phone                   | varchar(20)   | Contact phone                      |
| sponsorship_tier        | enum          | Tier (platinum/gold/silver/bronze) |
| amount                  | decimal(10,2) | Sponsorship amount                 |
| benefits                | json          | List of sponsorship benefits       |
| logo_url                | varchar(255)  | Sponsor logo                       |
| website                 | varchar(255)  | Sponsor website                    |
| payment_status          | enum          | Payment status                     |
| visibility_requirements | text          | Logo placement, mentions, etc      |
| created_at              | timestamp     | Record creation time               |
| updated_at              | timestamp     | Record update time                 |

### exhibitors

| Column             | Type         | Description              |
| ------------------ | ------------ | ------------------------ |
| id                 | bigint (PK)  | Primary key              |
| event_id           | bigint (FK)  | Event reference          |
| company_name       | varchar(255) | Exhibitor company name   |
| contact_name       | varchar(255) | Primary contact person   |
| email              | varchar(255) | Contact email            |
| phone              | varchar(20)  | Contact phone            |
| booth_number       | varchar(50)  | Assigned booth number    |
| booth_size         | varchar(50)  | Booth dimensions         |
| setup_requirements | text         | Special setup needs      |
| products_services  | text         | What they're exhibiting  |
| staff_count        | integer      | Number of staff at booth |
| payment_status     | enum         | Payment status           |
| check_in_status    | boolean      | Has checked in at event  |
| created_at         | timestamp    | Record creation time     |
| updated_at         | timestamp    | Record update time       |

### crews

| Column             | Type          | Description                                       |
| ------------------ | ------------- | ------------------------------------------------- |
| id                 | bigint (PK)   | Primary key                                       |
| event_id           | bigint (FK)   | Event reference                                   |
| company_name       | varchar(255)  | Crew company (if applicable)                      |
| contact_name       | varchar(255)  | Crew lead name                                    |
| email              | varchar(255)  | Contact email                                     |
| phone              | varchar(20)   | Contact phone                                     |
| crew_type          | varchar(100)  | Type (audio/video/lighting/security/catering/etc) |
| crew_size          | integer       | Number of crew members                            |
| rate               | decimal(10,2) | Hourly/daily rate                                 |
| schedule           | json          | Working schedule                                  |
| equipment_provided | text          | Equipment they're bringing                        |
| requirements       | text          | What they need from venue                         |
| created_at         | timestamp     | Record creation time                              |
| updated_at         | timestamp     | Record update time                                |

### tasks

| Column          | Type         | Description                                      |
| --------------- | ------------ | ------------------------------------------------ |
| id              | bigint (PK)  | Primary key                                      |
| event_id        | bigint (FK)  | Event reference                                  |
| title           | varchar(255) | Task title                                       |
| description     | text         | Task details                                     |
| assignable_type | varchar(100) | Polymorphic type (User/Client/Sponsor/etc)       |
| assignable_id   | bigint       | Polymorphic ID                                   |
| assigned_by     | bigint (FK)  | User who assigned the task                       |
| priority        | enum         | Priority (low/medium/high/urgent)                |
| status          | enum         | Status (pending/in_progress/completed/cancelled) |
| due_date        | datetime     | Task deadline                                    |
| completed_at    | timestamp    | Completion timestamp                             |
| notes           | text         | Additional notes                                 |
| created_at      | timestamp    | Record creation time                             |
| updated_at      | timestamp    | Record update time                               |

### communications

| Column         | Type         | Description                    |
| -------------- | ------------ | ------------------------------ |
| id             | bigint (PK)  | Primary key                    |
| event_id       | bigint (FK)  | Event reference                |
| thread_id      | bigint       | Thread identifier for grouping |
| sender_type    | varchar(100) | Polymorphic type               |
| sender_id      | bigint       | Polymorphic ID                 |
| recipient_type | varchar(100) | Polymorphic type               |
| recipient_id   | bigint       | Polymorphic ID                 |
| subject        | varchar(255) | Message subject                |
| message        | text         | Message content                |
| read_at        | timestamp    | When message was read          |
| attachments    | json         | File attachments               |
| created_at     | timestamp    | Record creation time           |
| updated_at     | timestamp    | Record update time             |

### venues

| Column         | Type          | Description          |
| -------------- | ------------- | -------------------- |
| id             | bigint (PK)   | Primary key          |
| name           | varchar(255)  | Venue name           |
| address        | varchar(500)  | Street address       |
| city           | varchar(100)  | City                 |
| state_province | varchar(100)  | State/Province       |
| country        | varchar(100)  | Country              |
| postal_code    | varchar(20)   | Postal/ZIP code      |
| latitude       | decimal(10,8) | GPS latitude         |
| longitude      | decimal(11,8) | GPS longitude        |
| capacity       | integer       | Maximum capacity     |
| facilities     | json          | Available facilities |
| contact_name   | varchar(255)  | Venue contact        |
| contact_email  | varchar(255)  | Contact email        |
| contact_phone  | varchar(20)   | Contact phone        |
| notes          | text          | Special notes        |
| created_at     | timestamp     | Record creation time |
| updated_at     | timestamp     | Record update time   |

### documents

| Column          | Type         | Description                     |
| --------------- | ------------ | ------------------------------- |
| id              | bigint (PK)  | Primary key                     |
| event_id        | bigint (FK)  | Event reference                 |
| uploadable_type | varchar(100) | Polymorphic type (who uploaded) |
| uploadable_id   | bigint       | Polymorphic ID                  |
| name            | varchar(255) | Document name                   |
| file_path       | varchar(500) | Storage path                    |
| file_size       | integer      | File size in bytes              |
| mime_type       | varchar(100) | File MIME type                  |
| category        | varchar(100) | Document category               |
| description     | text         | Document description            |
| version         | integer      | Version number                  |
| created_at      | timestamp    | Record creation time            |
| updated_at      | timestamp    | Record update time              |

---

## Relationship Summary

### One-to-Many Relationships

- Organisation → Events
- Organisation → Users (through pivot)
- Event → Teams
- Event → Clients
- Event → Sponsors
- Event → Exhibitors
- Event → Crews
- Event → Tasks
- Event → Communications
- Event → Documents
- Venue → Events

### Many-to-Many Relationships

- Users ↔ Organisations (with roles)
- Users ↔ Events (teams pivot)

### Polymorphic Relationships

- Tasks → assignable (User, Client, Sponsor, Exhibitor, Crew)
- Communications → sender/recipient (User, Client, Sponsor, Exhibitor, Crew)
- Documents → uploadable (User, Client, Sponsor, Exhibitor, Crew)
