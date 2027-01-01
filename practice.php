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
 * Start page and result card of the practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- scope logs in and checks the rights.
require(__DIR__ . '/../../../../config.php');

use quizaccess_practice\local\credit;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\output\practice_page;

$cmid = optional_param('cmid', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$scope = match (true) {
    $cmid > 0 => scope::for_quiz($cmid),
    $courseid > 0 => scope::for_course($courseid),
    default => scope::for_site(),
};
$scope->set_up_page($scope->get_url(), 'start');

$open = run::find($scope, run::IN_PROGRESS);
$last = run::find($scope, run::FINISHED);

if ($action !== '') {
    require_sesskey();
    $only = $action === 'start' ? credit::get_open($USER->id, $scope) : null;
    if ($action === 'missing' && $last) {
        $only = array_filter($last->plan->get_skills(), fn($skill) => !$last->plan->is_done($skill));
    }
    $run = run::start($scope, $only ?: null);
    redirect(new moodle_url('/mod/quiz/accessrule/practice/run.php', ['id' => $run->get_id()]));
}

$page = new practice_page($scope, $open, $last);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_practice/practice', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
