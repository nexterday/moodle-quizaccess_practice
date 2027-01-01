# For administrators

Everything is under "Site administration > Plugins > Activity modules > Quiz > Exam practice run".

| Setting | What it does |
|:--|:--|
| New quizzes | What a new quiz starts with. Off after the installation |
| Lock this for teachers | Teachers do not see the setting. New quizzes get the value above |
| Practice page in every course | An entry in the menu of each course, with all ways to answer, without a quiz |
| Practice page for the whole site | The same for everybody with an account. For introduction weeks and the help desk |
| Keep data for | How long the site remembers who has tried what. Three years after the installation |
| Sample questions | Own samples for the whole site. A course can choose others |

## Rights

| Capability | Given to | For |
|:--|:--|:--|
| `quizaccess/practice:manage` | Editing teacher, manager | Settings in the quiz, own samples |
| `quizaccess/practice:viewreport` | Teacher, editing teacher, manager | Who has practised, within the own groups |
| `quizaccess/practice:exempt` | Teacher, editing teacher, manager | Let people through |

Students need nothing but `mod/quiz:attempt`. Guests cannot practise.

## Tasks

| Task | When | What |
|:--|:--|:--|
| Remind of practice runs | Once an hour between 8 and 18 | Messages for those who have not practised |
| Delete old practice runs | At night | Runs left open for seven days, and data older than "Keep data for" |

## What is stored

- Runs: who, when, and which tasks are done. The answers are deleted when the run is finished.
- For each person and each way to answer: when it worked first and last, and how often it did not.
- Who was let through, by whom and why. Reminders that were sent.

People can export and delete all of it through the privacy tools of Moodle. Deleting a course, a quiz or a person deletes their part.

## Where the sample questions are

In a question category of the system that no question bank shows. They are written when they are needed for the first time, in the language of the
person. To change a text, use the language customisation of Moodle: the strings begin with `sample_`. New texts are used from the next run on.

## When something goes wrong

- A fault in this plugin lets people into the quiz. It is written to the log as "Practice run could not be checked".
- Nobody gets a reminder: the quiz needs an opening date and must be visible, and cron must run.
- A kind of question is missing in the runs: open "Sample questions". The page says which ones have none, and why an own one is not used.
