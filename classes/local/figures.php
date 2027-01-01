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
 * Numbers for the staff page.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use cm_info;

/**
 * Counts who has practised and where people got stuck.
 */
final class figures {
    /**
     * Creates the figures for a quiz.
     *
     * @param cm_info $cm the quiz
     * @param settings $settings settings of its practice run
     * @param int $groupid only this group, 0 for all that are allowed
     */
    public function __construct(
        /** @var cm_info the quiz */
        private readonly cm_info $cm,
        /** @var settings settings of its practice run */
        private readonly settings $settings,
        /** @var int only this group */
        private readonly int $groupid,
    ) {
    }

    /**
     * Techniques that are needed, the same list that the gate asks for.
     *
     * @return string[]
     */
    public function get_needed(): array {
        global $DB;
        $quiz = $DB->get_record('quiz', ['id' => $this->cm->instance], '*', MUST_EXIST);
        $scope = scope::of_quiz($this->cm->get_course(), $this->cm, $quiz, $this->settings, true);
        return [...$scope->get_answering(), 'submit'];
    }

    /**
     * Query with one row for each person who has tried something: how many of the needed techniques, and when.
     *
     * @param string $prefix beginning of the names of the values
     * @return array query and its values
     */
    public function get_tried_sql(string $prefix = 'practice'): array {
        global $DB;
        [$in, $params] = $DB->get_in_or_equal($this->get_needed(), SQL_PARAMS_NAMED, "{$prefix}skill");
        [$where, $more] = credit::get_where($this->settings, (int) $this->cm->course, (int) $this->cm->instance, $prefix);
        $sql = "SELECT userid, COUNT(DISTINCT CASE WHEN skill $in THEN skill END) AS tried,
                       MAX(COALESCE(timelast, timetrouble)) AS lasttime
                  FROM {quizaccess_practice_skill}
                 WHERE $where
              GROUP BY userid";
        return [$sql, $params + $more];
    }

    /**
     * Query for the people who were let through, alone or with a group.
     *
     * @param string $prefix beginning of the names of the values
     * @return array query and its values
     */
    public function get_exempt_sql(string $prefix = 'practice'): array {
        $sql = "SELECT e.userid FROM {quizaccess_practice_exempt} e WHERE e.quizid = :{$prefix}quiz1 AND e.userid > 0
                 UNION
                SELECT m.userid FROM {quizaccess_practice_exempt} e JOIN {groups_members} m ON m.groupid = e.groupid
                 WHERE e.quizid = :{$prefix}quiz2";
        return [$sql, ["{$prefix}quiz1" => $this->cm->instance, "{$prefix}quiz2" => $this->cm->instance]];
    }

    /**
     * How many students there are, and how many are ready.
     *
     * @return array with the keys all and ready
     */
    public function count(): array {
        global $DB;
        [$students, $params] = access::get_students_sql($this->cm, $this->groupid);
        [$tried, $more] = $this->get_tried_sql();
        $row = $DB->get_record_sql(
            "SELECT COUNT(1) AS everybody, SUM(CASE WHEN t.tried >= :needed THEN 1 ELSE 0 END) AS ready
               FROM {user} u
          LEFT JOIN ($tried) t ON t.userid = u.id
              WHERE u.id IN ($students)",
            ['needed' => count($this->get_needed())] + $params + $more
        );
        return ['all' => (int) $row->everybody, 'ready' => (int) $row->ready];
    }

    /**
     * Techniques that did not work for somebody and have not worked since, the most frequent first.
     *
     * @return array technique => number of people
     */
    public function get_trouble(): array {
        global $DB;
        [$students, $params] = access::get_students_sql($this->cm, $this->groupid);
        [$where, $more] = credit::get_where($this->settings, (int) $this->cm->course, (int) $this->cm->instance, 'practice');
        return array_map('intval', $DB->get_records_sql_menu(
            "SELECT skill, COUNT(DISTINCT userid) AS people
               FROM {quizaccess_practice_skill}
              WHERE $where AND timetrouble > COALESCE(timelast, 0) AND userid IN ($students)
           GROUP BY skill
           ORDER BY people DESC, skill",
            $params + $more
        ));
    }
}
