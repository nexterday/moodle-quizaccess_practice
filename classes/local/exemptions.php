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
 * People and groups who need no practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use cm_info;
use stdClass;

/**
 * Lets people through, takes it back, and lists who was let through.
 */
final class exemptions {
    /** @var int longest reason */
    public const MAX_REASON = 500;

    /**
     * Lets a person or a group through.
     *
     * @param cm_info $cm the quiz
     * @param int $userid number of the person, or 0
     * @param int $groupid number of the group, or 0
     * @param string $reason why
     */
    public static function add(cm_info $cm, int $userid, int $groupid, string $reason): void {
        global $DB, $USER;
        access::require_target($cm, $userid, $groupid);
        $key = ['quizid' => $cm->instance, 'userid' => $groupid ? 0 : $userid, 'groupid' => $groupid];
        if ($DB->record_exists('quizaccess_practice_exempt', $key)) {
            return;
        }
        $row = (object) ($key + [
            'reason' => \core_text::substr(trim($reason), 0, self::MAX_REASON),
            'usermodified' => $USER->id,
            'timecreated' => \core\di::get(\core\clock::class)->time(),
        ]);
        $row->id = $DB->insert_record('quizaccess_practice_exempt', $row);
        \quizaccess_practice\event\exemption_created::create_from_row($row, $cm)->trigger();
    }

    /**
     * Takes it back.
     *
     * @param cm_info $cm the quiz
     * @param int $id number of the exemption
     */
    public static function delete(cm_info $cm, int $id): void {
        global $DB;
        $row = $DB->get_record('quizaccess_practice_exempt', ['id' => $id, 'quizid' => $cm->instance], '*', MUST_EXIST);
        access::require_target($cm, (int) $row->userid, (int) $row->groupid);
        $DB->delete_records('quizaccess_practice_exempt', ['id' => $id]);
        \quizaccess_practice\event\exemption_deleted::create_from_row($row, $cm)->trigger();
    }

    /**
     * All that somebody may see.
     *
     * @param cm_info $cm the quiz
     * @return stdClass[] rows with the fields id, name, reason and isgroup
     */
    public static function get_all(cm_info $cm): array {
        global $DB;
        [$sql, $params] = access::get_students_sql($cm, 0);
        $fields = \core_user\fields::for_name()->get_sql('u', false, 'user_')->selects;
        $rows = $DB->get_records_sql(
            "SELECT e.id, e.reason, e.groupid, g.name AS groupname $fields
               FROM {quizaccess_practice_exempt} e
          LEFT JOIN {user} u ON u.id = e.userid
          LEFT JOIN {groups} g ON g.id = e.groupid
              WHERE e.quizid = :quizid AND (e.groupid > 0 OR e.userid IN ($sql))
           ORDER BY e.timecreated DESC, e.id DESC",
            ['quizid' => $cm->instance] + $params
        );
        $allowed = access::get_groups($cm);
        $result = [];
        foreach ($rows as $row) {
            if ($row->groupid && (!$row->groupname || ($allowed !== null && !in_array((int) $row->groupid, $allowed, true)))) {
                continue;
            }
            $user = new stdClass();
            username_load_fields_from_object($user, $row, 'user_');
            // Plain text. The template escapes it.
            $name = $row->groupid
                ? format_string($row->groupname, true, ['context' => \context_course::instance($cm->course), 'escape' => false])
                : fullname($user, has_capability('moodle/site:viewfullnames', $cm->context));
            $result[] = (object) [
                'id' => (int) $row->id, 'name' => $name, 'reason' => $row->reason, 'isgroup' => (bool) $row->groupid,
            ];
        }
        return $result;
    }
}
