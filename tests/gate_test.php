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
 * Tests of the gate before the first attempt.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use context_module;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_practice\local\cleaner;
use quizaccess_practice\local\credit;
use quizaccess_practice\local\gate;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\settings_form;
use quizaccess_practice\local\skill_store;

/**
 * Who has to practise, who not, and what happens when something is broken.
 */
#[CoversClass(gate::class)]
#[CoversClass(credit::class)]
#[CoversClass(cleaner::class)]
#[CoversClass(settings_form::class)]
#[CoversClass(event\gate_failed::class)]
#[CoversClass(\quizaccess_practice::class)]
final class gate_test extends \advanced_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \stdClass a quiz that needs a practice run */
    private \stdClass $quiz;

    /** @var \stdClass a student */
    private \stdClass $student;

    /**
     * A quiz with a true/false question that needs a practice run, and a student.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->quiz = $this->create_quiz(['truefalse']);
        settings::from_preset('exam')->save($this->quiz->id);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Creates a quiz.
     *
     * @param string[] $types question types
     * @param \stdClass|null $course another course
     * @return \stdClass
     */
    private function create_quiz(array $types, ?\stdClass $course = null): \stdClass {
        $generator = $this->getDataGenerator();
        $course ??= $this->course;
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'grade' => 10, 'sumgrades' => count($types)]);
        $bank = $generator->create_module('qbank', ['course' => $course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => context_module::instance($bank->cmid)->id]);
        foreach ($types as $type) {
            quiz_add_quiz_question($questions->create_question($type, null, ['category' => $category->id])->id, $quiz);
        }
        return $quiz;
    }

    /**
     * Whether the student has to practise first.
     *
     * @param \stdClass|null $quiz another quiz
     * @return bool
     */
    private function is_closed(?\stdClass $quiz = null): bool {
        $quiz ??= $this->quiz;
        $settings = settings::of_quiz($quiz->id);
        return (new gate(quiz_settings::create($quiz->id, $this->student->id), $settings, $this->student->id))->is_closed();
    }

    /**
     * Notes techniques as tried.
     *
     * @param string[] $skills names of techniques
     * @param \stdClass|null $quiz another quiz
     * @param bool $trouble whether they did not work
     */
    private function tried(array $skills, ?\stdClass $quiz = null, bool $trouble = false): void {
        $quiz ??= $this->quiz;
        foreach ($skills as $skill) {
            skill_store::record($this->student->id, $quiz->course, $quiz->id, $skill, $trouble);
        }
    }

    /**
     * The gate opens with the last technique, and "does not work" counts.
     */
    public function test_opens_when_all_is_tried(): void {
        $this->assertTrue($this->is_closed());
        $this->tried(['truefalse'], trouble: true);
        $this->assertTrue($this->is_closed(), 'Not handed in yet.');
        $this->tried(['submit']);
        $this->assertFalse($this->is_closed());
    }

    /**
     * A new question type asks only for what is new.
     */
    public function test_quiz_changed_after_the_run(): void {
        $this->tried(['truefalse', 'submit']);
        $this->setAdminUser();
        $more = $this->create_quiz(['numerical']);
        $slot = quiz_settings::create($more->id)->get_structure()->get_slots();
        $question = reset($slot);
        quiz_add_quiz_question($question->questionid, $this->quiz);
        $this->setUser($this->student);
        $this->assertTrue($this->is_closed());
        $scope = scope::for_quiz($this->quiz->cmid);
        $open = credit::get_open($this->student->id, $scope);
        $this->assertContains('number', $open);
        $this->assertNotContains('truefalse', $open);
    }

    /**
     * A run counts where the settings say so.
     *
     * @param string $validity what a run counts for
     * @param bool $same whether it counts for another quiz of the course
     * @param bool $other whether it counts for another course
     */
    #[DataProvider('validity_provider')]
    public function test_validity(string $validity, bool $same, bool $other): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $near = $this->create_quiz(['truefalse']);
        $far = $this->create_quiz(['truefalse'], $course);
        foreach ([$this->quiz, $near, $far] as $quiz) {
            settings::from_array('custom', ['duty' => 1, 'validity' => $validity])->save($quiz->id);
        }
        $this->setUser($this->student);
        $this->tried(['truefalse', 'submit']);
        $this->assertFalse($this->is_closed());
        $this->assertSame(!$same, $this->is_closed($near));
        $this->assertSame(!$other, $this->is_closed($far));
    }

    /**
     * What a run counts for.
     *
     * @return array
     */
    public static function validity_provider(): array {
        return ['quiz' => ['quiz', false, false], 'course' => ['course', true, false], 'year' => ['year', true, true]];
    }

    /**
     * After a year a run is forgotten, if it was to count for a year.
     */
    public function test_a_year_later(): void {
        settings::from_array('custom', ['duty' => 1, 'validity' => 'year'])->save($this->quiz->id);
        $clock = $this->mock_clock_with_frozen();
        $this->tried(['truefalse', 'submit']);
        $clock->bump(364 * DAYSECS);
        $this->assertFalse($this->is_closed());
        $clock->bump(2 * DAYSECS);
        $this->assertTrue($this->is_closed());
    }

    /**
     * Who gets in without a practice run.
     */
    public function test_ways_in(): void {
        global $DB;
        // Alone.
        $row = ['quizid' => $this->quiz->id, 'userid' => $this->student->id, 'reason' => 'Help desk', 'timecreated' => 1];
        $id = $DB->insert_record('quizaccess_practice_exempt', (object) $row);
        $this->assertFalse($this->is_closed());
        $DB->delete_records('quizaccess_practice_exempt', ['id' => $id]);
        $this->assertTrue($this->is_closed());
        // With a group, but not with another one.
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $row = ['userid' => 0, 'groupid' => $group->id] + $row;
        $DB->insert_record('quizaccess_practice_exempt', (object) $row);
        $this->assertTrue($this->is_closed());
        groups_add_member($group, $this->student);
        $this->assertFalse($this->is_closed());
        groups_remove_member($group, $this->student);
        // Without duty.
        settings::from_preset('offer')->save($this->quiz->id);
        $this->assertFalse($this->is_closed());
        // Staff.
        settings::from_preset('exam')->save($this->quiz->id);
        $this->setAdminUser();
        $this->assertFalse($this->is_closed());
    }

    /**
     * Somebody who has begun is never stopped, somebody with a prepared attempt is.
     */
    public function test_attempts(): void {
        $quizobj = quiz_settings::create($this->quiz->id, $this->student->id);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, false);
        $this->assertFalse($this->is_closed());
        global $DB;
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::NOT_STARTED, ['id' => $attempt->id]);
        $this->assertTrue($this->is_closed());
        $manager = quiz_settings::create($this->quiz->id, $this->student->id)->get_access_manager(time());
        $this->assertTrue($manager->is_preflight_check_required($attempt->id));
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::IN_PROGRESS, ['id' => $attempt->id]);
        $manager = quiz_settings::create($this->quiz->id, $this->student->id)->get_access_manager(time());
        $this->assertFalse($manager->is_preflight_check_required($attempt->id));
        $this->assertEmpty($manager->prevent_new_attempt(1, $attempt));
    }

    /**
     * The web service refuses the start with a readable text, and lets in afterwards.
     */
    public function test_web_service(): void {
        global $DB;
        $quizobj = quiz_settings::create($this->quiz->id, $this->student->id);
        $manager = $quizobj->get_access_manager(time());
        $this->assertStringContainsString('practice run', implode(' ', $manager->prevent_new_attempt(0, false)));
        $result = \mod_quiz_external::start_attempt($this->quiz->id);
        $this->assertStringContainsString('practice run', $result['warnings'][0]['message']);
        $this->assertSame(0, $DB->count_records('quiz_attempts'));
        $this->tried(['truefalse', 'submit']);
        $this->assertSame([], \mod_quiz_external::start_attempt($this->quiz->id)['warnings']);
        $this->assertSame(1, $DB->count_records('quiz_attempts'));
    }

    /**
     * A fault lets people in and is noted for staff.
     */
    public function test_fault(): void {
        $quizobj = $this->getMockBuilder(quiz_settings::class)->disableOriginalConstructor()->getMock();
        $quizobj->method('is_preview_user')->willReturn(false);
        $quizobj->method('get_quizid')->willReturn((int) $this->quiz->id);
        $quizobj->method('get_context')->willReturn(context_module::instance($this->quiz->cmid));
        $quizobj->method('get_cm')->willThrowException(new \coding_exception('broken'));
        $sink = $this->redirectEvents();
        $gate = new gate($quizobj, settings::from_preset('exam'), $this->student->id);
        $this->assertFalse($gate->is_closed());
        $this->assertDebuggingCalled();
        $this->assertInstanceOf(event\gate_failed::class, $sink->get_events()[0]);
        $this->assertStringContainsString('coding_exception', $sink->get_events()[0]->get_description());
    }

    /**
     * The form saves only for those who may.
     */
    public function test_form(): void {
        $quiz = (object) ['id' => $this->quiz->id, 'coursemodule' => $this->quiz->cmid, 'instance' => $this->quiz->id];
        $quiz->practice_preset = 'off';
        settings_form::save($quiz);
        $this->assertNotNull(settings::of_quiz($quiz->id), 'A student cannot change it.');
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $quiz->practice_preset = 'custom';
        $quiz->practice_reminders = '3, 10';
        $quiz->practice_techniques = ['number', 'nonsense'];
        settings_form::save($quiz);
        $settings = settings::of_quiz($quiz->id);
        $this->assertSame([10, 3], $settings->get_days());
        $this->assertSame(['number'], $settings->get('techniques'));
        $errors = settings_form::validate([], ['practice_preset' => 'custom', 'practice_reminders' => '7 days']);
        $this->assertArrayHasKey('practice_reminders', $errors);
        set_config('lockpreset', 1, 'quizaccess_practice');
        $quiz->practice_preset = 'off';
        settings_form::save($quiz);
        $this->assertNotNull(settings::of_quiz($quiz->id), 'The site has locked it.');
        set_config('lockpreset', 0, 'quizaccess_practice');
        settings_form::save($quiz);
        $this->assertNull(settings::of_quiz($quiz->id));
    }

    /**
     * A new quiz gets what the site wants.
     */
    public function test_default_of_the_site(): void {
        $this->setAdminUser();
        $this->assertNull(settings::of_quiz($this->create_quiz([])->id));
        set_config('defaultpreset', 'offer', 'quizaccess_practice');
        $this->assertSame('offer', settings::of_quiz($this->create_quiz([])->id)->preset);
        $this->assertSame('exam', settings::of_quiz($this->quiz->id)->preset);
    }

    /**
     * Nothing stays behind when a quiz is deleted, and nothing else goes with it.
     */
    public function test_quiz_deleted(): void {
        global $DB;
        set_config('coursepage', 1, 'quizaccess_practice');
        $scopes = [scope::for_quiz($this->quiz->cmid), scope::for_course($this->course->id)];
        [$usage, $other] = array_map(fn($scope) => run::start($scope)->get_row()->qubaid, $scopes);
        $this->tried(['truefalse']);
        $this->setAdminUser();
        $actions = \core_courseformat\formatactions::cm($this->course->id);
        if (method_exists($actions, 'delete')) {
            $actions->delete($this->quiz->cmid);
        } else {
            // Before Moodle 5.2.
            course_delete_module($this->quiz->cmid);
        }
        $this->assertFalse($DB->record_exists('question_usages', ['id' => $usage]));
        $this->assertTrue($DB->record_exists('question_usages', ['id' => $other]));
        foreach (['', '_run', '_skill'] as $table) {
            $this->assertFalse($DB->record_exists("quizaccess_practice$table", ['quizid' => $this->quiz->id]), $table);
        }
    }

    /**
     * The page of the quiz says what fits the person.
     */
    public function test_card(): void {
        $describe = fn() => implode(' ', quiz_settings::create($this->quiz->id, $this->student->id)
            ->get_access_manager(time())->describe_rules());
        $this->assertStringContainsString('Before your first attempt', $describe());
        $this->tried(['truefalse', 'submit']);
        $this->assertStringContainsString('Practice run done', $describe());
        settings::switch_off($this->quiz->id);
        $this->assertStringNotContainsString('ractice run', $describe());
    }
}
