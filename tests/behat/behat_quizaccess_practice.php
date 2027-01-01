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
 * Steps for the browser tests.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalNotNeeded
require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps of Exam practice run.
 */
class behat_quizaccess_practice extends behat_base {
    /**
     * Pages of this plugin: "quiz" with its name and "course" with its short name.
     *
     * @param string $type kind of the page
     * @param string $identifier name of the quiz or short name of the course
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        $find = function () use ($DB, $identifier): int {
            $quizid = $DB->get_field('quiz', 'id', ['name' => $identifier], MUST_EXIST);
            return get_coursemodule_from_instance('quiz', $quizid, 0, false, MUST_EXIST)->id;
        };
        $params = match (strtolower($type)) {
            'quiz' => ['cmid' => $find()],
            'course' => ['courseid' => $this->get_course_id($identifier)],
            default => throw new coding_exception("Unknown page: $type"),
        };
        return new moodle_url('/mod/quiz/accessrule/practice/practice.php', $params);
    }

    /**
     * Switches the practice run of a quiz on.
     *
     * @Given /^the quiz "(?P<name>[^"]*)" has the practice run "(?P<preset>[^"]*)"$/
     * @param string $name name of the quiz
     * @param string $preset offer or exam
     */
    public function the_quiz_has_the_practice_run(string $name, string $preset): void {
        global $DB;
        $quizid = $DB->get_field('quiz', 'id', ['name' => $name], MUST_EXIST);
        \quizaccess_practice\local\settings::from_preset($preset)->save($quizid);
    }
}
