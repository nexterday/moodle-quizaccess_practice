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
 * Base of the events of a practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\event;

/**
 * What the events of a practice run have in common.
 */
abstract class run_event extends \core\event\base {
    /**
     * Creates the event.
     *
     * @param \stdClass $row row of the run
     * @return self
     */
    public static function create_from_row(\stdClass $row): self {
        $event = static::create([
            'objectid' => $row->id,
            'contextid' => $row->contextid,
            'userid' => $row->userid,
            'relateduserid' => $row->userid,
            'other' => ['quizid' => (int) $row->quizid, 'preview' => (bool) $row->preview],
        ]);
        $event->add_record_snapshot('quizaccess_practice_run', $row);
        return $event;
    }

    /**
     * Table and level of the event.
     */
    protected function init() {
        $this->data['objecttable'] = 'quizaccess_practice_run';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['crud'] = 'u';
    }

    /**
     * Page the event belongs to.
     *
     * @return \moodle_url
     */
    public function get_url() {
        if ($this->contextlevel == CONTEXT_MODULE) {
            return new \moodle_url('/mod/quiz/view.php', ['id' => $this->contextinstanceid]);
        }
        $params = $this->contextlevel == CONTEXT_COURSE ? ['courseid' => $this->courseid] : [];
        return new \moodle_url('/mod/quiz/accessrule/practice/practice.php', $params);
    }

    /**
     * Runs are restored with new numbers.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quizaccess_practice_run', 'restore' => 'quizaccess_practice_run'];
    }

    /**
     * Quizzes are restored with new numbers.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['quizid' => ['db' => 'quiz', 'restore' => 'quiz']];
    }
}
