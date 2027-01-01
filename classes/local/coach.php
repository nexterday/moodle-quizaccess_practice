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
 * Words and rules of the coach line.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * Turns a task of the plan into a sentence, and tells the browser how to see that it is done.
 */
final class coach {
    /** @var array how many fields have to be filled before an answer counts; 1 for all others */
    private const FIELDS = ['choosemany' => 2, 'matching' => 3, 'dragtext' => 2, 'dragimage' => 3, 'dragmarker' => 2, 'cloze' => 2];

    /** @var array ways to answer that the browser recognises in another way than by filled fields */
    private const KINDS = ['ordering' => 'move', 'upload' => 'file'];

    /** @var string[] tasks that are done by going to another page or pressing a button that sends the page */
    private const ON_SERVER = ['goback', 'onward', 'review', 'check', 'submit'];

    /** @var string[] tasks the browser may miss, so the person can say that it is done */
    private const MANUAL = ['clock', 'keyboard', 'zoom'];

    /**
     * The task of a technique as a sentence.
     *
     * @param string $skill name of the technique
     * @param string $question technique of the question it belongs to
     * @return string plain text
     */
    public static function get_text(string $skill, string $question = ''): string {
        if (str_starts_with($skill, techniques::OTHER)) {
            $foreign = sample_source::get_foreign($skill, current_language());
            return $foreign && $foreign['task'] !== '' ? $foreign['task'] : get_string('task_other', 'quizaccess_practice');
        }
        if ($skill === 'keyboard') {
            $skill = match ($question) {
                'dragtext', 'dragimage', 'dragmarker', 'ordering' => 'keyboard_drag',
                'chooseone', 'truefalse', 'choosemany' => 'keyboard_choice',
                default => 'keyboard',
            };
        }
        // The words on the button come from where the button comes from, so they match in every language.
        $button = match ($skill) {
            'clear' => get_string('clearchoice', 'qtype_multichoice'),
            'check' => get_string('check', 'question'),
            'review' => get_string('endtest', 'quiz'),
            'submit' => get_string('submitallandfinish', 'quiz'),
            default => null,
        };
        return get_string("task_$skill", 'quizaccess_practice', $button);
    }

    /**
     * Tasks for the browser.
     *
     * @param plan $plan the plan
     * @param int|null $page number of the page, null for the overview at the end
     * @param callable $box gives the id of the element around a question, by its number
     * @return array list of tasks
     */
    public static function describe(plan $plan, ?int $page, callable $box): array {
        $tasks = [];
        foreach ($plan->get_open_tasks($page) as [$skill, $slot]) {
            $question = $plan->get('slots')[$slot] ?? '';
            $answer = $skill === $question;
            // Nobody knows how such a question keeps its answer. Any change counts, and the person can say it is done.
            $foreign = str_starts_with($skill, techniques::OTHER);
            $own = $answer && in_array($skill, $plan->get('own'), true);
            $tasks[] = [
                'skill' => $skill,
                'text' => $own ? get_string('task_other', 'quizaccess_practice') : self::get_text($skill, $question),
                'kind' => match (true) {
                    in_array($skill, self::ON_SERVER, true) => 'server',
                    $foreign => 'move',
                    $answer => self::KINDS[$skill] ?? 'fill',
                    default => $skill,
                },
                'need' => $answer && !$own ? self::FIELDS[$skill] ?? 1 : 1,
                'manual' => $foreign || in_array($skill, self::MANUAL, true),
                'box' => $slot ? $box($slot) : '',
            ];
        }
        return $tasks;
    }
}
