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
 * Questions of a practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- scope logs in and checks the rights.
require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\output\run_page;

$id = required_param('id', PARAM_INT);
$page = optional_param('page', null, PARAM_INT);

// Log in before the run is looked up, else every visitor could ask for numbers.
require_login(null, false);
$run = run::load($id);
$scope = scope::for_run($run->get_row());
if ($run->is_finished()) {
    redirect($scope->get_url());
}
// The back button must ask the server again, as in the quiz.
$PAGE->set_cacheable(false);

if (data_submitted()) {
    require_sesskey();
    if (optional_param('finish', false, PARAM_BOOL)) {
        $run->finish();
        redirect($scope->get_url());
    }
    $from = required_param('from', PARAM_INT);
    $target = match (true) {
        optional_param('next', '', PARAM_RAW) !== '' => $from + 1,
        optional_param('previous', '', PARAM_RAW) !== '' => $from - 1,
        default => optional_param('goto', $from, PARAM_INT),
    };
    $address = new moodle_url('/mod/quiz/accessrule/practice/run.php', ['id' => $id, 'page' => $target]);
    if ($from !== $run->get_allowed_page($from) || $from >= $run->plan->count_pages()) {
        // Another window of the same person has gone on already.
        redirect($address);
    }
    // Names of tasks. Anything that is not a task of this page is ignored later.
    $read = fn(string $field) => preg_split('/[^a-z0-9_]+/', optional_param($field, '', PARAM_RAW), -1, PREG_SPLIT_NO_EMPTY);
    try {
        $run->process(
            $from,
            [...$read('coachdone'), ...$read('tick')],
            [...$read('coachtrouble'), ...$read('notwork')],
            optional_param('timeup', false, PARAM_BOOL)
        );
    } catch (question_out_of_sequence_exception) {
        $text = get_string('submissionoutofsequencefriendlymessage', 'question');
        redirect($address, $text, null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect($address);
}

$page = $run->get_allowed_page($page ?? $run->plan->get('furthest'));
$run->visit($page);
$view = new run_page($scope, $run, $page);
$scope->set_up_page($view->get_url($page), 'run');
if (method_exists($PAGE, 'set_show_navigation_footer')) {
    // Newer than Moodle 5.0.
    $PAGE->set_show_navigation_footer(false);
}
\core\session\manager::keepalive();

// The same scripts, clock and navigation as in an attempt.
$usage = $run->get_usage();
if (!$view->is_overview()) {
    foreach ($run->plan->get_slots_on($page) as $slot) {
        $usage->render_question_head_html($slot);
    }
    question_engine::initialise_js();
    $PAGE->requires->js_init_call('M.mod_quiz.init_attempt_form', null, false, quiz_get_js_module());
    $left = $run->get_seconds_left();
    if ($left !== null) {
        $PAGE->requires->js_init_call('M.mod_quiz.timer.init', [$left, true], false, quiz_get_js_module());
    }
}
$block = new block_contents();
$block->attributes['id'] = 'mod_quiz_navblock';
$block->attributes['role'] = 'navigation';
$block->title = get_string('quiznavigation', 'quiz');
$block->content = $OUTPUT->render_from_template('quizaccess_practice/navigation', $view->export_navigation());
$PAGE->blocks->show_only_fake_blocks();
$regions = $PAGE->blocks->get_regions();
$PAGE->blocks->add_fake_block($block, reset($regions));

$data = $view->export_for_template($OUTPUT);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_practice/run', $data);
echo $OUTPUT->footer();
