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
 * Reacts to events.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use quizaccess_practice\local\quiz_reader;

/**
 * Keeps what this plugin knows about quizzes up to date.
 */
final class observer {
    /**
     * A question was added to a quiz, removed or replaced.
     *
     * @param \core\event\base $event event of a slot
     */
    public static function slots_changed(\core\event\base $event): void {
        // New page numbers for the whole quiz come with the quiz itself as their object.
        quiz_reader::forget((int) ($event->other['quizid'] ?? $event->objectid));
    }
}
