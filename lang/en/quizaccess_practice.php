<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Texts of Exam practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['again_all'] = 'Practise everything again';
$string['again_missing'] = 'Practise what is missing';
$string['back_to_quiz'] = 'Back to the quiz';
$string['cachedef_profiles'] = 'Question techniques of each quiz';
$string['card_again'] = 'Practise again';
$string['card_closed'] = 'Before your first attempt, do a short practice run. Nothing is marked.';
$string['card_done'] = 'Practice run done. You know how this quiz works.';
$string['card_offer'] = 'You can try this quiz with easy questions first. Nothing is marked.';
$string['card_report'] = 'Who has practised';
$string['card_staff'] = 'Students can try this quiz with easy questions first.';
$string['coach_end'] = 'Well done. That was everything.';
$string['coach_next'] = 'Well done. Go on to the next question.';
$string['coach_tick'] = 'Done';
$string['coach_trouble'] = 'This does not work for me';
$string['continue_run'] = 'Go on with the practice run';
$string['coursepage'] = 'Practice page in every course';
$string['coursepage_desc'] = 'A page in the menu of each course with all ways to answer, without a quiz.';
$string['defaultpreset'] = 'New quizzes';
$string['defaultpreset_desc'] = 'What a new quiz starts with. Existing quizzes do not change.';
$string['error_busy'] = 'Another window of yours is still working on this. Wait a moment, then try again.';
$string['error_ended'] = 'Your login has ended. Log in again in a new tab, then come back to this page and load it again.';
$string['error_norun'] = 'This practice run does not exist or belongs to somebody else.';
$string['error_off'] = 'There is no practice run for this quiz.';
$string['error_offline'] = 'There is no connection to the server. Your answer is still on this page. Wait a moment, then press the button again.';
$string['error_pageoff'] = 'The practice page is switched off.';
$string['error_question'] = 'This question cannot be used as a sample. Choose another one.';
$string['error_reminders'] = 'Write one to five whole numbers from 1 to {$a}, with commas in between.';
$string['error_target'] = 'This person or group is not part of this quiz, or you may not see them.';
$string['event_exemption_created'] = 'Let through without a practice run';
$string['event_exemption_deleted'] = 'Practice run needed again';
$string['event_gate_failed'] = 'Practice run could not be checked';
$string['event_run_finished'] = 'Practice run finished';
$string['event_run_started'] = 'Practice run started';
$string['event_sample_chosen'] = 'Sample question chosen';
$string['event_sample_removed'] = 'Sample question removed';
$string['exempt'] = 'Let through without a practice run';
$string['exempt_group'] = 'Let a group through';
$string['exempt_list'] = 'Let through without a practice run';
$string['exempt_nogroups'] = 'There is no group in this course that you can let through.';
$string['exempt_none'] = 'Nobody so far.';
$string['exempt_reason'] = 'Reason';
$string['exempt_reason_help'] = 'Only staff of this course see it. Do not write anything about the health of a person.';
$string['exempt_undo'] = 'Take back';
$string['fact_clock'] = 'A clock runs, as in the exam. When it reaches zero, nothing happens here.';
$string['fact_free'] = 'As in the exam, you can go back to earlier questions.';
$string['fact_noclock'] = 'No clock runs. Take the time you need.';
$string['fact_onward'] = 'As in the exam, you cannot go back to earlier questions.';
$string['gate_closed'] = 'The quiz can start once the practice run is done.';
$string['gate_closed_app'] = 'A short practice run is needed before your first attempt. Open this quiz in a browser and choose "Start the practice run".';
$string['keepdays'] = 'Keep data for';
$string['keepdays_desc'] = 'How long the site remembers who has tried what. Afterwards these people are asked to practise again where a practice run is needed. Practice runs that nobody finished are deleted after seven days.';
$string['keepdays_forever'] = 'Never delete';
$string['leave'] = 'Leave';
$string['length_all'] = 'Everything, each time';
$string['length_new'] = 'Only what somebody has not tried yet';
$string['lockpreset'] = 'Lock this for teachers';
$string['lockpreset_desc'] = 'Teachers do not see the setting in the quiz. New quizzes get the value above.';
$string['messageprovider:reminder'] = 'Reminder of a practice run before a quiz';
$string['nothing_counts'] = 'Practice run: nothing is marked';
$string['pluginname'] = 'Exam practice run';
$string['practice:exempt'] = 'Let people into a quiz without a practice run';
$string['practice:manage'] = 'Manage the practice run of a quiz';
$string['practice:viewreport'] = 'View who has done the practice run';
$string['preset'] = 'Exam practice run';
$string['preset_custom'] = 'Own settings';
$string['preset_exam'] = 'Needed once before the first attempt';
$string['preset_help'] = 'A short run with easy questions that look and work like those of this quiz. Students learn how to drag, flag, hand in and so on, before it counts. No real question is shown and nothing is marked.

* **Offered**: a button on the page of the quiz.
* **Needed once before the first attempt**: nobody can start before it is done. Students who have not practised get a message 7 and 2 days before the quiz opens.
* **Own settings**: choose everything yourself.

You can let single students or groups through without a practice run.';
$string['preset_off'] = 'Off';
$string['preset_offer'] = 'Offered';
$string['privacy:metadata:daysbefore'] = 'How many days before the opening the reminder was for.';
$string['privacy:metadata:message'] = 'Reminders are sent as messages of Moodle.';
$string['privacy:metadata:plan'] = 'The tasks of the practice run, and which of them are done.';
$string['privacy:metadata:question'] = 'Answers to sample questions are kept in the question engine of Moodle until the practice run is finished.';
$string['privacy:metadata:reason'] = 'Why this person was let through, as written by staff.';
$string['privacy:metadata:settings'] = 'Settings of a quiz, and sample questions chosen by staff.';
$string['privacy:metadata:skill'] = 'A way to answer a question or to handle an attempt, such as dragging words.';
$string['privacy:metadata:state'] = 'Whether the practice run is finished.';
$string['privacy:metadata:table_exempt'] = 'People who may start a quiz without a practice run.';
$string['privacy:metadata:table_run'] = 'Practice runs.';
$string['privacy:metadata:table_sent'] = 'Reminders that were sent.';
$string['privacy:metadata:table_skill'] = 'What people have tried in practice runs.';
$string['privacy:metadata:timecreated'] = 'When it was written down.';
$string['privacy:metadata:timefinished'] = 'When the practice run was finished.';
$string['privacy:metadata:timefirst'] = 'When it worked for the first time.';
$string['privacy:metadata:timelast'] = 'When it worked for the last time.';
$string['privacy:metadata:timesent'] = 'When the reminder was sent.';
$string['privacy:metadata:timestarted'] = 'When the practice run began.';
$string['privacy:metadata:timetrouble'] = 'When it did not work for the last time.';
$string['privacy:metadata:trouble'] = 'How often this person said that it does not work.';
$string['privacy:metadata:userid'] = 'The person.';
$string['privacy:metadata:usermodified'] = 'Who changed it last.';
$string['privacy:run'] = 'Practice run {$a}';
$string['reminder_duty'] = '"{$a->name}" in {$a->course} opens on {$a->time}.

Before your first attempt, a short practice run is needed. It takes a few minutes, and nothing is marked. Do it on the device you will use:

{$a->url}';
$string['reminder_offer'] = '"{$a->name}" in {$a->course} opens on {$a->time}.

You can try beforehand how the questions work. It takes a few minutes, and nothing is marked. Do it on the device you will use:

{$a->url}';
$string['reminder_subject'] = 'Practise before "{$a}"';
$string['report_count'] = '{$a->ready} of {$a->all} students are ready';
$string['report_exempt'] = 'Let through';
$string['report_first'] = 'First time';
$string['report_nogroup'] = 'You are in no group of this course, so there is nobody to show here. Ask the person who manages the course.';
$string['report_none'] = 'Not practised';
$string['report_off'] = 'This quiz has no practice run. Switch it on in the settings of the quiz.';
$string['report_part'] = 'Partly';
$string['report_part_of'] = '{$a->tried} of {$a->total} tried';
$string['report_ready'] = 'Ready';
$string['report_skill'] = 'Way to answer or handle';
$string['report_state'] = 'Practice run';
$string['report_stuck'] = 'Did not work for';
$string['report_time'] = 'Last time';
$string['report_title'] = 'Who has practised';
$string['report_trouble'] = 'Did not work';
$string['report_troublecount'] = 'Times it did not work';
$string['result_complete'] = 'You have tried everything';
$string['result_count'] = '{$a->tried} of {$a->total} done';
$string['result_deleted'] = 'Your answers are deleted. Only what you have tried is kept.';
$string['result_partly'] = 'Not everything is tried yet';
$string['result_trouble'] = 'Something did not work. Tell your teacher before the exam, so that there is time to help.';
$string['sample_choosemany_cable'] = 'Power cable';
$string['sample_choosemany_card'] = 'Memory card';
$string['sample_choosemany_drive'] = 'Hard drive';
$string['sample_choosemany_fan'] = 'Fan';
$string['sample_choosemany_text'] = '<p>Which two of these store data? Choose both.</p>';
$string['sample_choosemany_title'] = 'Things that store data';
$string['sample_chooseone_ampere'] = 'Ampere';
$string['sample_chooseone_kelvin'] = 'Kelvin';
$string['sample_chooseone_metre'] = 'Metre';
$string['sample_chooseone_text'] = '<p>In which unit is electric current measured?</p>';
$string['sample_chooseone_title'] = 'A unit of electric current';
$string['sample_cloze_ampere'] = 'ampere';
$string['sample_cloze_current'] = 'Electric current is measured in the unit ampere. Type the unit:';
$string['sample_cloze_ice'] = 'ice';
$string['sample_cloze_solid'] = 'Solid water is called';
$string['sample_cloze_steam'] = 'steam';
$string['sample_cloze_text'] = '<p>Fill in both gaps.</p>';
$string['sample_cloze_title'] = 'Several gaps';
$string['sample_dragimage_battery'] = 'Battery';
$string['sample_dragimage_lamp'] = 'Lamp';
$string['sample_dragimage_switch'] = 'Switch';
$string['sample_dragimage_text'] = '<p>The picture shows a circuit: a battery on the left, a switch at the top and a lamp on the right. Drag each label to its place.</p>';
$string['sample_dragimage_title'] = 'Label a circuit';
$string['sample_dragmarker_load'] = 'Load';
$string['sample_dragmarker_pivot'] = 'Pivot';
$string['sample_dragmarker_text'] = '<p>The picture shows a beam on a triangle, with a box on its left end. Drag "Pivot" onto the triangle and "Load" onto the box.</p>';
$string['sample_dragmarker_title'] = 'Parts of a lever';
$string['sample_dragtext_ruler'] = 'ruler';
$string['sample_dragtext_text'] = '<p>A [[1]] measures the temperature. A [[2]] measures the voltage.</p>';
$string['sample_dragtext_thermometer'] = 'thermometer';
$string['sample_dragtext_title'] = 'Measuring devices';
$string['sample_dragtext_voltmeter'] = 'voltmeter';
$string['sample_essay_text'] = '<p>Describe in one sentence what a calculator does. Make one word <strong>bold</strong>.</p>';
$string['sample_essay_title'] = 'Describe a device';
$string['sample_gapselect_faster'] = 'faster';
$string['sample_gapselect_slower'] = 'slower';
$string['sample_gapselect_text'] = '<p>Light travels [[1]] than sound.</p>';
$string['sample_gapselect_title'] = 'Light and sound';
$string['sample_matching_force'] = 'Force';
$string['sample_matching_newton'] = 'Newton';
$string['sample_matching_power'] = 'Power';
$string['sample_matching_text'] = '<p>Choose the unit that belongs to each quantity.</p>';
$string['sample_matching_title'] = 'Quantities and units';
$string['sample_matching_volt'] = 'Volt';
$string['sample_matching_voltage'] = 'Voltage';
$string['sample_matching_watt'] = 'Watt';
$string['sample_number_text'] = '<p>One battery gives 1.5 volts. How many volts do three of them give in a row? Type only the number.</p>';
$string['sample_number_title'] = 'Three batteries';
$string['sample_ordering_step1'] = 'Plug in the power cable';
$string['sample_ordering_step2'] = 'Press the power button';
$string['sample_ordering_step3'] = 'Type the password';
$string['sample_ordering_step4'] = 'Open a program';
$string['sample_ordering_text'] = '<p>Put the steps into the right order, the first one on top.</p>';
$string['sample_ordering_title'] = 'Start a computer';
$string['sample_shorttext_text'] = '<p>Type the word <strong>sensor</strong> into the field.</p>';
$string['sample_shorttext_title'] = 'Type a word';
$string['sample_shorttext_word'] = 'sensor';
$string['sample_truefalse_text'] = '<p>A kilobyte is larger than a megabyte.</p>';
$string['sample_truefalse_title'] = 'Kilobyte and megabyte';
$string['sample_upload_text'] = '<p>Upload any small file that holds nothing private, for example an empty document. It is deleted when this practice run is over.</p>';
$string['sample_upload_title'] = 'Hand in a file';
$string['samples_broken'] = 'Not shown, because a quiz uses this question, or it was changed. The other sample is used instead, if there is one.';
$string['samples_choose'] = 'Choose a question';
$string['samples_intro'] = 'Practice runs use these questions. You can take one of your own from a question bank instead, or add one where there is none.';
$string['samples_none'] = 'No sample. Practice runs leave this out.';
$string['samples_nothing'] = 'No question fits. It has to be of this kind, ready, in a question bank you may use, and not part of any quiz.';
$string['samples_package'] = 'Comes with this plugin';
$string['samples_question'] = 'Question';
$string['samples_question_help'] = 'Everybody can see this question as often as they like. Questions that a quiz uses, or may draw at random, are not in the list.';
$string['samples_site'] = 'Chosen for the whole site';
$string['samples_title'] = 'Sample questions';
$string['samples_use'] = 'Use this question';
$string['set_clock'] = 'Show a clock';
$string['set_coach'] = 'Show the coach line';
$string['set_duty'] = 'Practice run needed';
$string['set_duty_help'] = 'The first attempt can only start once every way to answer was tried. "This does not work for me" counts as tried, so nobody gets stuck. Later attempts are not affected.';
$string['set_intro'] = 'Text above the practice run';
$string['set_intro_help'] = 'For example where to get help. It is shown on the start page of the practice run.';
$string['set_length'] = 'Length';
$string['set_reminders'] = 'Remind this many days before';
$string['set_reminders_help'] = 'Up to five numbers with commas in between, for example "7, 2". Only students who have not practised get the message. Leave it empty for no reminder. It needs an opening date of the quiz.';
$string['set_showtypes'] = 'Name the ways to answer';
$string['set_showtypes_help'] = 'The list tells students which kinds of questions may come up. With "No", everybody practises all kinds, and the list tells nothing about this quiz.';
$string['set_techniques'] = 'Ways to answer';
$string['set_validity'] = 'A finished run counts for';
$string['set_validity_help'] = 'When two quizzes need the same ways to answer, students do not have to practise them twice.';
$string['sitepage'] = 'Practice page for the whole site';
$string['sitepage_desc'] = 'A page for everybody with an account, for introduction weeks and the help desk. Its address: {$a}';
$string['skill_certainty'] = 'Say how certain you are';
$string['skill_change'] = 'Change an answer';
$string['skill_check'] = 'Check an answer';
$string['skill_choosemany'] = 'Choose several answers';
$string['skill_chooseone'] = 'Choose one answer';
$string['skill_clear'] = 'Clear a choice';
$string['skill_clock'] = 'Find the clock';
$string['skill_cloze'] = 'Fill in several gaps';
$string['skill_dragimage'] = 'Drag labels onto a picture';
$string['skill_dragmarker'] = 'Place markers on a picture';
$string['skill_dragtext'] = 'Drag words into a text';
$string['skill_essay'] = 'Write a text';
$string['skill_flag'] = 'Flag a question';
$string['skill_gapselect'] = 'Choose words from lists in a text';
$string['skill_goback'] = 'Go back to an earlier question';
$string['skill_keyboard'] = 'Answer with the keyboard';
$string['skill_matching'] = 'Match with lists';
$string['skill_number'] = 'Type a number';
$string['skill_onward'] = 'Go on, without a way back';
$string['skill_ordering'] = 'Put items in order';
$string['skill_review'] = 'Look over all answers';
$string['skill_shorttext'] = 'Type a word';
$string['skill_submit'] = 'Hand in';
$string['skill_truefalse'] = 'True or false';
$string['skill_upload'] = 'Hand in a file';
$string['skill_zoom'] = 'Make the text larger';
$string['start_good'] = 'Good to know';
$string['start_harmless'] = 'Nothing is marked. Your answers are deleted at the end.';
$string['start_heading'] = 'Try the exam before the exam';
$string['start_known'] = 'You know these already: {$a}. To try them again, choose "Practise everything again" at the end.';
$string['start_lead'] = 'A practice run of about {$a} minutes, with easy questions that have nothing to do with the exam.';
$string['start_missing'] = 'Only for teachers: there is no sample question for {$a}. Students practise without it.';
$string['start_possible'] = 'may appear';
$string['start_run'] = 'Start the practice run';
$string['start_skills'] = 'What you will try';
$string['state_done'] = 'Tried';
$string['state_open'] = 'Not yet';
$string['state_trouble'] = 'Did not work';
$string['task_certainty'] = 'Say how certain you are of your answer.';
$string['task_change'] = 'Now change your answer.';
$string['task_check'] = 'Press "{$a}" to see whether your answer is right.';
$string['task_choosemany'] = 'Tick two answers.';
$string['task_chooseone'] = 'Choose one answer.';
$string['task_clean_up'] = 'Delete old practice runs';
$string['task_clear'] = 'Take your answer back: press "{$a}".';
$string['task_clock'] = 'Find the clock at the top. Hide it, then show it again.';
$string['task_cloze'] = 'Fill in both gaps.';
$string['task_dragimage'] = 'Drag each label to its place on the picture.';
$string['task_dragmarker'] = 'Drag both markers onto the picture.';
$string['task_dragtext'] = 'Drag a word into each gap.';
$string['task_essay'] = 'Write a short sentence.';
$string['task_flag'] = 'Flag this question, so that you find it again later.';
$string['task_gapselect'] = 'Choose the right word for the gap.';
$string['task_goback'] = 'Go back to the question before this one.';
$string['task_keyboard'] = 'Change your answer with the keyboard only. The Tab key takes you to the field.';
$string['task_keyboard_choice'] = 'Change your answer with the keyboard only: Tab, then the arrow keys or the space bar.';
$string['task_keyboard_drag'] = 'Move something with the keyboard only: Tab to an item or a gap, then the arrow keys or the space bar.';
$string['task_matching'] = 'Choose the right item in each list.';
$string['task_number'] = 'Type the number into the field.';
$string['task_onward'] = 'Go on to the next question. There is no way back.';
$string['task_ordering'] = 'Drag an item to another place.';
$string['task_other'] = 'Answer this question.';
$string['task_review'] = 'Open the overview of all answers: press "{$a}".';
$string['task_send_reminders'] = 'Remind of practice runs';
$string['task_shorttext'] = 'Type the word into the field.';
$string['task_submit'] = 'Hand in: press "{$a}".';
$string['task_truefalse'] = 'Choose "True" or "False".';
$string['task_upload'] = 'Upload a small file.';
$string['task_zoom'] = 'Make the page larger: Ctrl and +, on a Mac Cmd and +. On a phone, spread two fingers.';
$string['techniques_all'] = 'All that this quiz uses';
$string['timeup'] = 'The time is up. In the exam, the quiz would now be handed in or closed. Here you can simply go on.';
$string['validity_course'] = 'all quizzes of this course';
$string['validity_quiz'] = 'this quiz only';
$string['validity_year'] = 'all quizzes of this site, for a year';
