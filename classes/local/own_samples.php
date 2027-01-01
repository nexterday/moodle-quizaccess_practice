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
 * Sample questions that staff choose themselves.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use context;
use core_question\local\bank\question_version_status;
use moodle_exception;
use stdClass;

/**
 * Keeps which question of a question bank a course or the site uses as its sample.
 *
 * The question stays in its bank and can be edited there. A reference keeps Moodle from deleting it. Since everybody may see
 * a sample as often as they like, a question that a quiz uses is never one: this is asked when it is chosen, and again
 * each time it is about to be shown, because somebody may add it to a quiz later.
 */
final class own_samples {
    /** @var string origin of these rows in the table of samples */
    public const ORIGIN = 'own';

    /** @var string area of the references */
    private const AREA = 'sample';

    /** @var int most questions offered at once */
    public const MAX_OFFERED = 300;

    /**
     * The question to use, from the course or else from the site.
     *
     * @param string $skill name of the technique
     * @param int $courseid number of the course, 0 for the site
     * @return int|null number of the question, null without a usable one
     */
    public static function get_question_id(string $skill, int $courseid): ?int {
        foreach (array_unique([$courseid, 0]) as $place) {
            $row = self::get_row($skill, $place);
            if ($row && $row->usable) {
                return (int) $row->questionid;
            }
        }
        return null;
    }

    /**
     * What was chosen for a technique in one place.
     *
     * @param string $skill name of the technique
     * @param int $courseid number of the course, 0 for the site
     * @return stdClass|null with the fields id, questionid, name and usable
     */
    public static function get_row(string $skill, int $courseid): ?stdClass {
        global $DB;
        $sql = "SELECT s.id, q.id AS questionid, q.name, q.qtype, e.id AS entryid, c.id AS categoryid, c.contextid
                  FROM {quizaccess_practice_sample} s
                  JOIN {question_references} r ON r.itemid = s.id AND r.component = :component AND r.questionarea = :area
                  JOIN {question_bank_entries} e ON e.id = r.questionbankentryid
                  JOIN {question_categories} c ON c.id = e.questioncategoryid
                  JOIN {question_versions} v ON v.questionbankentryid = e.id AND v.status = :ready
                  JOIN {question} q ON q.id = v.questionid
                 WHERE s.courseid = :courseid AND s.skill = :skill AND s.origin = :origin
              ORDER BY v.version DESC";
        $params = self::get_reference() + [
            'ready' => question_version_status::QUESTION_STATUS_READY,
            'courseid' => $courseid,
            'skill' => $skill,
            'origin' => self::ORIGIN,
        ];
        $row = $DB->get_records_sql($sql, $params, 0, 1);
        if (!$row) {
            return null;
        }
        $row = reset($row);
        $row->usable = self::fits($row, $skill) && !self::is_in_use($row);
        return $row;
    }

    /**
     * Whether a question needs exactly one technique.
     *
     * @param stdClass $question with the fields questionid and qtype
     * @param string $skill name of the technique
     * @return bool
     */
    private static function fits(stdClass $question, string $skill): bool {
        return (techniques::of_questions([$question->questionid => $question->qtype])[$question->questionid] ?? []) === [$skill];
    }

    /**
     * Whether something else uses a question, or may draw it at random.
     *
     * @param stdClass $question with the fields entryid, categoryid and contextid
     * @return bool
     */
    private static function is_in_use(stdClass $question): bool {
        global $DB;
        $elsewhere = 'questionbankentryid = :entryid AND component <> :component';
        $params = ['entryid' => $question->entryid, 'component' => 'quizaccess_practice'];
        return $DB->record_exists_select('question_references', $elsewhere, $params)
            || self::is_drawn((int) $question->categoryid, (int) $question->contextid);
    }

    /**
     * Whether random questions may come from a category. Tags and other filters are not looked at, so this rather says yes.
     *
     * @param int $categoryid number of the category
     * @param int $contextid context of its question bank
     * @return bool
     */
    private static function is_drawn(int $categoryid, int $contextid): bool {
        global $DB;
        $above = [];
        for ($id = $categoryid; $id && !isset($above[$id]);) {
            $above[$id] = true;
            $id = (int) $DB->get_field('question_categories', 'parent', ['id' => $id]);
        }
        $where = ['questionscontextid' => $contextid];
        $filters = $DB->get_records_menu('question_set_references', $where, '', 'id, filtercondition');
        foreach ($filters as $json) {
            $filter = json_decode((string) $json, true);
            $category = $filter['filter']['category'] ?? null;
            $from = $category['values'] ?? (array) ($filter['questioncategoryid'] ?? []);
            $deep = $category['filteroptions']['includesubcategories'] ?? $filter['includingsubcategories'] ?? false;
            // A filter without a category may bring anything from this bank.
            if (!$from || in_array($categoryid, $from) || ($deep && array_intersect(array_keys($above), $from))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Questions the present person may choose for a technique.
     *
     * @param string $skill name of the technique
     * @param int $courseid number of the course, 0 for the site
     * @return string[] number of the question => name of the bank and of the question, as HTML
     */
    public static function get_offered(string $skill, int $courseid): array {
        global $DB, $USER;
        $types = techniques::get_types($skill);
        $banks = self::get_banks($courseid);
        if (!$types || !$banks) {
            return [];
        }
        [$intypes, $params] = $DB->get_in_or_equal($types, SQL_PARAMS_NAMED, 'type');
        [$inbanks, $more] = $DB->get_in_or_equal(array_keys($banks), SQL_PARAMS_NAMED, 'bank');
        $rows = $DB->get_recordset_sql(
            "SELECT q.id AS questionid, q.name, q.qtype, q.createdby, e.id AS entryid, c.id AS categoryid, c.contextid
               FROM {question} q
               JOIN {question_versions} v ON v.questionid = q.id AND v.status = :ready
               JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
               JOIN {question_categories} c ON c.id = e.questioncategoryid
              WHERE q.parent = 0 AND q.qtype $intypes AND c.contextid $inbanks
                AND NOT EXISTS (SELECT 1 FROM {question_versions} v2 WHERE v2.questionbankentryid = e.id
                                   AND v2.version > v.version AND v2.status = :ready2)
                AND NOT EXISTS (SELECT 1 FROM {question_references} r WHERE r.questionbankentryid = e.id
                                   AND r.component <> :component)
           ORDER BY q.name, q.id",
            $params + $more + [
                'ready' => question_version_status::QUESTION_STATUS_READY,
                'ready2' => question_version_status::QUESTION_STATUS_READY,
                'component' => 'quizaccess_practice',
            ]
        );
        $result = [];
        $drawn = [];
        foreach ($rows as $row) {
            $drawn[$row->categoryid] ??= self::is_drawn((int) $row->categoryid, (int) $row->contextid);
            $bank = $banks[$row->contextid];
            if (!$drawn[$row->categoryid] && ($bank->all || $row->createdby == $USER->id) && self::fits($row, $skill)) {
                $name = format_string($row->name, true, ['context' => $row->contextid]);
                $result[(int) $row->questionid] = "$bank->name: $name";
            }
            if (count($result) >= self::MAX_OFFERED) {
                break;
            }
        }
        $rows->close();
        \core_collator::asort($result, \core_collator::SORT_NATURAL);
        return $result;
    }

    /**
     * Question banks of a course that the present person may use.
     *
     * @param int $courseid number of the course, 0 for the site
     * @return stdClass[] number of the context => name as HTML, and whether questions of others may be used too
     */
    private static function get_banks(int $courseid): array {
        $result = [];
        foreach (get_fast_modinfo($courseid ?: SITEID)->get_cms() as $cm) {
            if (!$cm->uservisible || !plugin_supports('mod', $cm->modname, FEATURE_USES_QUESTIONS)) {
                continue;
            }
            $all = has_capability('moodle/question:useall', $cm->context);
            if ($all || has_capability('moodle/question:usemine', $cm->context)) {
                $result[$cm->context->id] = (object) ['name' => $cm->get_formatted_name(), 'all' => $all];
            }
        }
        return $result;
    }

    /**
     * Chooses a question.
     *
     * @param string $skill name of the technique
     * @param context $context context of the course or the site
     * @param int $courseid number of the course, 0 for the site
     * @param int $questionid one of get_offered()
     */
    public static function choose(string $skill, context $context, int $courseid, int $questionid): void {
        global $DB, $USER;
        if (!isset(self::get_offered($skill, $courseid)[$questionid])) {
            throw new moodle_exception('error_question', 'quizaccess_practice');
        }
        $transaction = $DB->start_delegated_transaction();
        self::delete_row($skill, $courseid);
        $row = (object) [
            'courseid' => $courseid,
            'skill' => $skill,
            'lang' => '*',
            'origin' => self::ORIGIN,
            'usermodified' => $USER->id,
            'timecreated' => \core\di::get(\core\clock::class)->time(),
        ];
        $row->id = $DB->insert_record('quizaccess_practice_sample', $row);
        $DB->insert_record('question_references', (object) ([
            'usingcontextid' => $context->id,
            'itemid' => $row->id,
            'questionbankentryid' => $DB->get_field('question_versions', 'questionbankentryid', ['questionid' => $questionid]),
        ] + self::get_reference(true)));
        $transaction->allow_commit();
        \quizaccess_practice\event\sample_chosen::create_from_row($row, $context)->trigger();
    }

    /**
     * Goes back to the sample of this plugin, if there is one.
     *
     * @param string $skill name of the technique
     * @param context $context context of the course or the site
     * @param int $courseid number of the course, 0 for the site
     */
    public static function remove(string $skill, context $context, int $courseid): void {
        $row = self::delete_row($skill, $courseid);
        if ($row) {
            \quizaccess_practice\event\sample_removed::create_from_row($row, $context)->trigger();
        }
    }

    /**
     * Removes all of a course.
     *
     * @param int|null $courseid number of the course, 0 for the site, null for everything
     */
    public static function delete_all(?int $courseid): void {
        global $DB;
        $where = ['origin' => self::ORIGIN] + ($courseid === null ? [] : ['courseid' => $courseid]);
        foreach ($DB->get_records('quizaccess_practice_sample', $where) as $row) {
            self::delete_row($row->skill, (int) $row->courseid);
        }
    }

    /**
     * Deletes a row and its reference.
     *
     * @param string $skill name of the technique
     * @param int $courseid number of the course, 0 for the site
     * @return stdClass|null the row that was deleted
     */
    private static function delete_row(string $skill, int $courseid): ?stdClass {
        global $DB;
        $key = ['courseid' => $courseid, 'skill' => $skill, 'lang' => '*', 'origin' => self::ORIGIN];
        $row = $DB->get_record('quizaccess_practice_sample', $key);
        if (!$row) {
            return null;
        }
        $DB->delete_records('question_references', self::get_reference(true) + ['itemid' => $row->id]);
        $DB->delete_records('quizaccess_practice_sample', ['id' => $row->id]);
        return $row;
    }

    /**
     * What marks our references.
     *
     * @param bool $fields whether the names of the fields are wanted instead of those of the values in the query
     * @return array
     */
    private static function get_reference(bool $fields = false): array {
        return ['component' => 'quizaccess_practice', $fields ? 'questionarea' : 'area' => self::AREA];
    }
}
