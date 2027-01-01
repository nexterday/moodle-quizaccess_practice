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

A pass ends with `OK (... tests, ... assertions)`. Static checks: `moodle-plugin-ci phplint`, `phpcs --max-warnings 0`, `phpdoc --max-warnings 0`, `phpmd`, `validate`, `savepoints`, `mustache`, `grunt`.

## Cases

### Sample questions

- [ ] TP-01 Install the plugin and let cron run once. The table `quizaccess_practice_sample` has one row for each file in `samples/`, in the language of the site.
- [ ] TP-02 As a manager, open the question bank of a course and the bank picker in a quiz. No sample question and no category "Exam practice run" is offered.
- [ ] TP-03 Change a sample text under "Language customisation". The next run shows the new text. A run that was open keeps the old one.
- [ ] TP-04 Uninstall the plugin. No question and no category of it is left in the database.
- [ ] TP-05 On a site that came from Moodle 4.5, run the task "Transfer question categories" after the samples exist. They still work, with their pictures.

### Separation from the quiz

- [ ] TP-10 Answer a sample question in a practice run. The quiz shows no attempt, the gradebook no grade and the log no event of the quiz.
- [ ] TP-11 Copy the address of a picture in a practice run and open it as another student, and as administrator. Both get "file not found".

## Tracing a fault

Switch on developer debugging, repeat the step and note the full message. For missing samples, look at the task `prepare_samples` under "Site administration > Server > Tasks > Task logs". A report needs the versions of Moodle, PHP and the database, the question types in the quiz, and the steps.
