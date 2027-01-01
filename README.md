# Exam practice run

> [!NOTE]
> Nobody should meet a drag and drop question for the first time in an exam. That thought is the whole reason for this plugin. There is no confirmed science behind it; it is made for fun.

Students try the handling of a Moodle quiz with easy questions, before the real quiz counts.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="Without a practice run, a student meets a question with a word to drag for the first time in the exam, while the clock runs, and asks: how does this work? With a practice run, the student tries dragging some days before. In the exam the student thinks about the answer only."></picture>

The plugin reads which kinds of questions and which settings a quiz uses. From that it builds a run of three to five minutes, with harmless questions
from physics, IT and engineering. Students start it on the page of the quiz. No question of the quiz, no name of one and no
category is ever shown.

## What happens when ...

The names are examples.

### ... somebody has never dragged an answer?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. A line at the top says: drag a word into the gap. The student drags the word ampere into the gap and the line says: done. At the end the answers are deleted, and only the list of what was tried is kept."></picture>

**Student:** follows one line at the top. **Staff:** nothing to do. [What students see](docs/STUDENTS.md)

### ... it does not work on a device?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. Dragging does not work on the tablet of Ben, and Ben presses the button: this does not work for me. The teacher sees on a list that dragging did not work for Ben. Ben gets help some days before the exam."></picture>

**Student:** presses one button. **Staff:** look at "Who has practised" some days before. [The list for the help desk](docs/TEACHERS.md#who-has-practised)

### ... the teacher changes the quiz afterwards?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps. Anna has tried choosing and typing. The teacher adds a question with markers on a picture. Anna is asked again, and the new run holds only the markers."></picture>

**Student:** practises the new kind only. **Staff:** nothing to do. [When somebody is asked again](docs/TEACHERS.md#when-somebody-is-asked-again)

### ... somebody has no time to practise?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-4-dark.svg"><img src="docs/images/scene-4-light.svg" width="100%" alt="Three steps. Cara joined the course today and has no time to practise. The teacher lets Cara through and writes down a reason. Cara can start the exam at once."></picture>

**Student:** nothing to do. **Staff:** one reason, one click. [Let people through](docs/TEACHERS.md#let-people-through)

## What it cannot do

- **It does not check the computer or the network.** It only shows whether a person can handle the questions on that device.
- **It gives no score** and no hint about the content of the exam. That it makes results better is not shown by any study.
- **The list of question types gives a little away.** It can be switched off. Then everybody practises all 14 ways to answer.
- **The Moodle app cannot show the run.** It tells people to open the quiz in a browser.
- **Question types from other plugins** need a sample of their own. Without one the run leaves them out.
- **Own samples of a course** are not part of its backup.

If the plugin itself has a fault, the quiz opens. A practice run never keeps somebody out of an exam by mistake.

## Set it up

1. Copy the folder to `mod/quiz/accessrule/practice` (Moodle 5.1 and later: `public/mod/quiz/accessrule/practice`).
2. Open "Site administration > Notifications" and confirm the installation.
3. Open the settings of a quiz. Under "Extra restrictions on attempts", set "Exam practice run" to "Offered" or "Needed once before the first attempt".
4. Try it yourself: "Start the practice run" on the page of the quiz. Runs of staff do not count.

It needs Moodle 5.0 to 5.3, PHP 8.2 to 8.4 and PostgreSQL or MariaDB. No other plugin and no outside service.

## Pages

| You want to | Page |
|:--|:--|
| know what to do as a student | [docs/STUDENTS.md](docs/STUDENTS.md) |
| use it in a quiz | [docs/TEACHERS.md](docs/TEACHERS.md) |
| set it up for a site | [docs/ADMINISTRATORS.md](docs/ADMINISTRATORS.md) |
| add a sample to your own question type | [docs/QUESTION_TYPES.md](docs/QUESTION_TYPES.md) |
| test the plugin | [docs/TEST_PLAN.md](docs/TEST_PLAN.md) |
| change the code | [CONTRIBUTING.md](CONTRIBUTING.md) |
| report a security problem | [SECURITY.md](SECURITY.md) |
| upgrade | [UPGRADING.md](UPGRADING.md), [CHANGELOG.md](CHANGELOG.md) |

## What was tried

Version 1.0.0 passes 117 unit tests with 585 checks and 6 browser scenarios with 148 steps, on Moodle 5.0 with MariaDB and 5.3 with PostgreSQL.
Students went through whole runs in Chromium, Firefox and WebKit,
on a laptop and in phone width, also while the network was cut, hanging or answering 503. In a trial with 400 students, all of them finished without an error.
Figures and cases are in the [test plan](docs/TEST_PLAN.md).

Not tried yet: a real phone, a screen reader with a person, the real Moodle app, and a real exam. Try it on your own site first.

## Colophon

| Version | Checks | Moodle | Licence |
|:--|:--|:--|:--|
| [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_practice?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_practice/releases) beta | [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_practice/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_practice/actions/workflows/ci.yml) | 5.0 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2027 [Nexterday](https://github.com/nexterday). Use at your own risk.
