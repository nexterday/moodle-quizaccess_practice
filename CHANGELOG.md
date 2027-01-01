# Changelog

All notable changes are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [1.0.0] - 2027-01-01

First version, as a beta.

### Added

- Sample questions in a category of their own that no question bank shows.
- Files of sample questions for the person who owns the practice run.
- Sample questions for 14 ways to answer, from physics, IT and engineering, translatable through the language pack.
- Reading a quiz: techniques of fixed and random questions, navigation, pages, time limit and question behaviour.
- Hook `collect_samples` for question types that bring their own sample.
- Practice run with the pages, navigation and clock of the quiz. Its answers are deleted at the end.
- Coach line: one small task at a time, ticked off by itself. Works without JavaScript too.
- Result card with what was tried, what is missing and what did not work.
- A check before each page is sent, so an outage or an ended login does not cost an answer.
- A practice run can be needed once before the first attempt. Staff can let single people or groups through. A fault never keeps somebody out.
- What somebody has tried counts for other quizzes of the course, for this quiz only, or for a year.
- Reminders some days before the opening, for those who have not practised.
- Practice pages for a course and for the whole site, without a quiz.
- Presets in the settings of the quiz, with a default and a lock for the site.
- A page for staff shows who has practised and what did not work, within the own groups, with filters and a download.
- People and groups can be let through with a reason.
- Own sample questions for a course or the site. A question that a quiz uses, or may draw at random, is never shown.
- Source for own reports.
- Backup and restore of the settings, of what people have tried and of who was let through. Edited backups are checked.
- Course reset, and clean-up after a course, a quiz, a group or a person is deleted.
- Export and deletion through the privacy tools of Moodle.
- Task that deletes runs left open for seven days, and old data.
- Guides for students, teachers, administrators and developers of question types.
