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
 * Task that deletes what nobody needs any more.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\task;

use quizaccess_practice\local\cleaner;

/**
 * Runs every night.
 */
class clean_up extends \core\task\scheduled_task {
    /**
     * Name for the list of tasks.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_clean_up', 'quizaccess_practice');
    }

    /**
     * Deletes old and lost data.
     */
    public function execute() {
        cleaner::clean_up((int) get_config('quizaccess_practice', 'keepdays'));
    }
}
