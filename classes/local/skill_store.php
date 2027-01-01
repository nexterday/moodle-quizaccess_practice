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
 * Who has tried what.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * Keeps one row for each person, place and technique. The run itself is deleted after a while, this stays.
 */
final class skill_store {
    /**
     * Notes what somebody did in a run.
     *
     * @param int $userid number of the person
     * @param int $courseid number of the course, 0 for the site
     * @param int $quizid number of the quiz, 0 without one
     * @param string $skill name of the technique
     * @param bool $trouble whether it did not work
     */
    public static function record(int $userid, int $courseid, int $quizid, string $skill, bool $trouble): void {
        global $DB;
        $now = \core\di::get(\core\clock::class)->time();
        $key = ['userid' => $userid, 'quizid' => $quizid, 'courseid' => $courseid, 'skill' => $skill];
        $row = $DB->get_record('quizaccess_practice_skill', $key);
        if (!$row) {
            $row = (object) ($key + ['trouble' => 0]);
            try {
                $row->id = $DB->insert_record('quizaccess_practice_skill', $row);
            } catch (\dml_write_exception) {
                // A second window was faster.
                $row = $DB->get_record('quizaccess_practice_skill', $key, '*', MUST_EXIST);
            }
        }
        if ($trouble) {
            $row->trouble = min(99, $row->trouble + 1);
            $row->timetrouble = $now;
        } else {
            $row->timefirst ??= $now;
            $row->timelast = $now;
        }
        $DB->update_record('quizaccess_practice_skill', $row);
    }
}
