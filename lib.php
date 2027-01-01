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
 * Callbacks of Exam practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sends a file of a sample question, for example the picture of a drag and drop question.
 *
 * Called by question_pluginfile() for every usage of this component. The person has to own the practice run; nothing
 * else is asked, because the samples are the same for everybody and hold nothing from a quiz.
 *
 * @param stdClass|null $course course of the file, not used
 * @param context $context context the question belongs to
 * @param string $component component of the file
 * @param string $filearea file area
 * @param int $qubaid question usage of the run
 * @param int $slot question in the usage
 * @param array $args rest of the path
 * @param bool $forcedownload whether the browser has to save the file
 * @param array $options options for sending it
 */
function quizaccess_practice_question_pluginfile(
    $course,
    $context,
    $component,
    $filearea,
    $qubaid,
    $slot,
    $args,
    $forcedownload,
    array $options = []
) {
    require_login(null, false);
    $file = \quizaccess_practice\local\sample_file::find(
        $context,
        $component,
        $filearea,
        (int) $qubaid,
        (int) $slot,
        $args,
        (bool) $forcedownload
    );
    if (!$file) {
        send_file_not_found();
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Adds the practice page to the navigation of a course.
 *
 * @param navigation_node $navigation the node of the course
 * @param stdClass $course the course
 * @param context_course $context its context
 */
function quizaccess_practice_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if ((int) $course->id === (int) SITEID || isguestuser() || !get_config('quizaccess_practice', 'coursepage')) {
        return;
    }
    $navigation->add(
        get_string('pluginname', 'quizaccess_practice'),
        new moodle_url('/mod/quiz/accessrule/practice/practice.php', ['courseid' => $course->id]),
        navigation_node::TYPE_CUSTOM,
        null,
        'quizaccess_practice'
    );
}
