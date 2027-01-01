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
 * Event for a fault that let somebody through.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\event;

/**
 * The check for a practice run failed, so the person could start without one.
 */
class gate_failed extends \core\event\base {
    /**
     * Level and kind of the event.
     */
    protected function init() {
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['crud'] = 'r';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_gate_failed', 'quizaccess_practice');
    }

    /**
     * What happened.
     *
     * @return string
     */
    public function get_description() {
        return "The practice run of the quiz with course module id '$this->contextinstanceid' could not be checked for the user "
            . "with id '$this->relateduserid', who was let through. Error: '{$this->other['error']}'.";
    }

    /**
     * Page the event belongs to.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/quiz/view.php', ['id' => $this->contextinstanceid]);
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
