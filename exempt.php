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
 * Lets a person or a group through.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- access::require_staff() logs in and checks the right.
require(__DIR__ . '/../../../../config.php');

use quizaccess_practice\form\exempt_form;
use quizaccess_practice\local\access;
use quizaccess_practice\local\exemptions;

$cmid = required_param('cmid', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

$cm = access::require_staff($cmid, 'exempt');
$params = ['cmid' => $cmid] + ($userid ? ['userid' => $userid] : []);
$PAGE->set_url(new moodle_url('/mod/quiz/accessrule/practice/exempt.php', $params));
$PAGE->set_pagelayout('report');
$PAGE->add_body_class('limitedwidth');
$PAGE->set_title(get_string('exempt', 'quizaccess_practice') . ': ' . format_string($cm->name));
$PAGE->set_heading($cm->get_course()->fullname);
$PAGE->activityheader->disable();

$back = has_capability('quizaccess/practice:viewreport', $cm->context)
    ? new moodle_url('/mod/quiz/accessrule/practice/report.php', ['cmid' => $cmid])
    : new moodle_url('/mod/quiz/view.php', ['id' => $cmid]);
$data = ['cmid' => $cmid, 'userid' => $userid];
if ($userid) {
    access::require_target($cm, $userid, 0);
    $user = core_user::get_user($userid, '*', MUST_EXIST);
    $data['name'] = fullname($user, has_capability('moodle/site:viewfullnames', $cm->context));
} else {
    $allowed = access::get_groups($cm);
    $data['groups'] = [];
    foreach (groups_get_all_groups($cm->course, 0, $cm->groupingid) as $group) {
        if ($allowed === null || in_array((int) $group->id, $allowed, true)) {
            $data['groups'][$group->id] = format_string($group->name, true, ['context' => $cm->context]);
        }
    }
    if (!$data['groups']) {
        redirect($back, get_string('exempt_nogroups', 'quizaccess_practice'), null, \core\output\notification::NOTIFY_INFO);
    }
}
$form = new exempt_form(null, $data);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($values = $form->get_data()) {
    exemptions::add($cm, $userid, $userid ? 0 : (int) $values->groupid, $values->reason);
    redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exempt', 'quizaccess_practice'));
$form->display();
echo $OUTPUT->footer();
