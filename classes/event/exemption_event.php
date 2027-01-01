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
 * Base of the events about exemptions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\event;

/**
 * What the events about exemptions have in common.
 */
abstract class exemption_event extends \core\event\base {
    /**
     * Creates the event. The reason is not part of it, because it may hold something private.
     *
     * @param \stdClass $row row of the exemption
     * @param \cm_info $cm the quiz
     * @return self
     */
    public static function create_from_row(\stdClass $row, \cm_info $cm): self {
        $data = [
            'objectid' => $row->id,
            'context' => $cm->context,
            'other' => ['quizid' => (int) $row->quizid, 'groupid' => (int) $row->groupid],
        ];
        if ($row->userid) {
            $data['relateduserid'] = $row->userid;
        }
        return static::create($data);
    }

    /**
     * Table and level of the event.
     */
    protected function init() {
        $this->data['objecttable'] = 'quizaccess_practice_exempt';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['crud'] = 'c';
    }

    /**
     * Who it is about, for the description.
     *
     * @return string
     */
    protected function describe_target(): string {
        $groupid = $this->other['groupid'];
        return $groupid ? "the group with id '$groupid'" : "the user with id '$this->relateduserid'";
    }

    /**
     * Page the event belongs to.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/quiz/accessrule/practice/report.php', ['cmid' => $this->contextinstanceid]);
    }

    /**
     * Exemptions are restored with new numbers.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quizaccess_practice_exempt', 'restore' => 'quizaccess_practice_exempt'];
    }

    /**
     * So are quizzes and groups.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return [
            'quizid' => ['db' => 'quiz', 'restore' => 'quiz'],
            'groupid' => ['db' => 'groups', 'restore' => 'group'],
        ];
    }
}
