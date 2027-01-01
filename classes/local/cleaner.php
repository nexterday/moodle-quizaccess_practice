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

    /** @var int days after which a run that nobody finished is deleted */
    private const OPEN_DAYS = 7;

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

    /**
     * Deletes rows about people.
     *
     * @param string $where condition that fits all the tables, with named values
     * @param array $params the values
     * @param string[] $tables which tables
     */
    public static function delete_people(
        string $where,
        array $params,
        array $tables = ['run', 'skill', 'exempt', 'sent']
    ): void {
        global $DB;
        foreach ($tables as $table) {
            if ($table === 'run') {
                self::delete_runs($where, $params);
            } else {
                $DB->delete_records_select("quizaccess_practice_$table", $where, $params);
            }
        }
    }

    /**
     * Deletes what belongs to a course itself. Its quizzes are deleted one by one before.
     *
     * @param int $courseid number of the course
     */
    public static function delete_course(int $courseid): void {
        if ($courseid) {
            self::delete_people('courseid = :courseid', ['courseid' => $courseid], ['run', 'skill']);
            own_samples::delete_all($courseid);
        }
    }

    /**
     * Empties a course for the next people. Settings, own samples and groups that were let through stay.
     *
     * @param int $courseid number of the course
     */
    public static function reset_course(int $courseid): void {
        global $DB;
        if (!$courseid) {
            return;
        }
        self::delete_people('courseid = :courseid', ['courseid' => $courseid], ['run', 'skill']);
        $where = 'userid > 0 AND quizid IN (SELECT id FROM {quiz} WHERE course = :courseid)';
        self::delete_people($where, ['courseid' => $courseid], ['exempt', 'sent']);
        $DB->delete_records_select('quizaccess_practice_exempt', 'groupid > 0 AND groupid NOT IN (SELECT id FROM {groups})');
    }

    /**
     * Deletes runs that were left open, old data, and rows of quizzes that are gone.
     *
     * @param int $days how many days data about people is kept, 0 for ever
     */
    public static function clean_up(int $days): void {
        global $DB;
        $now = \core\di::get(\core\clock::class)->time();
        self::delete_runs(
            'state <> :finished AND timemodified < :since',
            ['finished' => run::FINISHED, 'since' => $now - self::OPEN_DAYS * DAYSECS]
        );
        if ($days > 0) {
            $since = $now - $days * DAYSECS;
            self::delete_runs('timemodified < :since', ['since' => $since]);
            $old = 'COALESCE(timelast, 0) < :since1 AND COALESCE(timetrouble, 0) < :since2';
            $DB->delete_records_select('quizaccess_practice_skill', $old, ['since1' => $since, 'since2' => $since]);
            $DB->delete_records_select('quizaccess_practice_sent', 'timesent < :since', ['since' => $since]);
        }
        $lost = 'quizid > 0 AND quizid NOT IN (SELECT id FROM {quiz})';
        self::delete_people($lost, []);
        $DB->delete_records_select('quizaccess_practice', $lost);
    }
}
