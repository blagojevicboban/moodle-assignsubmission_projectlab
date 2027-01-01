# Changelog

## 1.0.1 (2027-01-01)

- Fixed (#1): the saved work and the settings of the exercise reach JavaScript as data attributes of the element, not as js_call_amd arguments, which Moodle limits to 1024 characters. A developer debugging notice on the submission pages is gone.

## 1.0.0 (2026-12-30)

- First stable release (`MATURITY_STABLE`).
- Replaced the free-text preset field with a grouped preset picker with 64 built-in ProjectLab exercises, shown in Serbian on a Serbian page. The Pareto and control charts are left out because a student has nothing to do there.
- Exercises (cards, Scrum, documents, earned value, risk and others) are answered without hints and open again with what the student saved; before, the saved answers were cleared when the submission was opened again.
- The grader shows the answers of the student and not the right values.
- Fixed: work on stakeholders and change requests was dropped when it was saved.
- The names of the kinds of diagram in the settings are now translated.
- Added explicit validation errors when a submission exceeds 256 KB or contains invalid ProjectLab JSON instead of silently saving an empty submission.
- Extended payload item counting to cover document forms, Scrum, Kanban, EVM, procurement and governance exercises.
- Moved the assignment editor behind a thin lazy entrypoint (`editor.js` -> `editor-lazy.js`).
- Added PHPUnit tests (`tests/locallib_test.php`), enabled `savepoints` and `phpunit` in CI, and added `$plugin->source` and `$plugin->tracker`.
- Requires `filter_projectlab` 2026123001 (1.1.0).

## 0.1.0 (2026-12-15)

- First release: ProjectLab as an assignment submission type. Students create a UML diagram or a project plan directly in the assignment.
- The teacher opens every submission in the Moodle grader next to the rubric and the feedback.
- Settings of the assignment: choose the kind of diagram, a preset and an optional starter diagram.
- Backup and restore, the Privacy API (export and deletion), copy of a submission, remove and delete of an assignment.
- Strings in English, Serbian Latin and Serbian Cyrillic.
- Requires filter_projectlab 2026121700.
