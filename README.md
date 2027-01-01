# Exam practice run

> [!NOTE]
> Nobody should meet a drag and drop question for the first time in an exam. That thought is the whole reason for this plugin. There is no confirmed science behind it; it is made for fun.

Try the exam before the exam: a short run through the question types and settings of a quiz, with harmless sample questions.

Many points are lost because somebody meets a drag and drop question, the flag or the submit page for the first time in the
exam. This quiz access rule is being built to take that surprise away. It is not ready for use yet; the
[change log](CHANGELOG.md) says what exists so far.

## What holds from the first version on

- No question, title, category or number of questions of the real quiz appears in the practice run.
- The run is a question usage of its own. It creates no attempt, no grade and no event of the quiz.
- The sample questions live outside of every question bank, so nobody can pick, edit or delete one by accident.

## Requirements

Moodle 5.0 to 5.3, PHP 8.2 to 8.4, PostgreSQL or MariaDB. No other plugin and no outside service.

## Set-up

1. Copy the folder to `mod/quiz/accessrule/practice` (Moodle 5.1 and later: `public/mod/quiz/accessrule/practice`).
2. Open "Site administration > Notifications" and confirm the installation.

## Pages

| You want to | Page |
|:--|:--|
| test the plugin | [docs/TEST_PLAN.md](docs/TEST_PLAN.md) |
| change the code | [CONTRIBUTING.md](CONTRIBUTING.md) |
| report a security problem | [SECURITY.md](SECURITY.md) |
| upgrade | [UPGRADING.md](UPGRADING.md) |

Licence: GNU GPL v3 or later. Use at your own risk.
