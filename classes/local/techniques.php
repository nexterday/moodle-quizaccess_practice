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
 * What can be practised.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use core_plugin_manager;

/**
 * The techniques of this plugin: ways to answer a question, and ways to find one's way through an attempt.
 *
 * A technique is not the same as a question type. A multiple choice question with one right answer and one with several feel
 * different to a student, while a matching question and a random matching question do not.
 */
final class techniques {
    /** @var string[] ways to answer, in the order of a practice run: easy ones first */
    public const ANSWERING = [
        'truefalse', 'chooseone', 'choosemany', 'shorttext', 'number', 'matching', 'gapselect', 'cloze', 'dragtext', 'dragimage',
        'dragmarker', 'ordering', 'essay', 'upload',
    ];

    /** @var string[] ways to handle an attempt */
    public const HANDLING = [
        'change', 'clear', 'flag', 'goback', 'onward', 'clock', 'keyboard', 'zoom', 'check', 'certainty', 'review', 'submit',
    ];

    /** @var string begins the name of a technique that stands for a question type we do not know */
    public const OTHER = 'type_';

    /** @var array question types of Moodle that always need the same technique */
    private const BY_TYPE = [
        'truefalse' => 'truefalse',
        'shortanswer' => 'shorttext',
        'numerical' => 'number',
        'calculated' => 'number',
        'calculatedsimple' => 'number',
        'match' => 'matching',
        'randomsamatch' => 'matching',
        'gapselect' => 'gapselect',
        'multianswer' => 'cloze',
        'ddwtos' => 'dragtext',
        'ddimageortext' => 'dragimage',
        'ddmarker' => 'dragmarker',
        'ordering' => 'ordering',
    ];

    /** @var string[] question types without anything to answer, or that are broken */
    private const NOTHING = ['description', 'missingtype', 'random'];

    /** @var array question types where the options decide: table and fields */
    private const BY_OPTIONS = [
        'multichoice' => ['qtype_multichoice_options', 'single, 0 AS attachments, 0 AS notext'],
        'calculatedmulti' => ['question_calculated_options', 'single, 0 AS attachments, 0 AS notext'],
        'essay' => [
            'qtype_essay_options',
            "0 AS single, CASE WHEN attachments <> 0 THEN 1 ELSE 0 END AS attachments,
             CASE WHEN responseformat = 'noinline' THEN 1 ELSE 0 END AS notext",
        ],
    ];

    /**
     * Techniques that are needed for some questions.
     *
     * @param array $types number of the question => question type
     * @return array number of the question => list of techniques
     */
    public static function of_questions(array $types): array {
        $result = [];
        $byoptions = [];
        foreach ($types as $id => $type) {
            if (isset(self::BY_OPTIONS[$type])) {
                $byoptions[$type][] = $id;
            } else if (in_array($type, self::NOTHING, true)) {
                $result[$id] = [];
            } else {
                $result[$id] = [self::BY_TYPE[$type] ?? self::OTHER . $type];
            }
        }
        foreach ($byoptions as $type => $ids) {
            $result += self::by_options($type, $ids);
        }
        return $result;
    }

    /**
     * Techniques of questions whose options decide.
     *
     * @param string $type question type
     * @param int[] $ids numbers of the questions
     * @return array number of the question => list of techniques
     */
    private static function by_options(string $type, array $ids): array {
        global $DB;
        [$table, $fields] = self::BY_OPTIONS[$type];
        $field = $type === 'calculatedmulti' ? 'question' : 'questionid';
        $result = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk);
            $rows = $DB->get_records_sql("SELECT $field AS questionid, $fields FROM {{$table}} WHERE $field $in", $params);
            foreach ($rows as $row) {
                $result[$row->questionid] = match (true) {
                    $type !== 'essay' => [$row->single ? 'chooseone' : 'choosemany'],
                    !$row->attachments => ['essay'],
                    (bool) $row->notext => ['upload'],
                    default => ['essay', 'upload'],
                };
            }
        }
        return $result;
    }

    /**
     * All ways to answer on this site, with one for each question type we do not know.
     *
     * @return string[]
     */
    public static function get_all(): array {
        $known = [...array_keys(self::BY_TYPE), ...array_keys(self::BY_OPTIONS), ...self::NOTHING];
        $others = array_diff(array_keys(\core_component::get_plugin_list('qtype')), $known);
        return self::sort([...self::ANSWERING, ...array_map(fn($type) => self::OTHER . $type, $others)]);
    }

    /**
     * Question types that may need a technique.
     *
     * @param string $skill name of the technique
     * @return string[]
     */
    public static function get_types(string $skill): array {
        return match (true) {
            str_starts_with($skill, self::OTHER) => [substr($skill, strlen(self::OTHER))],
            in_array($skill, ['chooseone', 'choosemany'], true) => ['multichoice', 'calculatedmulti'],
            in_array($skill, ['essay', 'upload'], true) => ['essay'],
            default => array_keys(self::BY_TYPE, $skill, true),
        };
    }

    /**
     * Name of a technique for people.
     *
     * @param string $skill name of the technique
     * @return string plain text
     */
    public static function get_label(string $skill): string {
        if (!str_starts_with($skill, self::OTHER)) {
            return get_string("skill_$skill", 'quizaccess_practice');
        }
        $plugin = core_plugin_manager::instance()->get_plugin_info('qtype_' . substr($skill, strlen(self::OTHER)));
        return $plugin ? $plugin->displayname : substr($skill, strlen(self::OTHER));
    }

    /**
     * Brings techniques into the order of a practice run. Those of other question types come last, by name.
     *
     * @param string[] $skills names of techniques
     * @return string[] each name once
     */
    public static function sort(array $skills): array {
        $order = array_flip([...self::ANSWERING, ...self::HANDLING]);
        $skills = array_values(array_unique($skills));
        usort($skills, fn($a, $b) => [$order[$a] ?? 99, $a] <=> [$order[$b] ?? 99, $b]);
        return $skills;
    }
}
