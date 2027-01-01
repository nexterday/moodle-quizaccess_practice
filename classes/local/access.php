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
 * Who may see whom.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use cm_info;
use moodle_exception;

/**
 * Rights and groups of staff. Every page, download and action for staff asks here.
 */
final class access {
    /**
     * Logs in to a quiz and checks a right.
     *
     * @param int $cmid course module of the quiz
     * @param string $capability the right, without "quizaccess/practice:"
     * @return cm_info
     */
    public static function require_staff(int $cmid, string $capability): cm_info {
        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
        require_login($course, false, $cm);
        require_capability("quizaccess/practice:$capability", \context_module::instance($cm->id));
        return $cm;
    }

    /**
     * Groups whose people somebody may see in a quiz.
     *
     * @param cm_info $cm the quiz
     * @return int[]|null numbers of groups, null for everybody. An empty list means nobody.
     */
    public static function get_groups(cm_info $cm): ?array {
        $context = \context_module::instance($cm->id);
        if (
            groups_get_activity_groupmode($cm) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', $context)
        ) {
            return null;
        }
        return array_map('intval', array_keys(groups_get_activity_allowed_groups($cm) ?: []));
    }

    /**
     * Query for the students somebody may see.
     *
     * @param cm_info $cm the quiz
     * @param int $groupid only this group, 0 for all that are allowed
     * @param string $prefix beginning of the names of the values
     * @return array query for the numbers of people, and its values
     */
    public static function get_students_sql(cm_info $cm, int $groupid, string $prefix = 'practice'): array {
        $allowed = self::get_groups($cm);
        if ($allowed !== null) {
            $groups = $groupid ? array_intersect([$groupid], $allowed) : $allowed;
        } else {
            // A group of another course has nothing to tell here.
            $known = $groupid && groups_group_exists($groupid) && groups_get_group($groupid)->courseid == $cm->course;
            $groups = $groupid ? ($known ? [$groupid] : []) : 0;
        }
        if ($groups === []) {
            return ['SELECT id FROM {user} WHERE 1 = 0', []];
        }
        [$sql, $params] = get_enrolled_sql(\context_module::instance($cm->id), 'mod/quiz:attempt', $groups, true);
        // The report builder wants names of its own.
        $named = [];
        foreach ($params as $name => $value) {
            $named["$prefix$name"] = $value;
        }
        return [preg_replace('/:(\w+)/', ":$prefix$1", $sql), $named];
    }

    /**
     * Refuses a person or a group that somebody may not see.
     *
     * @param cm_info $cm the quiz
     * @param int $userid number of the person, or 0
     * @param int $groupid number of the group, or 0
     */
    public static function require_target(cm_info $cm, int $userid, int $groupid): void {
        global $DB;
        $allowed = self::get_groups($cm);
        if ($groupid) {
            $fits = $allowed !== null ? in_array($groupid, $allowed, true)
                : $DB->record_exists('groups', ['id' => $groupid, 'courseid' => $cm->course]);
        } else {
            [$sql, $params] = self::get_students_sql($cm, 0);
            $sql = "SELECT 1 FROM {user} WHERE id = :target AND id IN ($sql)";
            $fits = $DB->record_exists_sql($sql, ['target' => $userid] + $params);
        }
        if (!$fits) {
            throw new moodle_exception('error_target', 'quizaccess_practice');
        }
    }
}
