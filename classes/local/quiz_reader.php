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
 * Reads what a quiz asks of a student.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use context_module;
use core_question\local\bank\question_version_status;
use core_question\local\bank\random_question_loader;
use mod_quiz\question\bank\qbank_helper;
use stdClass;

/**
 * Finds the techniques of a quiz from the types and options of its questions.
 *
 * For a question drawn at random, every question that could be drawn counts. The result is kept for some minutes, because a
 * full lecture hall opens the page of the quiz at the same moment and a pool can hold thousands of questions.
 */
final class quiz_reader {
    /** @var int seconds after which the questions are read again. Changes inside of a question bank send no signal to a quiz */
    private const MAX_AGE = 600;

    /**
     * Reads a quiz.
     *
     * @param stdClass $quiz row of the quiz
     * @param context_module $context its context
     * @return quiz_profile
     */
    public static function read(stdClass $quiz, context_module $context): quiz_profile {
        $cache = \cache::make('quizaccess_practice', 'profiles');
        $found = $cache->get($quiz->id);
        $now = \core\di::get(\core\clock::class)->time();
        if (!is_array($found) || $found['time'] < $now - self::MAX_AGE) {
            $found = ['time' => $now] + self::read_questions((int) $quiz->id, $context);
            $cache->set($quiz->id, $found);
        }
        return new quiz_profile(
            $found['certain'],
            $found['possible'],
            $quiz->preferredbehaviour,
            $quiz->navmethod !== QUIZ_NAVMETHOD_SEQ,
            $found['pages'] > 1,
            (int) $quiz->timelimit,
        );
    }

    /**
     * Forgets what is known about a quiz.
     *
     * @param int $quizid number of the quiz
     */
    public static function forget(int $quizid): void {
        \cache::make('quizaccess_practice', 'profiles')->delete($quizid);
    }

    /**
     * Techniques and pages of the questions.
     *
     * @param int $quizid number of the quiz
     * @param context_module $context its context
     * @return array with the keys certain, possible and pages
     */
    private static function read_questions(int $quizid, context_module $context): array {
        $fixed = [];
        $pools = [];
        $pages = [];
        foreach (qbank_helper::get_question_structure($quizid, $context) as $slot) {
            $pages[$slot->page] = true;
            if (!empty($slot->filtercondition)) {
                $pools[json_encode($slot->filtercondition)] = $slot->filtercondition;
            } else if (is_numeric($slot->questionid) && $slot->status !== question_version_status::QUESTION_STATUS_DRAFT) {
                $fixed[$slot->questionid] = $slot->qtype;
            }
        }
        $certain = array_merge([], ...array_values(techniques::of_questions($fixed)));
        $possible = [];
        foreach ($pools as $condition) {
            $sets = techniques::of_questions(self::read_pool($condition));
            if (!$sets) {
                continue;
            }
            $possible = array_merge($possible, ...array_values($sets));
            // What each question of the pool needs is needed in every attempt.
            $certain = array_merge($certain, array_intersect(...array_values($sets)));
        }
        return [
            'certain' => techniques::sort($certain),
            'possible' => techniques::sort(array_diff($possible, $certain)),
            'pages' => count($pages),
        ];
    }

    /**
     * Questions that could be drawn at random.
     *
     * @param array $condition filter of the slot
     * @return array number of the question => question type
     */
    private static function read_pool(array $condition): array {
        // Without a list of usages the loader does not count who has seen which question before.
        $loader = new random_question_loader(new \qubaid_list([]));
        $questions = $loader->get_filtered_questions($condition['filter'] ?? [], 0, 0, ['q.id', 'q.qtype']);
        return array_map(fn($question) => $question->qtype, $questions);
    }
}
