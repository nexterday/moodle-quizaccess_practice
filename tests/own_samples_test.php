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
 * Tests of the sample questions that staff choose.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\own_samples;
use quizaccess_practice\local\run;
use quizaccess_practice\local\sample_library;
use quizaccess_practice\local\scope;

/**
 * Own samples never show a question that a quiz may use.
 */
#[CoversClass(own_samples::class)]
#[CoversClass(\quizaccess_practice\event\sample_event::class)]
#[CoversClass(\quizaccess_practice\event\sample_chosen::class)]
#[CoversClass(\quizaccess_practice\event\sample_removed::class)]
final class own_samples_test extends \advanced_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \context_course its context */
    private \context_course $context;

    /** @var \stdClass category in a question bank of the course */
    private \stdClass $category;

    /** @var \stdClass a question */
    private \stdClass $question;

    /**
     * A course with a question bank that holds one question.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($this->course->id);
        $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $this->course->id, 'name' => 'Circuits & co']);
        $this->category = $this->get_questions()->create_question_category([
            'contextid' => \context_module::instance($bank->cmid)->id,
        ]);
        $this->question = $this->create_question('shortanswer', 'Unit of <b>resistance</b>');
    }

    /**
     * Generator of questions.
     *
     * @return \core_question_generator
     */
    private function get_questions(): \core_question_generator {
        return $this->getDataGenerator()->get_plugin_generator('core_question');
    }

    /**
     * Creates a question in the bank.
     *
     * @param string $type question type
     * @param string $name its name
     * @param string|null $which variant of the example question
     * @return \stdClass
     */
    private function create_question(string $type, string $name, ?string $which = null): \stdClass {
        return $this->get_questions()->create_question($type, $which, ['category' => $this->category->id, 'name' => $name]);
    }

    /**
     * Chooses a question for the course.
     *
     * @param string $skill name of the technique
     */
    private function choose(string $skill = 'shorttext'): void {
        own_samples::choose($skill, $this->context, $this->course->id, (int) $this->question->id);
    }

    /**
     * Only questions that fit are offered.
     */
    public function test_offered(): void {
        $one = $this->create_question('multichoice', 'One', 'one_of_four');
        $two = $this->create_question('multichoice', 'Two', 'two_of_four');
        $this->assertSame(
            [(int) $this->question->id => 'Circuits &amp; co: Unit of resistance'],
            own_samples::get_offered('shorttext', $this->course->id)
        );
        $this->assertSame([(int) $one->id], array_keys(own_samples::get_offered('chooseone', $this->course->id)));
        $this->assertSame([(int) $two->id], array_keys(own_samples::get_offered('choosemany', $this->course->id)));
        $this->assertSame([], own_samples::get_offered('type_nosuchtype', $this->course->id));
        $this->assertSame([], own_samples::get_offered('shorttext', $this->getDataGenerator()->create_course()->id));
        $this->assertSame([], own_samples::get_offered('shorttext', 0));
        // Students have no right to any question bank.
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->assertSame([], own_samples::get_offered('shorttext', $this->course->id));
    }

    /**
     * The course comes before the site, and both before this plugin.
     */
    public function test_order(): void {
        $sink = $this->redirectEvents();
        $this->assertNull(own_samples::get_question_id('shorttext', $this->course->id));
        $this->choose();
        $this->choose();
        $this->assertSame((int) $this->question->id, own_samples::get_question_id('shorttext', $this->course->id));
        $this->assertNull(own_samples::get_question_id('shorttext', 0));
        $this->assertNull(own_samples::get_question_id('number', $this->course->id));
        own_samples::remove('shorttext', $this->context, $this->course->id);
        own_samples::remove('shorttext', $this->context, $this->course->id);
        $this->assertNull(own_samples::get_question_id('shorttext', $this->course->id));
        $events = array_values(array_filter($sink->get_events(), fn($event) => $event instanceof event\sample_event));
        $this->assertSame(
            [event\sample_chosen::class, event\sample_chosen::class, event\sample_removed::class],
            array_map('get_class', $events)
        );
        $this->assertStringContainsString('shorttext', $events[0]->get_description() . $events[2]->get_description());
        $this->assertNotSame($events[0]->get_name(), $events[2]->get_name());
        $this->assertStringContainsString("courseid={$this->course->id}", $events[0]->get_url()->out(false));
    }

    /**
     * A question that gets into a quiz later is no sample any more.
     */
    public function test_used_in_quiz(): void {
        $this->choose();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        quiz_add_quiz_question($this->question->id, $quiz);
        $this->assertNull(own_samples::get_question_id('shorttext', $this->course->id));
        $this->assertFalse(own_samples::get_row('shorttext', $this->course->id)->usable);
        $this->assertSame([], own_samples::get_offered('shorttext', $this->course->id));
        $this->expectExceptionMessage(get_string('error_question', 'quizaccess_practice'));
        $this->choose();
    }

    /**
     * The same when it may be drawn at random, also from a category above.
     */
    public function test_random(): void {
        $this->choose();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        $structure = \mod_quiz\quiz_settings::create($quiz->id)->get_structure();
        $filter = fn(int $category, bool $deep) => ['filter' => ['category' => [
            'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT,
            'values' => [$category],
            'filteroptions' => ['includesubcategories' => $deep],
        ]]];
        $structure->add_random_questions(1, 1, $filter((int) $this->category->parent, false));
        $this->assertNotNull(own_samples::get_question_id('shorttext', $this->course->id));
        $structure->add_random_questions(1, 1, $filter((int) $this->category->parent, true));
        $this->assertNull(own_samples::get_question_id('shorttext', $this->course->id));
        $this->assertSame([], own_samples::get_offered('shorttext', $this->course->id));
    }

    /**
     * Deleting the question in its bank only hides it, and the sample of this plugin is back.
     */
    public function test_question_deleted(): void {
        global $DB;
        $this->choose();
        question_delete_question($this->question->id);
        $this->assertTrue($DB->record_exists('question', ['id' => $this->question->id]));
        $this->assertNull(own_samples::get_question_id('shorttext', $this->course->id));
        $this->assertTrue(sample_library::has_sample('shorttext', $this->course->id));
    }

    /**
     * A run shows the chosen question with a general task, and keeps it when staff choose another one.
     */
    public function test_run(): void {
        set_config('coursepage', 1, 'quizaccess_practice');
        $this->choose();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $run = run::start(scope::for_course($this->course->id));
        $slots = $run->plan->get('slots');
        $slot = array_search('shorttext', $slots, true);
        $this->assertEquals($this->question->id, $run->get_usage()->get_question($slot)->id);
        $this->assertSame(['shorttext'], $run->plan->get('own'));
        $this->assertSame(['shorttext'], local\plan::from_json($run->get_row()->plan)->get('own'));
        $page = array_search($slot, array_keys($slots), true);
        $tasks = local\coach::describe($run->plan, $run->plan->get('paged') ? $page : 0, fn($slot) => "q$slot");
        $texts = array_column($tasks, 'text', 'skill');
        $this->assertSame('Answer this question.', $texts['shorttext']);
        own_samples::delete_all($this->course->id);
        $this->assertEquals($this->question->id, $run->get_usage()->get_question($slot)->id);
    }

    /**
     * Uninstalling leaves nothing behind in the tables of Moodle.
     */
    public function test_delete_all(): void {
        global $DB;
        $this->choose();
        own_samples::choose('shorttext', \context_system::instance(), $this->course->id, (int) $this->question->id);
        sample_library::delete_all();
        $this->assertFalse($DB->record_exists('question_references', ['component' => 'quizaccess_practice']));
        $this->assertFalse($DB->record_exists('quizaccess_practice_sample', []));
    }
}
