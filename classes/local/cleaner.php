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
 * Deletes what is not needed any more.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * The only place that deletes runs, so their answers never stay behind.
 */
final class cleaner {
    /** @var int how many runs are deleted at once */
    private const CHUNK = 500;

    /**
     * Deletes runs together with their answers.
     *
     * @param string $where condition for the table of runs, with named values
     * @param array $params the values
     */
    public static function delete_runs(string $where, array $params): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $runs = $DB->get_records_select_menu('quizaccess_practice_run', $where, $params, '', 'id, qubaid');
        foreach (array_chunk($runs, self::CHUNK, true) as $chunk) {
            $usages = array_filter($chunk);
            if ($usages) {
                \question_engine::delete_questions_usage_by_activities(new \qubaid_list($usages));
            }
            $DB->delete_records_list('quizaccess_practice_run', 'id', array_keys($chunk));
        }
    }

    /**
     * Deletes everything about a quiz.
     *
     * @param int $quizid number of the quiz
     */
    public static function delete_quiz(int $quizid): void {
        global $DB;
        if (!$quizid) {
            return;
        }
        self::delete_runs('quizid = :quizid', ['quizid' => $quizid]);
        foreach (['', '_skill', '_exempt', '_sent'] as $table) {
            $DB->delete_records("quizaccess_practice$table", ['quizid' => $quizid]);
        }
        quiz_reader::forget($quizid);
    }
}
