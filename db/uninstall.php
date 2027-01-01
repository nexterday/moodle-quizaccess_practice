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
 * Runs before the tables are removed.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Removes the sample questions and everything people have answered in practice runs.
 *
 * @return bool
 */
function xmldb_quizaccess_practice_uninstall() {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    question_engine::delete_questions_usage_by_activities(new qubaid_join(
        '{question_usages} practiceusage',
        'practiceusage.id',
        'practiceusage.component = :practicecomponent',
        ['practicecomponent' => 'quizaccess_practice']
    ));
    \quizaccess_practice\local\sample_library::delete_all();
    return true;
}
