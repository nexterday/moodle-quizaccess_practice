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
 * Proof that a practice run leaves no trace in the quiz.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use context_module;
use context_system;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\sample_file;
use quizaccess_practice\local\sample_library;

/**
 * Question usages of this component, and their files.
 */
#[CoversClass(sample_file::class)]
final class own_usage_test extends \advanced_testcase {
    /** @var \stdClass the quiz */
    private \stdClass $quiz;

    /** @var \stdClass a student */
    private \stdClass $student;

    /**
     * A course with a quiz and a student.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id, 'grade' => 10]);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Starts a usage with one sample, and a run that belongs to the present person.
     *
     * @param string $skill technique
     * @return \question_usage_by_activity
     */
    private function start(string $skill): \question_usage_by_activity {
        global $DB, $USER;
        $context = context_module::instance($this->quiz->cmid);
        $usage = \question_engine::make_questions_usage_by_activity('quizaccess_practice', $context);
        $usage->set_preferred_behaviour('deferredfeedback');
        $usage->add_question(\question_bank::load_question(sample_library::get_question_id($skill)));
        $usage->start_all_questions();
        \question_engine::save_questions_usage_by_activity($usage);
        $DB->insert_record('quizaccess_practice_run', (object) [
            'userid' => $USER->id, 'contextid' => $context->id, 'courseid' => $this->quiz->course, 'quizid' => $this->quiz->id,
            'qubaid' => $usage->get_id(), 'state' => 'inprogress', 'plan' => '[]',
            'timestarted' => time(), 'timemodified' => time(),
        ]);
        return $usage;
    }

    /**
     * No attempt, no grade and no event of the quiz.
     */
    public function test_quiz_is_not_touched(): void {
        global $DB;
        $sink = $this->redirectEvents();
        $usage = $this->start('truefalse');
        $usage->process_action(1, ['answer' => 0]);
        $usage->finish_all_questions();
        \question_engine::save_questions_usage_by_activity($usage);
        $this->assertSame('gradedright', (string) $usage->get_question_state(1));
        foreach ($sink->get_events() as $event) {
            $this->assertNotSame('mod_quiz', $event->component);
            $this->assertNotSame('user_graded', $event->action . '_' . $event->target);
        }
        $this->assertSame(0, $DB->count_records('quiz_attempts'));
        $this->assertSame(0, $DB->count_records('quiz_grades'));
        $this->assertSame(0, $DB->count_records_select('grade_grades', 'rawgrade IS NOT NULL OR finalgrade IS NOT NULL'));
        $this->assertSame([], quiz_get_user_attempts($this->quiz->id, $this->student->id, 'all', true));
    }

    /**
     * The picture goes to the owner of the run only.
     */
    public function test_files_belong_to_the_owner_of_the_run(): void {
        $usage = $this->start('dragimage');
        $question = $usage->get_question(1);
        $find = fn(int $qubaid, int $slot, string $name) => sample_file::find(
            context_system::instance(),
            'qtype_ddimageortext',
            'bgimage',
            $qubaid,
            $slot,
            [$question->id, $name],
            false
        );
        $this->assertSame('circuit.png', $find($usage->get_id(), 1, 'circuit.png')->get_filename());
        $this->assertNull($find($usage->get_id(), 1, 'other.png'));
        $this->assertNull($find($usage->get_id(), 2, 'circuit.png'));
        $this->assertNull($find($usage->get_id() + 1000, 1, 'circuit.png'));
        $this->setUser($this->getDataGenerator()->create_and_enrol(get_course($this->quiz->course), 'student'));
        $this->assertNull($find($usage->get_id(), 1, 'circuit.png'));
        $this->setAdminUser();
        $this->assertNull($find($usage->get_id(), 1, 'circuit.png'));
    }
}
