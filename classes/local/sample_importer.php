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
 * Import of sample questions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use coding_exception;

/**
 * Turns one question in Moodle XML into a question of the question bank.
 *
 * The XML format of Moodle does the work, because it knows every question type and its files.
 */
final class sample_importer {
    /**
     * Imports one question.
     *
     * @param string $xml a quiz element with exactly one question
     * @param \stdClass $category row of question_categories
     * @return int number of the question
     */
    public static function import(string $xml, \stdClass $category): int {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $path = make_request_directory() . '/sample.xml';
        file_put_contents($path, $xml);
        $format = self::get_format($category);
        $format->setCourse(get_site());
        $format->setFilename($path);
        $format->setMatchgrades('error');
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        $format->set_display_progress(false);
        // Faults are printed instead of thrown. They must not end up in the middle of a page.
        ob_start();
        $fault = null;
        try {
            $done = $format->importpreprocess() && $format->importprocess();
        } catch (\TypeError $e) {
            // The format reads some damaged files without a check.
            $fault = $e;
        } finally {
            $output = trim(html_to_text(ob_get_clean(), 0, false));
        }
        if ($fault || !$done || count($format->questionids) !== 1) {
            throw new coding_exception('A sample question could not be imported.', $fault ? $fault->getMessage() : $output);
        }
        $id = (int) reset($format->questionids);
        // The person who happened to start the first run is not the author of a sample.
        $DB->execute("UPDATE {question} SET createdby = NULL, modifiedby = NULL WHERE id = ? OR parent = ?", [$id, $id]);
        $DB->execute(
            "UPDATE {question_bank_entries} SET ownerid = NULL
              WHERE id IN (SELECT v.questionbankentryid
                             FROM {question_versions} v
                             JOIN {question} q ON q.id = v.questionid
                            WHERE q.id = ? OR q.parent = ?)",
            [$id, $id]
        );
        \question_bank::notify_question_edited($id);
        return $id;
    }

    /**
     * The XML format, allowed to write into our category of the system context.
     *
     * Since Moodle 5.0 the format refuses every category outside of an activity, because people are to keep their questions
     * in question banks. Our samples are no question bank: nobody is to find, pick or change them. Only the check at the
     * entrance is in the way, all that follows works with any context.
     *
     * @param \stdClass $category row of question_categories
     * @return \qformat_xml
     */
    private static function get_format(\stdClass $category): \qformat_xml {
        $format = new \qformat_xml();
        // Not a class of our own: the format finds the import function of a question type through its class name.
        $open = function () use ($category) {
            $this->category = $category;
            $this->importcontext = \context::instance_by_id($category->contextid);
        };
        $open->call($format);
        return $format;
    }
}
