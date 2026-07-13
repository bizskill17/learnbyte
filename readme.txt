=== LearnByte ===
Contributors: bizskill
Tags: microlearning, lms, courses, quizzes, schools, skills
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later

Feed-first bite-sized learning platform by BizSkill.

== Description ==
LearnByte lets organizations create branded schools, publish Learning Bytes in a clean feed, attach auto-checked Quick Checks, measure category-based skills, arrange bytes into courses and build certificate-ready learning paths.

Version 1 deliberately excludes likes, comments and discussions. The focus is learning, assessment and measurable performance.

== Installation ==
1. Upload the LearnByte ZIP from Plugins > Add New > Upload Plugin.
2. Activate LearnByte.
3. Open LearnByte > Schools and configure school colours.
4. Create Learning Bytes and Quick Checks.
5. Use the automatically created LearnByte frontend pages.

== Changelog ==

= 1.3.7 =
* Fixed quiz evaluation so the result reflects the current attempt, not an earlier passed attempt.
* Added strict correct-answer validation and prevents empty answers from receiving marks.

= 1.3.5 =
* Avoid forced page rewrites during upgrades.
* Prevent unrelated WordPress revision-hook errors from blocking LearnByte upgrades.
* Clear stale upgrade notices after a successful upgrade.
= 1.2.1 =
* Fixed existing frontend pages not refreshing after plugin updates.
* LearnByte now creates, restores and repairs all managed pages automatically.
* Existing page titles, slugs, publication status and shortcodes are synchronized on version upgrade.
* Added persistent LearnByte page ID tracking to avoid duplicate pages.

= 1.2.0 =
* Added standalone full-width LearnByte frontend shell.
* Added consistent header navigation across frontend pages.
* Added complete school branding fields and responsive application styling.
* Added Montserrat and professional Dashicons.

= 1.1.0 =
* Added school-wise primary, secondary and accent colours.
* Added cleaner Twitter-style learning feed with no likes or comments.
* Added Listen, Pause, Stop and speed controls.
* Added Free, Go, Plus and Pro access labels.
* Added Learning Bytes admin list with filters and record count.
* Added school management screen.
* Added safer database migrations and selective asset loading.
* Added local Save for Later support.
* Improved Quick Check UI and category score updates.

= 1.0.0 =
* Initial Version 1 release.


== Changelog ==

= 1.3.7 =
* Fixed quiz evaluation so the result reflects the current attempt, not an earlier passed attempt.
* Added strict correct-answer validation and prevents empty answers from receiving marks.

= 1.3.5 =
* Avoid forced page rewrites during upgrades.
* Prevent unrelated WordPress revision-hook errors from blocking LearnByte upgrades.
* Clear stale upgrade notices after a successful upgrade.

= 1.3.0 =
* Added persistent Learning Byte progress and status tracking.
* Added Not Started, In Progress, Assessment Pending, Passed and Retry Required states.
* Added school name and latest assessment result to feed cards.
* Added Read More for long Learning Bytes.
* Added proper premium content previews and plan locks.
* Added Continue and View Result actions.
* Improved Listen pause/resume controls.
* Prevented repeated attempts from incorrectly inflating skill scores.
