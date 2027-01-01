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
 * Who has practised, and where people got stuck.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- access::require_staff() logs in and checks the right.
require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use core_reportbuilder\system_report_factory;
use quizaccess_practice\local\access;
use quizaccess_practice\local\exemptions;
use quizaccess_practice\local\figures;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\techniques;
use quizaccess_practice\reportbuilder\local\systemreports\people;

$cmid = required_param('cmid', PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);

$cm = access::require_staff($cmid, 'viewreport');
$url = new moodle_url('/mod/quiz/accessrule/practice/report.php', ['cmid' => $cmid]);
$mayexempt = has_capability('quizaccess/practice:exempt', $cm->context);
if ($delete && $mayexempt && data_submitted()) {
    require_sesskey();
    exemptions::delete($cm, $delete);
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_url($url);
$PAGE->set_pagelayout('report');
$PAGE->add_body_class('limitedwidth');
$PAGE->set_title(get_string('report_title', 'quizaccess_practice') . ': ' . format_string($cm->name));
$PAGE->set_heading($cm->get_course()->fullname);
$PAGE->activityheader->disable();
$PAGE->navbar->add(get_string('report_title', 'quizaccess_practice'));

$groupid = (int) groups_get_activity_group($cm, true);
$settings = settings::of_quiz($cm->instance);
$nogroup = access::get_groups($cm) === [];
$data = [
    'off' => !$settings,
    'nogroup' => $nogroup,
    // Without a group the menu would say "All participants", which is not true.
    'groupmenu' => $nogroup ? '' : groups_print_activity_menu($cm, $url, true),
    'samplesurl' => has_capability('quizaccess/practice:manage', context_course::instance($cm->course))
        ? (new moodle_url('/mod/quiz/accessrule/practice/samples.php', ['courseid' => $cm->course]))->out(false) : '',
];
if ($settings && !$nogroup) {
    $figures = new figures($cm, $settings, $groupid);
    $count = $figures->count();
    $trouble = [];
    foreach ($figures->get_trouble() as $skill => $people) {
        $trouble[] = ['name' => techniques::get_label($skill), 'people' => $people];
    }
    $report = system_report_factory::create(people::class, $cm->context, parameters: ['groupid' => $groupid]);
    $exempturl = new moodle_url('/mod/quiz/accessrule/practice/exempt.php', ['cmid' => $cmid]);
    $data += [
        'show' => true,
        'count' => $count,
        'percent' => $count['all'] ? round(100 * $count['ready'] / $count['all']) : 0,
        'trouble' => $trouble,
        'table' => $report->output(),
        'mayexempt' => $mayexempt,
        'exempturl' => $mayexempt && groups_get_all_groups($cm->course, 0, $cm->groupingid) ? $exempturl->out(false) : '',
        'exemptions' => $mayexempt ? exemptions::get_all($cm) : [],
        'action' => $url->out(false),
        'sesskey' => sesskey(),
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_practice/report', $data);
echo $OUTPUT->footer();
