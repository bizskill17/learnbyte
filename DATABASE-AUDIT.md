# LearnByte Database Audit

## Scope

This file documents the database schema implied by `includes/class-learnbyte-db.php`. Because there is no live database dump in this repository, the table and column inventory below is derived from the canonical `dbDelta()` definitions and helper mappings in the code.

## Table Map

| Logical Key | Table Name Pattern |
| --- | --- |
| `orgs` | `{prefix}learnbyte_orgs` |
| `schools` | `{prefix}learnbyte_schools` |
| `bytes` | `{prefix}learnbyte_bytes` |
| `byte_cats` | `{prefix}learnbyte_byte_cats` |
| `questions` | `{prefix}learnbyte_questions_v2` |
| `legacy_questions` | `{prefix}learnbyte_questions` |
| `attempts` | `{prefix}learnbyte_attempts` |
| `progress` | `{prefix}learnbyte_progress` |
| `scores` | `{prefix}learnbyte_scores` |
| `courses` | `{prefix}learnbyte_courses` |
| `course_items` | `{prefix}learnbyte_course_items` |
| `certs` | `{prefix}learnbyte_certificates` |
| `memberships` | `{prefix}learnbyte_memberships` |

## Tables and Columns

### `{prefix}learnbyte_orgs`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `name` | `VARCHAR(190) NOT NULL` |
| `logo_id` | `BIGINT UNSIGNED NULL` |
| `primary_color` | `VARCHAR(20) DEFAULT '#6d5dfc'` |
| `secondary_color` | `VARCHAR(20) DEFAULT '#8b7cff'` |
| `accent_color` | `VARCHAR(20) DEFAULT '#18b981'` |
| `created_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

### `{prefix}learnbyte_schools`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `org_id` | `BIGINT UNSIGNED NOT NULL DEFAULT 1` |
| `name` | `VARCHAR(190) NOT NULL` |
| `description` | `TEXT NULL` |
| `logo_id` | `BIGINT UNSIGNED NULL` |
| `banner_id` | `BIGINT UNSIGNED NULL` |
| `primary_color` | `VARCHAR(20) DEFAULT '#6d5dfc'` |
| `secondary_color` | `VARCHAR(20) DEFAULT '#8b7cff'` |
| `accent_color` | `VARCHAR(20) DEFAULT '#18b981'` |
| `button_color` | `VARCHAR(20) DEFAULT '#6d5dfc'` |
| `header_color` | `VARCHAR(20) DEFAULT '#ffffff'` |
| `visibility` | `VARCHAR(30) DEFAULT 'public'` |
| `created_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- secondary key on `org_id`

### `{prefix}learnbyte_bytes`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `school_id` | `BIGINT UNSIGNED NOT NULL DEFAULT 1` |
| `title` | `VARCHAR(255) NOT NULL` |
| `content` | `LONGTEXT NOT NULL` |
| `visibility` | `VARCHAR(30) DEFAULT 'free'` |
| `plan_required` | `VARCHAR(30) DEFAULT 'free'` |
| `status` | `VARCHAR(30) DEFAULT 'published'` |
| `difficulty` | `VARCHAR(30) DEFAULT 'easy'` |
| `read_minutes` | `INT DEFAULT 2` |
| `questions_count` | `INT DEFAULT 0` |
| `created_by` | `BIGINT UNSIGNED NULL` |
| `created_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- secondary keys on `school_id`, `visibility`, `status`

### `{prefix}learnbyte_byte_cats`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `byte_id` | `BIGINT UNSIGNED NOT NULL` |
| `category` | `VARCHAR(120) NOT NULL` |
| `weight` | `DECIMAL(5,2) DEFAULT 100.00` |

Indexes:

- primary key on `id`
- secondary keys on `byte_id`, `category`

### `{prefix}learnbyte_questions_v2`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `byte_id` | `BIGINT UNSIGNED NOT NULL` |
| `question` | `TEXT NOT NULL` |
| `type` | `VARCHAR(40) DEFAULT 'single'` |
| `options` | `LONGTEXT NULL` |
| `correct` | `LONGTEXT NULL` |
| `points` | `INT DEFAULT 1` |
| `sort_order` | `INT DEFAULT 0` |

Indexes:

- primary key on `id`
- secondary key on `byte_id`

### `{prefix}learnbyte_attempts`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL` |
| `byte_id` | `BIGINT UNSIGNED NOT NULL` |
| `score` | `DECIMAL(8,2) DEFAULT 0` |
| `max_score` | `DECIMAL(8,2) DEFAULT 0` |
| `passed` | `TINYINT(1) DEFAULT 0` |
| `answers` | `LONGTEXT NULL` |
| `created_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- secondary key on `(user_id, byte_id)`

### `{prefix}learnbyte_progress`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL` |
| `byte_id` | `BIGINT UNSIGNED NOT NULL` |
| `status` | `VARCHAR(40) DEFAULT 'not_started'` |
| `reading_started_at` | `DATETIME NULL` |
| `audio_started_at` | `DATETIME NULL` |
| `assessment_started_at` | `DATETIME NULL` |
| `last_attempt_id` | `BIGINT UNSIGNED NULL` |
| `best_score` | `DECIMAL(8,2) DEFAULT 0` |
| `best_max_score` | `DECIMAL(8,2) DEFAULT 0` |
| `passed` | `TINYINT(1) DEFAULT 0` |
| `completed_at` | `DATETIME NULL` |
| `updated_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- unique key on `(user_id, byte_id)`
- secondary key on `status`

### `{prefix}learnbyte_scores`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL` |
| `school_id` | `BIGINT UNSIGNED NOT NULL` |
| `category` | `VARCHAR(120) NOT NULL` |
| `score_sum` | `DECIMAL(10,2) DEFAULT 0` |
| `max_sum` | `DECIMAL(10,2) DEFAULT 0` |
| `updated_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- unique key on `(user_id, school_id, category)`

### `{prefix}learnbyte_courses`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `school_id` | `BIGINT UNSIGNED NOT NULL` |
| `title` | `VARCHAR(255) NOT NULL` |
| `description` | `TEXT NULL` |
| `plan_required` | `VARCHAR(30) DEFAULT 'free'` |
| `status` | `VARCHAR(30) DEFAULT 'published'` |
| `certificate_enabled` | `TINYINT(1) DEFAULT 1` |
| `pass_percent` | `INT DEFAULT 80` |
| `created_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- secondary key on `school_id`

### `{prefix}learnbyte_course_items`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `course_id` | `BIGINT UNSIGNED NOT NULL` |
| `byte_id` | `BIGINT UNSIGNED NOT NULL` |
| `sort_order` | `INT DEFAULT 0` |

Indexes:

- primary key on `id`
- secondary key on `course_id`
- unique key on `(course_id, byte_id)`

### `{prefix}learnbyte_certificates`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL` |
| `course_id` | `BIGINT UNSIGNED NOT NULL` |
| `cert_no` | `VARCHAR(100) NOT NULL` |
| `verification_code` | `VARCHAR(100) NOT NULL` |
| `status` | `VARCHAR(30) DEFAULT 'valid'` |
| `issued_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |

Indexes:

- primary key on `id`
- unique key on `verification_code`

### `{prefix}learnbyte_memberships`

| Column | Type / Default |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, primary key, auto increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL` |
| `school_id` | `BIGINT UNSIGNED NOT NULL` |
| `plan_name` | `VARCHAR(30) DEFAULT 'free'` |
| `status` | `VARCHAR(30) DEFAULT 'active'` |
| `starts_at` | `DATETIME DEFAULT CURRENT_TIMESTAMP` |
| `expires_at` | `DATETIME NULL` |

Indexes:

- primary key on `id`
- unique key on `(user_id, school_id)`

## Upgrade and Migration Paths

### Current upgrade triggers

- Activation:
  - `LearnByte_DB::create_tables()`
  - seeds default org and school if missing
- Runtime on `plugins_loaded` when `learnbyte_db_version !== LEARNBYTE_DB_VERSION`:
  - `LearnByte_DB::create_tables()`
  - `LearnByte_DB::repair_legacy_bytes()`
  - updates `learnbyte_db_version`

### Legacy support still present

- `legacy_questions` maps to `{prefix}learnbyte_questions`
- `migrate_legacy_questions()` copies usable rows into `{prefix}learnbyte_questions_v2` if the new table does not yet contain a question for that byte
- `compatible_insert()` allows inserts that skip unavailable columns on older installations during transitional upgrades

## Audit Findings

- The canonical questions table is `learnbyte_questions_v2`, not `learnbyte_questions`.
- The schema includes substantial foundations for organizations, courses, certificates, and memberships, but the current repository exposes only partial application-layer support for those tables.
- No foreign key constraints are declared in the plugin schema. Integrity is maintained in application code only.
- The plugin uses version options for upgrades, but the plugin header version and the `LEARNBYTE_VERSION`/`LEARNBYTE_DB_VERSION` constants are currently inconsistent.

