# Test plan

Tester: ____  Date: ____  Plugin version: ____  Moodle: ____  Database: ____  Browser: ____

## Set-up

- Moodle 5.0 and 5.3, PHP 8.2 to 8.4, PostgreSQL 17 or MariaDB 11.4, developer debugging on.
- Plugin in `mod/quiz/accessrule/practice` (Moodle 5.1 and later: below `public/`), then `php admin/cli/upgrade.php --non-interactive`.

## Automatic tests

```
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite quizaccess_practice_testsuite --fail-on-warning --fail-on-risky --fail-on-skipped
vendor/bin/phpunit --filter test_files_belong_to_the_owner_of_the_run mod/quiz/accessrule/practice/tests/own_usage_test.php
```

Browser tests: `php admin/tool/behat/cli/init.php`, then `vendor/bin/behat --tags=@quizaccess_practice`.

A pass ends with `OK (... tests, ... assertions)`. Static checks: `moodle-plugin-ci phplint`, `phpcs --max-warnings 0`, `phpdoc --max-warnings 0`, `phpmd`, `validate`, `savepoints`, `mustache`, `grunt`.

## Cases

### Sample questions

- [ ] TP-01 Install the plugin and let cron run once. The table `quizaccess_practice_sample` has one row for each file in `samples/`, in the language of the site.
- [ ] TP-02 As a manager, open the question bank of a course and the bank picker in a quiz. No sample question and no category "Exam practice run" is offered.
- [ ] TP-03 Change a sample text under "Language customisation". The next run shows the new text. A run that was open keeps the old one.
- [ ] TP-04 Uninstall the plugin. No question and no category of it is left in the database.
- [ ] TP-05 On a site that came from Moodle 4.5, run the task "Transfer question categories" after the samples exist. They still work, with their pictures.

### Reading the quiz

- [ ] TP-20 One quiz for each of the 16 question types of Moodle that can be answered. The technique fits: one and several answers of a multiple choice question differ, an essay with a file adds "Hand in a file".
- [ ] TP-21 A random question from a category with true/false and drag and drop questions. Both techniques are named as possible. A random question from a category with only true/false questions makes this one certain.
- [ ] TP-22 Add a question of a new type to a quiz, or remove one. The next visit knows it at once. A question changed inside of its bank is seen after ten minutes at the latest.
- [ ] TP-23 Uninstall a question type that a quiz uses. The quiz page opens, the other techniques are still there.
- [ ] TP-24 A question type that brings its own sample through the hook `collect_samples` is practised with it.

### Practising

- [ ] TP-30 Anna opens the practice run of a quiz with all question types and does what the coach line asks, from "Choose True or False" to "Submit all and finish". Each task ticks itself off within a second and the next one appears. The result says "You have tried everything".
- [ ] TP-31 The same with a phone of 390 pixels: nothing is wider than the page, and the coach line stays in sight while scrolling.
- [ ] TP-32 Press "This does not work for me" at one task. The result names it "Did not work" and advises to tell the teacher. "Practise what is missing" brings only this task, on a question it can be done with.
- [ ] TP-33 A quiz with sequential navigation: no "Previous page", no task to go back, and an earlier page in the address leads to the present one.
- [ ] TP-34 A quiz with certainty based marking and immediate feedback: the tasks "Say how certain you are" and "Check" come up and are recognised.
- [ ] TP-35 Let the clock run out. The answers of the page are saved, a note says what would happen in the exam, and one can go on.
- [ ] TP-36 Switch JavaScript off. The button "Done" ticks a task off, and the whole run works.
- [ ] TP-37 Use the keyboard only, then a screen reader. Each new task is read out once, and the focus is never lost.

### Before the first attempt

- [ ] TP-50 Set a quiz to "Needed once before the first attempt". Anna sees the card and no "Attempt quiz" button. After her practice run the button is there. Tom, the teacher, is never stopped.
- [ ] TP-51 The same with attempts that Moodle prepared before the opening (site setting for pre-created attempts). The start form shows the card and refuses the start.
- [ ] TP-52 Start the quiz in the Moodle app without a practice run. The app shows a readable sentence that names the browser. After the practice run the app starts the quiz as usual.
- [ ] TP-53 Ben answers "This does not work for me" to everything and hands in. He can start the quiz.
- [ ] TP-54 Add a question of a new type after Anna has practised. She is asked again, and the run brings only the new type.
- [ ] TP-55 Anna has practised for one quiz. A second one of the course with the same types lets her in, one in another course does not. With "for a year" both do.
- [ ] TP-56 Switch the duty on while Ben is in the middle of his attempt. He goes on without noticing.
- [ ] TP-57 Let Ben through alone, then a group. Both start without a practice run.
- [ ] TP-59 Change the settings while Anna is in the middle of a run. She finishes it as it is. Switch the practice run off: her page says so and leads back to the quiz.
- [ ] TP-58 In the settings, write "soon" as days of the reminder. The form refuses it. A teacher without the right to manage practice runs does not see the field, and saving the quiz keeps the value.

### Reminders and pages without a quiz

- [ ] TP-60 A quiz opens in seven days. Run the task: only those who have not practised get a message, once, with the time in their own time zone. Somebody with a later opening gets it later. People who are suspended, exempt or staff get none. A hidden quiz sends none.
- [ ] TP-61 Name the quiz `Filters < 5 kHz` and the course `Signals & Systems`. Both are right in the message, in the mail and on the phone.
- [ ] TP-62 Switch on the practice page of courses and of the site. Each course has it in its menu, and the run brings all ways to answer. Switch them off: the menu entry is gone, and the address says so.

### Staff page and own samples

- [ ] TP-70 Open "Who has practised" from the quiz page as Tom. The number at the top, the list and the download agree. Anna is ready, Ben has tried two of three and could not type a word, Dora has not practised.
- [ ] TP-71 Set the quiz to separate groups. A teacher of group 1 sees group 1 only: in the number, the list of difficulties, the table, the download and the list of those who were let through. Changing the number of the group in the address brings nobody else.
- [ ] TP-72 A teacher without a group reads that there is nobody to show, and why. A student who opens the address is refused.
- [ ] TP-73 Filter by "Did not work": the list for the help desk. Download it.
- [ ] TP-74 Let Ben through with a reason. The quiz opens for him at once. Take it back, and he has to practise again. Try it with a group named `Lab & <b>1</b>`.
- [ ] TP-75 Change the number in the address of the form to a teacher, to a student of another group, and to somebody outside of the course. Each is refused.
- [ ] TP-76 Choose an own question for "Type a word" in the course. The next run shows it, with the task "Answer this question". Another course still gets the sample of the plugin.
- [ ] TP-77 Add that question to a quiz, or its category as a random question. Runs that begin now no longer show it, and the page of samples says why.
- [ ] TP-78 Delete that question in its bank, or edit it while somebody is in the middle of a run. The run goes on with the text it began with.
- [ ] TP-79 Install a question type that Moodle does not know. The page of samples lists it as missing, and runs leave it out. Choose a question for it, and runs bring it. The button "Done" is there, because the plugin cannot know how such a question keeps its answer.
- [ ] TP-80 Build an own report with the source "Exam practice run". Names, courses and ways to answer are right.

### A full hall

Data: one course, 400 students in ten groups with separate groups (every twentieth in no group), names such as `Łukasz`, `عمر`, `李雷` and `O'Brien`, a quiz with six kinds of questions. Half of them have tried everything, 50 of these had trouble with dragging, three are let through.

- [ ] TP-63 Two days before the opening, run the reminder task. 197 people get one message. A second run sends none.
- [ ] TP-64 All 400 log in, practise and hand in, eight at the same time. Nobody sees an error. Afterwards no question usage of a practice run is left.
- [ ] TP-65 Open "Who has practised" for the 400. The number on top is right, the page opens within a second, and on a phone the state stands beside the name.
- [ ] TP-66 Back up and restore the course with its people. The copy shows the same numbers.

### Copies, reset and deletion

- [ ] TP-90 Duplicate a quiz with own settings. The copy has the settings, and nobody is let through or has practised.
- [ ] TP-91 Back up the course with its people and groups, and restore it as a new course. Anna is ready there too, and the group that was let through is let through.
- [ ] TP-92 Edit `quiz.xml` in a backup: an unknown choice, 999 days, a reason with a script, a way to answer that does not exist. The restore goes through, and nothing of it gets in.
- [ ] TP-93 Reset the course together with the quiz attempts. Nobody has practised, people who were let through have to practise, groups and settings stay. Without the attempts, nothing changes.
- [ ] TP-94 Delete a group, a student, the quiz and the course, one after the other. After each step the tables of the plugin hold nothing about it.
- [ ] TP-95 Ask for the data of Anna and of the teacher who let Anna through. Anna gets runs, ways to answer, reminders and the reason. The teacher gets the reasons, without names. Delete both.
- [ ] TP-96 Leave a run open for eight days and run the task "Delete old practice runs". The run and its answers are gone. Anna can begin a new one.
- [ ] TP-97 Uninstall the plugin. No question, category, reference or question usage of it is left, and quizzes open as before.

### Faults and misuse

- [ ] TP-40 Stop the web server while a question is open and press "Next page". After at most six seconds a message says that there is no connection. The answer is still there, and the button works again once the server is back. The same with an answer 503 and with a server that accepts the request but never answers.
- [ ] TP-41 Log out in another tab, then press "Next page". The message says that the login has ended.
- [ ] TP-42 Open the same run in two tabs, answer and send in both. The second one says that the page was out of date, and the first answer stays. Hand in in both tabs: one result, no error.
- [ ] TP-43 Double click on "Start the practice run". There is one run.
- [ ] TP-44 Open `run.php?id=` with the number of the run of somebody else, as a student and as a teacher. Both are refused, with the same words as for a number that does not exist.
- [ ] TP-45 Open the practice page as a visitor, as a guest, as somebody outside of the course and for a hidden quiz. Nobody gets in.

### Separation from the quiz

- [ ] TP-10 Answer a sample question in a practice run. The quiz shows no attempt, the gradebook no grade and the log no event of the quiz.
- [ ] TP-11 Copy the address of a picture in a practice run and open it as another student, and as administrator. Both get "file not found".

### Look

- [ ] TP-85 Each page at 390, 768, 1366 and 1920 pixels, in light and dark mode (Moodle 5.3) and in a language written from right to left. Nothing is cut or wider than the page.
- [ ] TP-86 A whole run in Chrome, Firefox and Safari: dragging, text editor and upload tick themselves off.

## Measured

Version 1.0.0 on 1 January 2027, all in containers on one laptop with other work running, Moodle 5.0 with MariaDB and 5.3 with PostgreSQL. Each value is for 5.0 / 5.3.

| What | Value |
|:--|:--|
| 400 students, 8 at once, from login to result | 193 s / 300 s, no error |
| Save a page and open the next one, middle of about 1000 | 165 ms / 416 ms |
| The check before a first attempt, each person | 2 ms / 3 ms |
| 197 reminders | 1.2 s / 1.7 s |
| Backup and restore of the course with 400 people | 4 s / 7 s |

## Tracing a fault

Switch on developer debugging, repeat the step and note the full message. For missing samples, look at the task `prepare_samples` under "Site administration > Server > Tasks > Task logs". A report needs the versions of Moodle, PHP and the database, the question types in the quiz, and the steps.
