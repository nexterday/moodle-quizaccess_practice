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
 * Sample questions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use context_system;
use moodle_exception;

/**
 * Keeps one sample question per technique and language, and creates it when it is needed for the first time.
 *
 * The samples live in a question category of the system context. Since Moodle 5.0 question banks belong to activities, so
 * no page of the question bank ever offers this category, and nobody can pick, edit or delete a sample by accident. Two things
 * follow from that. question_get_top_category() refuses this context, so the category is written directly. And the task
 * that moves old categories into question banks may take ours along after an upgrade from Moodle 4.x; samples are therefore
 * always found by the number of the question, never through the category.
 */
final class sample_library {
    /** @var string marks our category. Unique within the context. */
    public const CATEGORY = 'quizaccess_practice_samples';

    /** @var string sample that comes with this plugin */
    public const ORIGIN_PACKAGE = 'package';

    /** @var int seconds to wait for somebody else who is writing samples */
    private const LOCK_WAIT = 20;

    /**
     * Whether a technique can be practised. Creates nothing.
     *
     * @param string $skill name of the technique
     * @param int $courseid number of the course, 0 for the site
     * @return bool
     */
    public static function has_sample(string $skill, int $courseid = 0): bool {
        return in_array($skill, sample_source::get_skills(), true)
            || sample_source::get_foreign($skill, current_language()) !== null
            || own_samples::get_question_id($skill, $courseid) !== null;
    }

    /**
     * The question to practise a technique with.
     *
     * @param string $skill name of the technique
     * @param string|null $lang language of the texts, the present one when left out
     * @return int|null number of the question, null when there is no sample
     */
    public static function get_question_id(string $skill, ?string $lang = null): ?int {
        $lang ??= current_language();
        $xml = sample_source::get_xml($skill, $lang);
        if ($xml === null) {
            return null;
        }
        $hash = sha1($xml);
        $row = self::find($skill, $lang);
        if ($row && $row->hash === $hash) {
            return (int) $row->questionid;
        }
        // A whole class may start at the same moment: one person writes the sample, the others wait for it.
        $lock = \core\lock\lock_config::get_lock_factory('quizaccess_practice')->get_lock('samples', self::LOCK_WAIT);
        if (!$lock) {
            throw new moodle_exception('error_busy', 'quizaccess_practice');
        }
        try {
            $row = self::find($skill, $lang);
            if (!$row || $row->hash !== $hash) {
                $row = self::replace($row, $skill, $lang, $xml, $hash);
            }
            return (int) $row->questionid;
        } finally {
            $lock->release();
        }
    }

    /**
     * Row of a sample whose question still exists.
     *
     * @param string $skill name of the technique
     * @param string $lang language
     * @return \stdClass|null
     */
    private static function find(string $skill, string $lang): ?\stdClass {
        global $DB;
        $sql = "SELECT s.*
                  FROM {quizaccess_practice_sample} s
                  JOIN {question} q ON q.id = s.questionid
                 WHERE s.courseid = 0 AND s.skill = :skill AND s.lang = :lang AND s.origin = :origin";
        $params = ['skill' => $skill, 'lang' => $lang, 'origin' => self::ORIGIN_PACKAGE];
        return $DB->get_record_sql($sql, $params) ?: null;
    }

    /**
     * Writes a new sample and lets go of the old one.
     *
     * @param \stdClass|null $old row of the sample so far
     * @param string $skill name of the technique
     * @param string $lang language
     * @param string $xml the question in Moodle XML
     * @param string $hash checksum of the XML
     * @return \stdClass the new row
     */
    private static function replace(?\stdClass $old, string $skill, string $lang, string $xml, string $hash): \stdClass {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $questionid = sample_importer::import($xml, self::get_category());
        $key = ['courseid' => 0, 'skill' => $skill, 'lang' => $lang, 'origin' => self::ORIGIN_PACKAGE];
        $DB->delete_records('quizaccess_practice_sample', $key);
        $row = (object) ($key + ['questionid' => $questionid, 'hash' => $hash, 'timecreated' => time()]);
        $row->id = $DB->insert_record('quizaccess_practice_sample', $row);
        if ($old) {
            // Somebody may be in the middle of a run with the old text. Moodle then hides the question instead of deleting it.
            question_delete_question((int) $old->questionid);
        }
        return $row;
    }

    /**
     * Our category, created when it is missing.
     *
     * @return \stdClass row of question_categories
     */
    public static function get_category(): \stdClass {
        global $DB;
        $contextid = context_system::instance()->id;
        $category = $DB->get_record('question_categories', ['contextid' => $contextid, 'idnumber' => self::CATEGORY]);
        if ($category) {
            return $category;
        }
        $top = $DB->get_field('question_categories', 'id', ['contextid' => $contextid, 'parent' => 0], IGNORE_MULTIPLE);
        $top = $top ?: self::add_category('top', null, 0);
        $id = self::add_category(get_string('pluginname', 'quizaccess_practice'), self::CATEGORY, (int) $top);
        return $DB->get_record('question_categories', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Writes a category into the system context.
     *
     * @param string $name its name
     * @param string|null $idnumber its mark
     * @param int $parent category above, 0 for none
     * @return int its number
     */
    private static function add_category(string $name, ?string $idnumber, int $parent): int {
        global $DB;
        return $DB->insert_record('question_categories', (object) [
            'name' => $name,
            'idnumber' => $idnumber,
            'info' => '',
            'infoformat' => FORMAT_HTML,
            'contextid' => context_system::instance()->id,
            'parent' => $parent,
            'sortorder' => $parent ? 999 : 0,
            'stamp' => make_unique_id_code(),
        ]);
    }

    /**
     * Writes all samples of one language.
     *
     * @param string $lang language
     */
    public static function prepare(string $lang): void {
        foreach (sample_source::get_skills() as $skill) {
            self::get_question_id($skill, $lang);
        }
    }

    /**
     * Removes all samples of the package, together with our category. Used when the plugin is uninstalled.
     */
    public static function delete_all(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        foreach ($DB->get_fieldset('quizaccess_practice_sample', 'questionid', ['origin' => self::ORIGIN_PACKAGE]) as $id) {
            question_delete_question((int) $id);
        }
        $DB->delete_records('quizaccess_practice_sample', ['origin' => self::ORIGIN_PACKAGE]);
        own_samples::delete_all(null);
        $contextid = context_system::instance()->id;
        $category = $DB->get_record('question_categories', ['contextid' => $contextid, 'idnumber' => self::CATEGORY]);
        if (!$category) {
            return;
        }
        // Older texts that were still in use when they were replaced.
        foreach (self::get_questions_in($category) as $id) {
            question_delete_question($id);
        }
        if (!$DB->record_exists('question_bank_entries', ['questioncategoryid' => $category->id])) {
            $DB->delete_records('question_categories', ['id' => $category->id]);
        }
    }

    /**
     * Questions in a category, without the parts of other questions.
     *
     * @param \stdClass $category row of question_categories
     * @return int[]
     */
    private static function get_questions_in(\stdClass $category): array {
        global $DB;
        $sql = "SELECT q.id
                  FROM {question} q
                  JOIN {question_versions} v ON v.questionid = q.id
                  JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
                 WHERE e.questioncategoryid = :category AND q.parent = 0";
        return array_map('intval', $DB->get_fieldset_sql($sql, ['category' => $category->id]));
    }
}
