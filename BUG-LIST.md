# LearnByte Bug List

## High Priority

### 1. GitHub updater is unlikely to perform a safe WordPress self-update

Severity: High

Evidence:

- `includes/class-learnbyte-github-updater.php` uses GitHub release `zipball_url` as the package source.
- GitHub zipballs normally unpack into a generated repository archive folder name, not a stable `learnbyte/` plugin folder.

Impact:

- WordPress plugin updates can fail, unpack into an unexpected directory name, or not preserve the required `learnbyte` folder structure.

### 2. Release/version mismatch breaks reliable upgrade bookkeeping

Severity: High

Evidence:

- `learnbyte.php` plugin header says `Version: 1.3.7`.
- `LEARNBYTE_VERSION` is still `1.3.6`.
- `LEARNBYTE_DB_VERSION` is still `1.3.6`.

Impact:

- Page and database upgrade checks do not align with the shipped release number.
- Administrators may believe 1.3.7 upgrade logic ran when the version-gated constants still represent 1.3.6.

## Medium Priority

### 3. Table creation logic runs during Learning Byte creation

Severity: Medium

Evidence:

- `admin/class-learnbyte-admin.php` calls `LearnByte_DB::create_tables()` inside `add_byte()`.

Impact:

- Schema creation/migration code is executed during ordinary content creation, which is unnecessary and increases operational risk.

### 4. `Completed` status is modeled but not used by the current learner flow

Severity: Medium

Evidence:

- `includes/class-learnbyte-ajax.php` allows `completed`.
- Frontend and AJAX paths only set `in_progress`, `assessment_pending`, `passed`, and `retry_required`.

Impact:

- The documented status model is not fully implemented.
- Reports and UI can never truthfully show a separate completed-but-not-passed state.

### 5. Organizations are not truly implemented beyond the schema

Severity: Medium

Evidence:

- `learnbyte_orgs` exists and is seeded.
- School creation hardcodes `org_id => 1`.
- No organization CRUD or selection exists in admin or frontend.

Impact:

- The product rule "Every organization can contain multiple schools" is not yet usable in practice.

### 6. Courses, certificates, and leaderboards are surfaced as pages but not implemented as real modules

Severity: Medium

Evidence:

- Standalone pages and shortcodes exist.
- Current screens are placeholders or read-only list shells.

Impact:

- The UI suggests functionality that the plugin does not yet provide, which can mislead stakeholders during review.

### 7. School editing is missing

Severity: Medium

Evidence:

- Admin UI supports school creation and listing only.
- No edit or update handler exists for schools.

Impact:

- Branding changes for existing schools cannot be managed through the plugin UI.

### 8. Assessment authoring is limited to one question in admin despite multi-question schema

Severity: Medium

Evidence:

- `learnbyte_questions_v2` supports multiple rows per byte.
- Admin editor intentionally loads and saves only one question.

Impact:

- The schema suggests richer assessments than the application currently allows.

### 9. Locked content preview behavior only partially matches the feed standard

Severity: Medium

Evidence:

- Locked feed cards show a trimmed preview and lock message instead of rendering the full visible byte body.

Impact:

- Premium bytes are present in the feed, but the current implementation does not fully satisfy the stricter "locked content should remain visible" expectation.

### 10. Guest users can open Knowledge Check UI but cannot submit answers

Severity: Medium

Evidence:

- `wp_ajax_nopriv_learnbyte_get_quiz` exists.
- There is no `wp_ajax_nopriv_learnbyte_submit_quiz`.

Impact:

- Guests can see the quiz prompt but will be blocked at submission time.
- This may be acceptable product behavior, but the UX is currently abrupt.

## Low Priority

### 11. Readme changelog section is duplicated

Severity: Low

Evidence:

- `readme.txt` contains two `== Changelog ==` sections with overlapping entries.

Impact:

- Documentation quality issue; can confuse release tracking.

### 12. Nested `learnbyte-v1.3.7` directory appears to be a packaging artifact

Severity: Low

Evidence:

- `learnbyte/learnbyte-v1.3.7/.gitattributes` exists but is not referenced by runtime code.

Impact:

- Repository clutter and risk of accidental shipping noise.

### 13. Empty `public/` directory is unused

Severity: Low

Evidence:

- `public/` exists but has no files and is not referenced anywhere in the repository.

Impact:

- Repository clutter only.

### 14. `lb_blank_template` custom post type appears unused

Severity: Low

Evidence:

- Registered in `includes/class-learnbyte-post-types.php`.
- No other file references or uses it.

Impact:

- Adds maintenance noise without providing user-facing value in the current build.

## Audit Environment Limitations

- PHP syntax checks could not be executed because `php` is not available on `PATH` in this workspace.
- Live WordPress admin/frontend tests could not be executed because there is no runnable WordPress site in the repository.
- Items above are therefore classified from static code inspection and hook/data-flow analysis.
