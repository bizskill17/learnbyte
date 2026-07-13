# LearnByte Feature Audit

## Scope

This audit covers the current repository in `learnbyte/` only. It does not assume any external WordPress theme, custom plugin, database, or hosting behavior unless that behavior is explicitly implemented in this codebase.

## Audit Constraints

- No code or schema changes were made during this audit.
- End-to-end WordPress execution could not be completed in this workspace because:
  - no runnable WordPress install is present in the repository;
  - `php` is not available on `PATH`, so PHP syntax checks could not be executed locally;
  - frontend and admin flows therefore had to be verified by code-path inspection rather than live browser submission.

## Repository Summary

- Admin UI exists for:
  - plugin settings;
  - school creation/listing;
  - Learning Byte listing;
  - Learning Byte create/edit;
- Frontend standalone pages exist for:
  - home;
  - schools;
  - feed;
  - dashboard;
  - courses;
  - leaderboard;
  - certificates;
- Core persistence exists for:
  - organizations;
  - schools;
  - Learning Bytes;
  - categories;
  - questions;
  - attempts;
  - progress;
  - scores;
  - courses;
  - certificates;
  - memberships;

## Feature Inventory

| Module | Status | Evidence | Notes |
| --- | --- | --- | --- |
| Organizations | Partially Working | Table exists and default org is seeded in `includes/class-learnbyte-db.php`. Schools always save with `org_id = 1` in `admin/class-learnbyte-admin.php`. | No organization admin UI, editing, listing, switching, or multi-organization workflows. |
| Schools | Partially Working | School create/list admin screen and public schools page exist. | Schools can be created and listed, but not edited or deleted. Private schools are not shown on the public schools page. |
| School branding | Partially Working | School branding fields exist for colors, logo, banner, button, header. Frontend theme variables consume them. | Branding is only configurable at school creation time in the current UI; no edit flow for existing schools. |
| Learning Bytes | Fully Working | Admin list, create, edit, status, plan, content, read time, category, and question save paths exist. Feed displays saved bytes by school. | Core CRUD for create and edit is present and coherent. |
| Categories | Partially Working | Categories are saved into `learnbyte_byte_cats`, shown in the feed, and used in score aggregation. | No dedicated category master, taxonomy, filtering UI, validation, slugging, or category management. |
| Learning feed | Partially Working | School feed renders bytes vertically with metadata, lock state, Read More, result summary, and actions. | `Completed` status is defined but not actually used. Locked bytes show preview-only rather than the full visible content standard. |
| Audio reader | Partially Working | Browser speech synthesis, speed selector, pause/resume behavior, and stop button exist in `assets/js/public.js`. | Browser-dependent, no fallback beyond alert, and action set does not match the current standard exactly because `Stop` exists and `Resume` is only a toggled label. |
| Assessments | Partially Working | Question save/load/submit flows exist with auto-grading and score calculation. | Admin UI only supports one question per Learning Byte although schema supports multiple. Guest users can open a quiz but cannot submit it. |
| Attempts | Partially Working | Each submission inserts a row into `learnbyte_attempts`; latest attempt is shown in the feed. | No admin reporting UI, no learner attempt history screen, and no retention/analytics tooling. |
| Progress | Partially Working | Progress rows track read/audio/assessment start, best score, pass flag, and timestamps. | Guest progress is not persisted. `completed` is allowed in schema but never meaningfully set by the current flows. |
| Skill scoring | Partially Working | Category scores are aggregated into `learnbyte_scores` and displayed in the sidebar/dashboard shell. | No broader skills screen beyond summary cards, and score logic depends on best-attempt deltas only. |
| Leaderboards | Present but Broken | Table-free placeholder page exists via shortcode only. | No leaderboard calculation, query, ranking, or display implementation. |
| Courses | Partially Working | Course tables exist and the frontend page can list course rows if they already exist. | No admin create/edit UI, no learner enrollment/progression, and no course-item rendering in frontend. |
| Certificates | Present but Broken | Certificates table exists and a placeholder frontend page exists. | No issuance flow, verification flow, admin UI, learner certificate listing, or course completion linkage. |
| Subscription plans | Partially Working | Plan names (`free`, `go`, `plus`, `pro`) are modeled and enforced for byte access. | No membership admin UI, checkout, assignment, expiration management UI, or plan management module. |
| User roles | Not Implemented | All admin features rely on `manage_options`; no custom roles/capabilities are registered. | No learner/admin/editor role model beyond default WordPress capabilities. |
| Access control | Partially Working | Nonces and `current_user_can('manage_options')` are used in admin post handlers; plan-gating exists on frontend bytes. | Access is coarse-grained. There is no module-specific capability model, school-level administration, or organization-level access separation. |
| GitHub updater | Present but Broken | GitHub release check is implemented in `includes/class-learnbyte-github-updater.php`. | Uses GitHub `zipball_url`, which typically downloads a repo-generated archive folder name rather than a stable `learnbyte/` plugin folder. `plugins_api` returns no metadata. Private repo downloads may still fail during package retrieval even if release lookup succeeds. |
| Database migrations | Partially Working | Uses `dbDelta`, legacy question migration, legacy byte repair, and version options. | Upgrade logic is not fully isolated to versioned upgrade paths. `create_tables()` is also called from byte creation, which is unnecessary. Version constants are inconsistent with the plugin header. |

## Requested Functional Tests

These scenarios were audited from code but not executed live in WordPress because the repository does not contain a runnable site and the local environment does not expose PHP.

| Scenario | Audit Result | Basis |
| --- | --- | --- |
| Create a Learning Byte | Likely works | Admin form posts to `learnbyte_add_byte`, sanitizes input, inserts byte, saves related categories/question, redirects with success. |
| Edit a Learning Byte | Likely works | Existing byte loads into the same admin form and updates via `learnbyte_update_byte`. |
| Save a question | Likely works | `save_related()` validates one question with at least two options and persists to `learnbyte_questions_v2`. |
| Display question on frontend | Likely works | Feed buttons call `learnbyte_get_quiz`, which returns question payload and renders a quiz card in JS. |
| Submit a correct answer | Likely works | `learnbyte_submit_quiz` grades exact matches, inserts attempt, updates progress, returns `passed`. |
| Submit an incorrect answer | Likely works | Same path returns `retry_required` when the score threshold is not met. |
| Display the byte in the correct school | Likely works | Feed query filters by `school_id` from the request and bytes store `school_id` explicitly. |
| Refresh and retain progress | Partially verified | Logged-in progress is stored in `learnbyte_progress`, but there is no live runtime verification here. Guest progress is not retained server-side. |

## Functions Registered More Than Once

No function or method was found registered more than once to the same hook or shortcode in the current repository.

Important distinction:

- `LearnByte_Post_Types::register()` is called directly on activation and also hooked to `init` through `LearnByte_Post_Types::init()`, but it is not double-registered to the same hook.
- `LearnByte_Activator::sync_pages(false)` runs on activation and again on plugin load when the stored pages version differs, but this is execution in different lifecycle paths, not duplicate hook registration.

## Duplicate or Obsolete Code

- `readme.txt` contains a duplicated `== Changelog ==` section.
- `learnbyte-v1.3.7/.gitattributes` is a nested packaging artifact inside the plugin root and is not referenced by runtime code.
- `public/` exists as an empty directory and is not referenced by the plugin.
- `lb_blank_template` custom post type is registered but not used anywhere else in the repository.
- Legacy-question migration support remains in `includes/class-learnbyte-db.php` even though normal runtime now writes only to `learnbyte_questions_v2`. This is transitional rather than harmful, but it is legacy support code.

## Database Upgrade Code Running Unnecessarily

- `LearnByte_DB::create_tables()` is called inside `LearnByte_Admin::add_byte()`. Creating a Learning Byte should not run table-creation logic on each save.
- `LearnByte_DB::repair_legacy_bytes()` runs inside `plugins_loaded` whenever `learnbyte_db_version` differs from `LEARNBYTE_DB_VERSION`.
- `LearnByte_Activator::sync_pages(false)` runs inside `plugins_loaded` whenever `learnbyte_pages_version` differs from `LEARNBYTE_VERSION`.
- The plugin header says `Version: 1.3.7`, but `LEARNBYTE_VERSION` and `LEARNBYTE_DB_VERSION` are both still set to `1.3.6`. This mismatch can prevent intended version-based upgrade logic from aligning with the shipped release number.

