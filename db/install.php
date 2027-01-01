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
 * Runs once, right after the tables were created.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Asks cron to write the sample questions, so the first student does not have to wait for them.
 *
 * The question types may not be installed yet at this moment, therefore nothing is created here.
 */
function xmldb_quizaccess_practice_install() {
    if (defined('PHPUNIT_UTIL') && PHPUNIT_UTIL) {
        // The site for unit tests runs the task at once and keeps the result. Tests of others that count questions would fail.
        return;
    }
    \core\task\manager::queue_adhoc_task(new \quizaccess_practice\task\prepare_samples());
}
