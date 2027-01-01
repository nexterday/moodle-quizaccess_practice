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
 * Base of the events about own samples.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\event;

/**
 * What the events about own samples have in common.
 */
abstract class sample_event extends \core\event\base {
    /**
     * Creates the event.
     *
     * @param \stdClass $row row of the sample
     * @param \context $context context of the course or the site
     * @return self
     */
    public static function create_from_row(\stdClass $row, \context $context): self {
        return static::create(['objectid' => $row->id, 'context' => $context, 'other' => ['skill' => $row->skill]]);
    }

    /**
     * Table and level of the event.
     */
    protected function init() {
        $this->data['objecttable'] = 'quizaccess_practice_sample';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['crud'] = 'c';
    }

    /**
     * Page the event belongs to.
     *
     * @return \moodle_url
     */
    public function get_url() {
        $params = $this->contextlevel == CONTEXT_COURSE ? ['courseid' => $this->courseid] : [];
        return new \moodle_url('/mod/quiz/accessrule/practice/samples.php', $params);
    }

    /**
     * Samples are restored with new numbers.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quizaccess_practice_sample', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Nothing else has a number.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
