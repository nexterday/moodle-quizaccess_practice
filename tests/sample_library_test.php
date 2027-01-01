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
 * Tests of the sample questions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use context_system;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\sample_importer;
use quizaccess_practice\local\sample_library;
use quizaccess_practice\local\sample_source;
use quizaccess_practice\local\techniques;

/**
 * Creating, finding, replacing and removing samples.
 */
#[CoversClass(sample_library::class)]
#[CoversClass(sample_importer::class)]
#[CoversClass(sample_source::class)]
final class sample_library_test extends \advanced_testcase {
    /**
     * Loads the question library, as every page of the plugin does.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Every sample of the package can be created, loaded and started in the system context.
     */
    public function test_all_samples_can_be_created(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertEqualsCanonicalizing(techniques::ANSWERING, sample_source::get_skills());
        foreach (sample_source::get_skills() as $skill) {
            $id = sample_library::get_question_id($skill);
            $question = \question_bank::load_question($id);
            $this->assertSame((int) context_system::instance()->id, (int) $question->contextid, $skill);
            $this->assertNull($DB->get_field('question', 'createdby', ['id' => $id]), $skill);
            $this->assertStringNotContainsString('[[sample', $question->questiontext, $skill);
            $this->assertStringNotContainsString('{{', $question->questiontext, $skill);
            // A student who does what the text says gets no surprise from a sample that is broken inside.
            $usage = \question_engine::make_questions_usage_by_activity('quizaccess_practice', context_system::instance());
            $usage->set_preferred_behaviour('deferredfeedback');
            $slot = $usage->add_question($question);
            $usage->start_all_questions();
            $right = $usage->get_correct_response($slot);
            if (!in_array($skill, ['essay', 'upload'])) {
                $usage->process_action($slot, $right);
                $usage->finish_all_questions();
                $this->assertSame('gradedright', (string) $usage->get_question_state($slot), $skill);
            }
            $this->assertStringContainsString('que ', $usage->render_question($slot, new \question_display_options()), $skill);
        }
        $this->assertDebuggingNotCalled();
    }

    /**
     * The second call finds the sample of the first one.
     */
    public function test_sample_is_created_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $first = sample_library::get_question_id('truefalse');
        $before = $DB->perf_get_writes();
        $this->assertSame($first, sample_library::get_question_id('truefalse'));
        $this->assertSame($before, $DB->perf_get_writes());
        $this->assertNull(sample_library::get_question_id('nosuchskill'));
        $this->assertNull(sample_library::get_question_id('../truefalse'));
    }

    /**
     * A changed text gives a new question, and a run that has begun keeps the old one.
     */
    public function test_changed_text_replaces_the_sample(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $old = sample_library::get_question_id('truefalse');
        $usage = \question_engine::make_questions_usage_by_activity('quizaccess_practice', context_system::instance());
        $usage->set_preferred_behaviour('deferredfeedback');
        $slot = $usage->add_question(\question_bank::load_question($old));
        $usage->start_all_questions();
        \question_engine::save_questions_usage_by_activity($usage);

        $DB->set_field('quizaccess_practice_sample', 'hash', 'outdated', ['questionid' => $old]);
        $new = sample_library::get_question_id('truefalse');
        $this->assertNotSame($old, $new);
        $again = \question_engine::load_questions_usage_by_activity($usage->get_id());
        $this->assertSame($old, (int) $again->get_question($slot)->id);

        // Without anybody using it, the outdated question disappears.
        $DB->set_field('quizaccess_practice_sample', 'hash', 'outdated', ['questionid' => $new]);
        sample_library::get_question_id('truefalse');
        $this->assertFalse($DB->record_exists('question', ['id' => $new]));
    }

    /**
     * No question bank offers the samples to teachers or managers.
     */
    public function test_samples_are_in_no_question_bank(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        sample_library::get_question_id('truefalse');
        $banks = \core_question\local\bank\question_bank_helper::get_activity_instances_with_shareable_questions(
            getcategories: true
        );
        $this->assertNotEmpty($banks);
        foreach ($banks as $bank) {
            foreach ($bank->questioncategories as $category) {
                $this->assertNotSame((int) context_system::instance()->id, (int) $category->contextid);
            }
        }
    }

    /**
     * After an upgrade from Moodle 4.x a task moves all categories of the system into a question bank.
     */
    public function test_samples_survive_the_move_of_old_categories(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = sample_library::get_question_id('dragimage');
        ob_start();
        (new \mod_qbank\task\transfer_question_categories())->execute();
        $this->runAdhocTasks();
        ob_end_clean();
        $this->resetDebugging();
        \question_bank::notify_question_edited($id);
        $question = \question_bank::load_question($id);
        $this->assertNotSame((int) context_system::instance()->id, (int) $question->contextid);
        $this->assertSame($id, sample_library::get_question_id('dragimage'));
        $files = get_file_storage()->get_area_files($question->contextid, 'qtype_ddimageortext', 'bgimage', $id, 'id', false);
        $this->assertCount(1, $files);
        // New samples get a new category.
        $this->assertNotNull(sample_library::get_question_id('truefalse'));
        $this->assertSame(1, $DB->count_records('question_categories', [
            'contextid' => context_system::instance()->id, 'idnumber' => sample_library::CATEGORY,
        ]));
    }

    /**
     * Uninstalling leaves no question and no category behind.
     */
    public function test_delete_all(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $questions = $DB->count_records('question');
        (new task\prepare_samples())->execute();
        $this->assertGreaterThan($questions, $DB->count_records('question'));
        sample_library::delete_all();
        $this->assertSame($questions, $DB->count_records('question'));
        $this->assertSame(0, $DB->count_records('quizaccess_practice_sample'));
        $this->assertFalse($DB->record_exists('question_categories', ['idnumber' => sample_library::CATEGORY]));
    }

    /**
     * A broken sample stops with an exception instead of printing into the page.
     */
    public function test_broken_sample(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->expectOutputString('');
        $this->expectException(\coding_exception::class);
        sample_importer::import('<quiz></quiz>', sample_library::get_category());
    }
}
