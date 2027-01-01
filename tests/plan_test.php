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
 * Tests of the plan of a practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_practice\local\coach;
use quizaccess_practice\local\plan;
use quizaccess_practice\local\quiz_profile;
use quizaccess_practice\local\settings;

/**
 * Plan, settings and words of the coach line.
 */
#[CoversClass(plan::class)]
#[CoversClass(settings::class)]
#[CoversClass(coach::class)]
final class plan_test extends \advanced_testcase {
    /**
     * Each task sits on a question it can be done with.
     *
     * @param string[] $answering techniques to answer with
     * @param string[] $handling techniques to handle the attempt with
     * @param array $expected tasks as "technique@question"
     * @param bool $paged whether each question has a page of its own
     */
    #[DataProvider('make_provider')]
    public function test_make(array $answering, array $handling, array $expected, bool $paged = true): void {
        $plan = plan::make($answering, $handling, new quiz_profile([], [], paged: $paged), true, 0);
        $slots = $plan->get('slots');
        $found = [];
        for ($page = 0; $page < $plan->count_pages(); $page++) {
            foreach ($plan->get_open_tasks($page) as [$skill, $slot]) {
                $found[] = "$skill@$slots[$slot]";
            }
        }
        foreach ($plan->get_open_tasks(null) as [$skill]) {
            $found[] = "$skill@end";
        }
        $this->assertSame($expected, $found);
    }

    /**
     * Techniques and the tasks they lead to.
     *
     * @return array
     */
    public static function make_provider(): array {
        return [
            'one question is enough' => [['number'], ['change', 'submit'], ['number@number', 'change@number', 'submit@end']],
            'going back needs a second page' => [
                ['number'], ['goback'], ['number@number', 'chooseone@chooseone', 'goback@chooseone'],
            ],
            'on one page there is no way back' => [['number'], ['goback'], ['number@number'], false],
            'only taking a choice back' => [[], ['clear'], ['chooseone@chooseone', 'clear@chooseone']],
            'taking a choice back beside another question' => [
                ['number'], ['clear'], ['number@number', 'chooseone@chooseone', 'clear@chooseone'],
            ],
            'only handing in' => [[], ['submit'], ['chooseone@chooseone', 'submit@end']],
        ];
    }

    /**
     * Questions that were only added to make a task possible are not part of the result.
     */
    public function test_added_questions_do_not_count(): void {
        $plan = plan::make([], ['clear'], new quiz_profile([], []), true, 0);
        $this->assertSame(['clear'], $plan->get_skills());
    }

    /**
     * The clock follows the time limit of the quiz and the extra time of the person.
     */
    public function test_clock(): void {
        $profile = new quiz_profile([], [], timelimit: 3600);
        $normal = plan::make(['number'], [], $profile, true, 1.0)->get('seconds');
        $this->assertGreaterThan(0, $normal);
        $this->assertSame((int) ($normal * 1.5), plan::make(['number'], [], $profile, true, 1.5)->get('seconds'));
        $this->assertSame(0, plan::make(['number'], [], $profile, true, 0)->get('seconds'));
        $this->assertSame(0, plan::make(['number'], [], new quiz_profile([], []), true, 1.0)->get('seconds'));
    }

    /**
     * Two windows do not undo what the other has noted.
     */
    public function test_merge_and_store(): void {
        $plan = plan::make(['number', 'essay'], ['flag'], new quiz_profile([], []), true, 0);
        $other = plan::from_json($plan->to_json());
        $this->assertTrue($plan->mark('number'));
        $this->assertFalse($plan->mark('number'), 'The second time is no news.');
        $this->assertFalse($plan->mark('upload'), 'Not part of this run.');
        $this->assertTrue($other->mark('flag', true));
        $other->visit(1);
        $other->stop_clock();
        $plan->merge(plan::from_json($other->to_json()));
        $this->assertTrue($plan->is_done('number'));
        $this->assertTrue($plan->is_trouble('flag'));
        $this->assertSame(1, $plan->get('furthest'));
        $this->assertTrue($plan->get('timeup'));
        $plan->mark('flag');
        $this->assertFalse($plan->is_trouble('flag'), 'It worked in the end.');
    }

    /**
     * Each technique has a sentence, a name and no open placeholder.
     */
    public function test_each_technique_has_words(): void {
        foreach ([...local\techniques::ANSWERING, ...local\techniques::HANDLING] as $skill) {
            $words = coach::get_text($skill) . local\techniques::get_label($skill);
            $this->assertDoesNotMatchRegularExpression('/\[\[|\{\$a/', $words);
        }
        $this->assertStringContainsString('arrow keys', coach::get_text('keyboard', 'ordering'));
        $this->assertSame('Answer this question.', coach::get_text('type_unknown'));
    }

    /**
     * Nobody knows how a question of another plugin keeps its answer. The person can always say that it is done.
     */
    public function test_unknown_type_can_be_ticked(): void {
        $profile = new quiz_profile(['type_unknown', 'number'], []);
        $plan = plan::make(['type_unknown', 'number'], [], $profile, true, 0.0);
        $tasks = [];
        foreach ([0, 1] as $page) {
            $tasks += array_column(coach::describe($plan, $page, fn($slot) => "q$slot"), null, 'skill');
        }
        $this->assertSame(['move', true], [$tasks['type_unknown']['kind'], $tasks['type_unknown']['manual']]);
        $this->assertSame(['fill', false], [$tasks['number']['kind'], $tasks['number']['manual']]);
    }

    /**
     * Wrong values in settings fall back to the defaults.
     */
    public function test_settings_are_checked(): void {
        $settings = settings::from_array('custom', ['clock' => 'x', 'days' => '3, 1,7', 'unknown' => 5, 'validity' => 'forever']);
        $this->assertSame(array_keys(settings::DEFAULTS), array_keys($settings->to_array()));
        $this->assertSame(settings::DEFAULTS['validity'], $settings->get('validity'));
        $this->assertSame(settings::CUSTOM, settings::from_array('nonsense', [])->preset);
    }
}
