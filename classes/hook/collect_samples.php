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
 * Hook for question types that bring their own sample.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\hook;

/**
 * Asks other plugins for sample questions.
 *
 * A question type that is not part of Moodle can add one question in Moodle XML. It is then practised like all others.
 *
 * In db/hooks.php of the question type:
 *
 *     [
 *         'hook' => \quizaccess_practice\hook\collect_samples::class,
 *         'callback' => \qtype_example\hook_callbacks::class . '::add_sample',
 *     ]
 *
 * and in the callback:
 *
 *     $hook->add('example', file_get_contents(__DIR__ . '/../samples/practice.xml'), get_string('practicetask', 'qtype_example'));
 */
#[\core\attribute\label('Lets question types bring a sample question for the practice run before a quiz.')]
#[\core\attribute\tags('quiz', 'question')]
final class collect_samples {
    /** @var array question type => [xml, task] */
    private array $samples = [];

    /**
     * Creates the hook.
     *
     * @param string $lang language of the texts
     */
    public function __construct(
        /** @var string language the texts should be in */
        public readonly string $lang
    ) {
    }

    /**
     * Adds a sample.
     *
     * @param string $qtype question type without the prefix "qtype_"
     * @param string $xml a file in Moodle XML with exactly one question of this type
     * @param string $task what the person should do, one short sentence as plain text
     */
    public function add(string $qtype, string $xml, string $task = ''): void {
        if (\question_bank::qtype_exists($qtype)) {
            $this->samples[$qtype] = ['xml' => $xml, 'task' => $task];
        }
    }

    /**
     * The sample of a question type.
     *
     * @param string $qtype question type without the prefix "qtype_"
     * @return array|null with the keys xml and task
     */
    public function get(string $qtype): ?array {
        return $this->samples[$qtype] ?? null;
    }
}
