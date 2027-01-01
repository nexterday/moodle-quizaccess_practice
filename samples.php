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
 * Sample questions of a course or the site.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

use quizaccess_practice\form\sample_form;
use quizaccess_practice\local\own_samples;
use quizaccess_practice\local\sample_library;
use quizaccess_practice\local\techniques;

$courseid = optional_param('courseid', 0, PARAM_INT);
$skill = optional_param('skill', '', PARAM_ALPHANUMEXT);
$remove = optional_param('remove', '', PARAM_ALPHANUMEXT);

if ($courseid == SITEID) {
    $courseid = 0;
}
$course = $courseid ? get_course($courseid) : get_site();
require_login($courseid ? $course : null, false);
$context = $courseid ? context_course::instance($courseid) : context_system::instance();
require_capability('quizaccess/practice:manage', $context);

$url = new moodle_url('/mod/quiz/accessrule/practice/samples.php', $courseid ? ['courseid' => $courseid] : []);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout($courseid ? 'incourse' : 'admin');
$PAGE->add_body_class('limitedwidth');
$PAGE->set_title(get_string('samples_title', 'quizaccess_practice'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->navbar->add(get_string('samples_title', 'quizaccess_practice'), $url);

if ($remove !== '' && data_submitted()) {
    require_sesskey();
    own_samples::remove($remove, $context, $courseid);
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$output = '';
if ($skill !== '') {
    if (!in_array($skill, techniques::get_all(), true)) {
        throw new moodle_exception('error_question', 'quizaccess_practice', $url);
    }
    $questions = own_samples::get_offered($skill, $courseid);
    $form = new sample_form(null, ['courseid' => $courseid, 'skill' => $skill, 'questions' => $questions]);
    if ($form->is_cancelled()) {
        redirect($url);
    }
    if ($data = $form->get_data()) {
        own_samples::choose($skill, $context, $courseid, (int) $data->questionid);
        redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $output = $OUTPUT->heading(techniques::get_label($skill), 3);
    if ($questions) {
        $output .= $form->render();
    } else {
        $output .= $OUTPUT->notification(get_string('samples_nothing', 'quizaccess_practice'), 'info', false)
            . $OUTPUT->single_button($url, get_string('back'), 'get');
    }
} else {
    $rows = [];
    foreach (techniques::get_all() as $name) {
        $own = own_samples::get_row($name, $courseid);
        $rows[] = [
            'name' => techniques::get_label($name),
            'own' => $own ? format_string($own->name, true, ['context' => $context]) : '',
            'broken' => $own && !$own->usable,
            'package' => !$own && sample_library::has_sample($name),
            'site' => !$own && $courseid && own_samples::get_question_id($name, 0) !== null,
            'skill' => $name,
            'url' => (new moodle_url($url, ['skill' => $name]))->out(false),
        ];
    }
    $output = $OUTPUT->render_from_template('quizaccess_practice/samples', [
        'rows' => $rows, 'action' => $url->out(false), 'sesskey' => sesskey(),
    ]);
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('samples_title', 'quizaccess_practice'));
echo $output;
echo $OUTPUT->footer();
