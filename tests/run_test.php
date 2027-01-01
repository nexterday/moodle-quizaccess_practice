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
 * Tests of a practice run from start to end.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use context_module;
use moodle_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\skill_store;

/**
 * Starting, answering, finishing, rights and what is kept.
 */
#[CoversClass(run::class)]
#[CoversClass(scope::class)]
#[CoversClass(skill_store::class)]
#[CoversClass(event\run_event::class)]
#[CoversClass(event\run_started::class)]
#[CoversClass(event\run_finished::class)]
final class run_test extends \advanced_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \stdClass a quiz with a number and a true/false question */
    private \stdClass $quiz;

    /** @var \stdClass a student */
    private \stdClass $student;

    /**
     * A quiz with two questions, and a student.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->quiz = $this->create_quiz();
        $this->student = $generator->create_and_enrol($this->course, 'student');
    }

    /**
     * Removes what a page would have received.
     */
    protected function tearDown(): void {
        $_POST = [];
        parent::tearDown();
    }

    /**
     * Creates a quiz with a practice run.
     *
     * @param array $settings settings of the quiz
     * @return \stdClass
     */
    private function create_quiz(array $settings = []): \stdClass {
        $generator = $this->getDataGenerator();
        $settings += ['course' => $this->course->id, 'questionsperpage' => 1, 'preferredbehaviour' => 'deferredfeedback'];
        $quiz = $generator->create_module('quiz', $settings);
        $bank = $generator->create_module('qbank', ['course' => $this->course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => context_module::instance($bank->cmid)->id]);
        foreach (['numerical', 'truefalse'] as $page => $type) {
            $question = $questions->create_question($type, null, ['category' => $category->id]);
            quiz_add_quiz_question($question->id, $quiz, $page + 1);
        }
        settings::from_preset('exam')->save($quiz->id);
        return $quiz;
    }

    /**
     * Sends a page like a browser does.
     *
     * @param run $run the run
     * @param int $page number of the page
     * @param array $answers values by name of the field
     * @param string[] $done tasks the browser has seen
     * @param string[] $trouble tasks that did not work
     */
    private function send(run $run, int $page, array $answers, array $done = [], array $trouble = []): void {
        $slots = $run->plan->get_slots_on($page);
        $_POST = ['slots' => implode(',', $slots)];
        // The page shows what the run held when it was opened.
        foreach ($slots as $slot) {
            $attempt = $run->get_usage()->get_question_attempt($slot);
            $_POST[$attempt->get_control_field_name('sequencecheck')] = $attempt->get_sequence_check_count();
            foreach ($answers as $name => $value) {
                $_POST[$attempt->get_field_prefix() . $name] = $value;
            }
        }
        $run->process($page, $done, $trouble, false);
    }

    /**
     * From the start to the result: the answers are gone, the names of the techniques stay.
     */
    public function test_whole_run(): void {
        global $DB;
        $this->setUser($this->student);
        $sink = $this->redirectEvents();
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $this->assertSame(['truefalse', 'number'], array_values($run->plan->get('slots')));
        $this->assertSame($run->get_id(), run::start(scope::for_quiz($this->quiz->cmid))->get_id(), 'A second click goes on.');
        $usage = $run->get_row()->qubaid;
        $run->visit(0);
        $this->send($run, 0, ['answer' => 1, ':flagged' => 1]);
        $run->visit(1);
        $run->visit(0);
        $this->send($run, 1, [], ['number', 'clear', 'upload', 'submit'], ['keyboard']);
        $run->visit(2);
        $run = run::load($run->get_id());
        foreach (['truefalse', 'flag', 'goback', 'review', 'number'] as $skill) {
            $this->assertTrue($run->plan->is_done($skill), $skill);
        }
        $this->assertFalse($run->plan->is_done('submit'), 'Only the server knows that.');
        $run->finish();
        $run->finish();
        $this->assertFalse($DB->record_exists('question_usages', ['id' => $usage]));
        $this->assertFalse($DB->record_exists('question_attempts', ['questionusageid' => $usage]));
        $rows = $DB->get_records_menu('quizaccess_practice_skill', ['userid' => $this->student->id], '', 'skill, timefirst');
        $this->assertArrayHasKey('submit', $rows);
        $this->assertArrayNotHasKey('upload', $rows);
        $names = array_map(fn($event) => $event::class, $sink->get_events());
        $this->assertSame(1, array_count_values($names)[event\run_started::class]);
        $this->assertSame(1, array_count_values($names)[event\run_finished::class]);
        $this->assertSame(0, $DB->count_records('quiz_attempts'), 'A practice run is no attempt.');
    }

    /**
     * An old page of another window is refused, and nothing stays open in the database.
     */
    public function test_second_window(): void {
        global $DB;
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $other = run::load($run->get_id());
        $other->get_usage();
        $this->send($run, 0, ['answer' => 1]);
        try {
            $this->send($other, 0, ['answer' => 0]);
            $this->fail('The old page was taken.');
        } catch (\question_out_of_sequence_exception) {
            $this->assertSame('1', run::load($run->get_id())->get_usage()->get_question_attempt(1)->get_last_qt_var('answer'));
        }
        $this->assertSame(1, $DB->count_records('quizaccess_practice_run'));
    }

    /**
     * Questions of another page cannot be sent.
     */
    public function test_questions_of_another_page(): void {
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $_POST = ['slots' => '2'];
        $this->expectException(\invalid_parameter_exception::class);
        $run->process(0, [], [], false);
    }

    /**
     * Without a way back in the quiz, there is none here.
     */
    public function test_one_way(): void {
        $quiz = $this->create_quiz(['navmethod' => 'sequential']);
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($quiz->cmid));
        $this->assertNotContains('goback', $run->plan->get_skills());
        $this->assertSame(1, $run->get_allowed_page(5));
        $run->visit(1);
        $this->assertTrue($run->plan->is_done('onward'));
        $this->assertSame(1, $run->get_allowed_page(0));
        $run->visit(2);
        $this->assertSame(1, $run->get_allowed_page(0), 'From the overview to the last page, as in the quiz.');
    }

    /**
     * A try by staff leaves no trace in the figures.
     */
    public function test_staff(): void {
        global $DB;
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $this->send($run, 0, ['answer' => 1]);
        $run->finish();
        $this->assertTrue($run->plan->is_done('truefalse'));
        $this->assertSame(0, $DB->count_records('quizaccess_practice_skill'));
    }

    /**
     * A run belongs to one person.
     */
    public function test_run_of_somebody_else(): void {
        $this->setUser($this->student);
        $id = run::start(scope::for_quiz($this->quiz->cmid))->get_id();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->expectExceptionMessage(get_string('error_norun', 'quizaccess_practice'));
        run::load($id);
    }

    /**
     * Who may not practise, and why.
     *
     * @param string $case what is wrong
     */
    #[DataProvider('refused_provider')]
    public function test_refused(string $case): void {
        global $DB;
        switch ($case) {
            case 'no practice in this quiz':
                $DB->delete_records('quizaccess_practice', ['quizid' => $this->quiz->id]);
                break;
            case 'not in the course':
                $this->student = $this->getDataGenerator()->create_user();
                break;
            case 'hidden quiz':
                set_coursemodule_visible($this->quiz->cmid, 0);
                \course_modinfo::purge_course_cache($this->course->id);
                break;
            case 'guest':
                $this->student = guest_user();
                break;
        }
        $this->setUser($this->student);
        $this->expectException(moodle_exception::class);
        @scope::for_quiz($this->quiz->cmid);
    }

    /**
     * Cases of refused access.
     *
     * @return array
     */
    public static function refused_provider(): array {
        return array_map(fn($case) => [$case], ['no practice in this quiz', 'not in the course', 'hidden quiz', 'guest']);
    }

    /**
     * The pages of a course and of the site practise everything, because no quiz says what is needed.
     */
    public function test_course_and_site(): void {
        set_config('coursepage', 1, 'quizaccess_practice');
        set_config('sitepage', 1, 'quizaccess_practice');
        $this->setUser($this->student);
        $scope = scope::for_course($this->course->id);
        $course = run::start($scope);
        $this->assertSame(local\techniques::ANSWERING, array_values($course->plan->get('slots')));
        $site = run::start(scope::for_site());
        $this->assertSame(local\techniques::ANSWERING, array_values($site->plan->get('slots')));
        $this->assertSame('0', (string) $site->get_row()->quizid);
        $this->assertSame($course->get_id(), run::find($scope, run::IN_PROGRESS)->get_id());
        set_config('sitepage', 0, 'quizaccess_practice');
        $this->expectException(moodle_exception::class);
        scope::for_site();
    }

    /**
     * Only the missing techniques, in a new run.
     */
    public function test_missing_ones(): void {
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($this->quiz->cmid), ['number']);
        $this->assertSame(['number'], $run->plan->get_skills());
        $run->finish();
        $run = run::start(scope::for_quiz($this->quiz->cmid), ['nonsense']);
        $this->assertContains('truefalse', $run->plan->get_skills(), 'Nothing known means everything.');
    }

    /**
     * New settings count from the next run on. Only "off" ends a run.
     */
    public function test_settings_changed_in_the_middle(): void {
        global $DB;
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $run->visit(0);
        $values = ['coach' => 0, 'clock' => 0, 'techniques' => ['number'], 'length' => 'all'];
        settings::from_array(settings::CUSTOM, $values)->save($this->quiz->id);
        $run = run::load($run->get_id());
        $this->assertSame(['truefalse', 'number'], array_values($run->plan->get('slots')));
        $this->send($run, 0, ['answer' => 1]);
        $run->finish();
        $this->assertTrue(run::load($run->get_id())->is_finished());

        $next = run::start(scope::for_quiz($this->quiz->cmid));
        $this->assertContains('number', $next->plan->get('slots'));
        $this->assertNotContains('truefalse', $next->plan->get('slots'));
        $this->assertFalse($next->plan->get('coach'));
        settings::switch_off($this->quiz->id);
        $this->expectExceptionMessage(get_string('error_off', 'quizaccess_practice'));
        scope::for_run($next->get_row());
    }

    /**
     * Each part can be switched off alone, and the run still goes from start to end.
     *
     * @param array $values settings
     * @param string[] $expected kinds of questions
     * @dataProvider parts_provider
     */
    #[DataProvider('parts_provider')]
    public function test_each_part_alone(array $values, array $expected): void {
        settings::from_array(settings::CUSTOM, $values)->save($this->quiz->id);
        $this->setUser($this->student);
        $run = run::start(scope::for_quiz($this->quiz->cmid));
        $slots = array_values($run->plan->get('slots'));
        $this->assertSame([], array_diff($expected, $slots));
        // A question can be added to practise how to change an answer.
        $this->assertSame(isset($values['showtypes']), count($slots) > 3);
        $this->assertSame((bool) ($values['coach'] ?? 1), (bool) $run->plan->get('coach'));
        $run->visit(0);
        $this->send($run, 0, []);
        $run->finish();
        $this->assertTrue($run->is_finished());
    }

    /**
     * Settings with one part switched off.
     *
     * @return array
     */
    public static function parts_provider(): array {
        return [
            'nothing switched off' => [[], ['truefalse', 'number']],
            'no coach line' => [['coach' => 0], ['truefalse', 'number']],
            'no clock' => [['clock' => 0], ['truefalse', 'number']],
            'no list of kinds' => [['showtypes' => 0], ['truefalse', 'number', 'dragtext', 'essay']],
            'one kind only' => [['techniques' => ['number']], ['number']],
            'for this quiz only' => [['validity' => 'quiz'], ['truefalse', 'number']],
        ];
    }
}
