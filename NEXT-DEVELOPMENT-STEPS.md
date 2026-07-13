# Next Development Steps

## Recommended Release Roadmap

This roadmap keeps the existing LearnByte architecture intact and extends the current modules in a low-risk order. The goal is to stabilize upgrade safety first, then complete the core school and learner flows, and only after that finish courses, certificates, and ranking features.

## Phase 0: Local Test Environment

Objective:
- Create a runnable WordPress development environment before deeper feature work.

Target outcome:
- Real activation, upgrade, admin, AJAX, and frontend feed tests become possible.

Tasks:
- Prepare a local WordPress install with PHP available on `PATH`.
- Install the plugin as `learnbyte`.
- Verify activation, page creation, deactivation behavior, and plugin reactivation.
- Add a repeatable manual test checklist for:
  - Learning Byte create and edit;
  - Knowledge Check save and submit;
  - correct and incorrect answers;
  - feed filtering by school;
  - progress retention after refresh;
  - upgrade from an older plugin copy.

Suggested milestone:
- `v1.3.8-dev environment ready`

## Phase 1: Stabilization

Objective:
- Make releases, upgrades, and packaging safe before further product work.

Suggested milestone:
- `v1.3.8 stabilization`

Tasks:
1. Fix release bookkeeping.
   - Align plugin header version, `LEARNBYTE_VERSION`, `LEARNBYTE_DB_VERSION`, and `readme.txt` stable tag/changelog.

2. Isolate upgrade code to versioned upgrade paths only.
   - Remove table-creation calls from ordinary content-save flows.
   - Keep `dbDelta()` and legacy repair work inside activation or explicit version-upgrade logic only.

3. Harden the GitHub updater.
   - Ensure update packages preserve the required `learnbyte` folder name.
   - Add proper release/update metadata handling if the updater UI is expected to show details.
   - Verify private-repository behavior if private updates remain a requirement.

4. Clean repository artifacts that can confuse packaging.
   - Remove or justify the nested `learnbyte-v1.3.7` directory.
   - Remove or justify the empty `public/` directory.
   - Remove or justify the unused `lb_blank_template` post type.

5. Refresh release documentation.
   - Remove duplicate changelog sections.
   - Ensure the documented feature list matches the shipped code.

Definition of done:
- Activation and upgrade logic run only where intended.
- Release numbering is internally consistent.
- Update packaging is WordPress-safe.
- The repository is cleaner and easier to ship.

## Phase 2: Core Module Completion

Objective:
- Complete the current school and learner foundation without rebuilding existing modules.

Suggested milestone:
- `v1.4.0 core completion`

Tasks:
1. Finish school lifecycle management.
   - Add edit and update support for existing schools.
   - Reuse the current branding model, media handling, and settings layout patterns.

2. Complete the organizations module.
   - Add organization CRUD.
   - Make school assignment organization-aware instead of fixed to `org_id = 1`.
   - Keep existing school-first workflows intact while introducing organization support.

3. Finish the learner status model.
   - Define the exact meaning of `Not Started`, `In Progress`, `Assessment Pending`, `Completed`, `Passed`, and `Retry Required`.
   - Implement status transitions consistently in AJAX, persistence, and feed UI.

4. Improve access-control administration without replacing the current system.
   - Keep plan-based byte access.
   - Add missing admin workflows around existing access structures.
   - Preserve WordPress capability checks and nonces.

Definition of done:
- Schools can be created and edited.
- Organizations are usable through the admin UI.
- Learner statuses are consistent in storage and display.
- Existing feed and school flows continue to work without duplication.

## Phase 3: Assessment and Membership Expansion

Objective:
- Extend existing learner mechanics to support richer assessments and usable subscription management.

Suggested milestone:
- `v1.4.5 assessments and plans`

Tasks:
1. Expand assessments using the existing schema.
   - Move from the current single-question admin UI to multi-question authoring.
   - Reuse `learnbyte_questions_v2` instead of introducing a second assessment model.

2. Improve attempt visibility and reporting.
   - Add admin and learner views for stored attempts where useful.
   - Keep current scoring logic auditable and easy to inspect.

3. Add membership and plan administration.
   - Build admin CRUD or assignment flows for existing membership records.
   - Reuse the current `free/go/plus/pro` plan model and gating logic.

Definition of done:
- Multiple questions can be authored and graded through the existing module.
- Membership records can be managed through admin flows.
- Attempts and scoring are easier to inspect and verify.

## Phase 4: Learning Paths and Completion Outputs

Objective:
- Turn existing course and certificate foundations into usable product modules.

Suggested milestone:
- `v1.5.0 learning paths`

Tasks:
1. Build course administration on top of current tables.
   - Add admin CRUD for courses.
   - Add course-item management that links existing Learning Bytes.
   - Render course composition and sequence on the frontend.

2. Implement certificates on top of current certificate tables.
   - Define issuance rules tied to course completion.
   - Add learner certificate listing.
   - Add verification behavior for issued certificates.

Definition of done:
- Courses are manageable in admin and visible in frontend.
- Course completion can lead to certificate issuance.
- Existing Learning Bytes remain the base building block.

## Phase 5: Performance and Ranking Features

Objective:
- Finish secondary learner-value features only after the core learning workflow is stable.

Suggested milestone:
- `v1.5.5 rankings`

Tasks:
1. Implement leaderboards using already stored attempts, progress, and score data.
   - If rankings are not ready, keep leaderboard surfaces hidden rather than placeholder-only.

2. Improve dashboard and saved-learning flows.
   - Turn current placeholder dashboard cards into real saved/progress views.

Definition of done:
- Leaderboards are either real and accurate or intentionally hidden.
- Dashboard cards are backed by actual learner data.

## Delivery Notes

- Do not rebuild modules that already exist.
- Extend current admin screens, shortcodes, AJAX flows, and tables.
- Keep the plugin folder name as `learnbyte`.
- Avoid schema churn unless required for a clearly defined feature or fatal-error prevention.
- Each phase should end with activation, upgrade, frontend feed, and assessment regression checks.

## Detailed Checklist: `v1.3.8 stabilization`

### 1. Release bookkeeping

Goal:
- Make the shipped version internally consistent everywhere.

Checklist:
- Update the plugin header version in `learnbyte.php` if needed.
- Align `LEARNBYTE_VERSION` with the release version.
- Decide whether `LEARNBYTE_DB_VERSION` should also move for this release.
- Update `readme.txt` stable tag.
- Clean and align `readme.txt` changelog entries for `1.3.8`.
- Confirm the admin settings screen shows the same plugin version as the release.

Definition of done:
- Header version, constants, and readme all agree.

### 2. Upgrade path isolation

Goal:
- Ensure schema and repair logic do not run during ordinary content operations.

Checklist:
- Remove `LearnByte_DB::create_tables()` from Learning Byte save flows.
- Keep activation-time creation intact.
- Review `plugins_loaded` upgrade logic and keep only version-gated upgrade work there.
- Confirm page synchronization only runs when intended by version comparison.
- Confirm legacy byte repair only runs inside upgrade handling, not unrelated requests.
- Re-check that no admin screen or frontend action triggers `dbDelta()` indirectly.

Definition of done:
- Normal content create/edit actions do not execute schema creation logic.

### 3. GitHub updater hardening

Goal:
- Make plugin updates safer and compatible with WordPress packaging expectations.

Checklist:
- Review whether `zipball_url` is acceptable for this plugin packaging flow.
- Replace it with a package source that preserves the `learnbyte` folder name, if needed.
- Review private repository token handling and failure behavior.
- Decide whether to implement richer `plugins_api` metadata or keep the updater minimal.
- Verify the updater fails safely when repo, token, or release metadata is missing.

Definition of done:
- Update checks do not rely on an unsafe package layout assumption.

### 4. Repository cleanup

Goal:
- Remove packaging and maintenance noise that can confuse future releases.

Checklist:
- Remove or justify the nested `learnbyte-v1.3.7` artifact directory.
- Remove or justify the empty `public/` directory.
- Review `lb_blank_template` and either keep it with documented purpose or remove it.
- Keep `.gitignore` and release contents aligned with actual packaging needs.

Definition of done:
- The repo contains only purposeful runtime, documentation, and release files.

### 5. Documentation cleanup

Goal:
- Ensure plugin documentation matches actual behavior after stabilization.

Checklist:
- Remove duplicate changelog sections from `readme.txt`.
- Ensure feature claims do not overstate courses, certificates, organizations, or updates.
- Add a clear `1.3.8` changelog entry once stabilization work is complete.
- Update any audit notes that become outdated after the stabilization pass.

Definition of done:
- Readme accurately reflects the shipped plugin.

### 6. Regression checks for the stabilization release

Goal:
- Verify that stabilization changes do not break existing core flows.

Checklist:
- Activate the plugin on a clean WordPress site.
- Upgrade from the prior plugin build.
- Confirm managed LearnByte pages still exist and render.
- Create a Learning Byte.
- Edit the same Learning Byte.
- Save a Knowledge Check question.
- Open the Learning Byte in the correct school feed.
- Submit a correct answer.
- Submit an incorrect answer.
- Refresh and confirm progress still persists for logged-in users.
- Confirm no customer data is deleted or overwritten during activation or upgrade.

Definition of done:
- `v1.3.8` is safe to install, safe to upgrade to, and does not regress core feed and assessment behavior.
