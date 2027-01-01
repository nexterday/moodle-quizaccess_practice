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
 * Files of sample questions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use context;
use question_display_options;
use stored_file;

/**
 * Decides whether the present person may load a file of a sample question.
 */
final class sample_file {
    /**
     * Finds the file, or returns null when the person may not have it.
     *
     * @param context $context context the question belongs to
     * @param string $component component of the file
     * @param string $filearea file area
     * @param int $qubaid question usage of the run
     * @param int $slot question in the usage
     * @param array $args rest of the path
     * @param bool $forcedownload whether the browser has to save the file
     * @return stored_file|null
     */
    public static function find(
        context $context,
        string $component,
        string $filearea,
        int $qubaid,
        int $slot,
        array $args,
        bool $forcedownload
    ): ?stored_file {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/questionlib.php');
        // The number of a usage is easy to guess, so the run has to belong to the person who asks.
        if (!$DB->record_exists('quizaccess_practice_run', ['qubaid' => $qubaid, 'userid' => $USER->id])) {
            return null;
        }
        $usage = \question_engine::load_questions_usage_by_activity($qubaid);
        if (!in_array($slot, $usage->get_slots())) {
            return null;
        }
        $options = new question_display_options();
        $options->feedback = question_display_options::VISIBLE;
        $options->generalfeedback = question_display_options::VISIBLE;
        if (!$usage->check_file_access($slot, $options, $component, $filearea, $args, $forcedownload)) {
            return null;
        }
        $path = "/$context->id/$component/$filearea/" . implode('/', $args);
        $file = get_file_storage()->get_file_by_hash(sha1($path));
        return $file && !$file->is_directory() ? $file : null;
    }
}
