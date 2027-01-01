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
 * Tests of what people get and delete.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\exemptions;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\skill_store;

/**
 * A person gets all of their data and nothing of others.
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \stdClass a quiz */
    private \stdClass $quiz;

    /** @var \stdClass[] anna and ben */
    private array $students;

    /** @var \stdClass a teacher */
    private \stdClass $teacher;

    /** @var \context[] the quiz, the course and the site */
    private array $contexts;

    /**
     * Two students with data in a quiz, a course and the site.
     */
    protected function setUp(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->quiz = $generator->create_module('quiz', ['course' => $this->course->id]);
        settings::from_preset('exam')->save($this->quiz->id);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->contexts = [
            \context_module::instance($this->quiz->cmid), \context_course::instance($this->course->id), \context_system::instance(),
        ];
        foreach (['anna', 'ben'] as $name) {
            $user = $generator->create_and_enrol($this->course, 'student', ['firstname' => $name]);
            $this->students[$name] = $user;
            foreach ([[$this->course->id, $this->quiz->id], [$this->course->id, 0], [0, 0]] as [$courseid, $quizid]) {
                skill_store::record((int) $user->id, (int) $courseid, (int) $quizid, 'truefalse', $name === 'ben');
            }
            $DB->insert_record('quizaccess_practice_sent', (object) [
                'quizid' => $this->quiz->id, 'userid' => $user->id, 'daysbefore' => 2, 'timesent' => time(),
            ]);
            $this->setUser($this->teacher);
            exemptions::add(get_fast_modinfo($this->course->id)->get_cm($this->quiz->cmid), (int) $user->id, 0, "Reason $name");
        }
        // Names have started the theme, and a login in a test would do it again.
        $PAGE = new \moodle_page();
    }

    /**
     * The list of a person for a request.
     *
     * @param \stdClass $user the person
     * @return approved_contextlist
     */
    private function approve(\stdClass $user): approved_contextlist {
        return new approved_contextlist($user, 'quizaccess_practice', array_column($this->contexts, 'id'));
    }

    /**
     * Every table and field has its text.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('quizaccess_practice'))->get_collection();
        $this->assertCount(8, $items);
        foreach ($items as $item) {
            foreach ([$item->get_summary(), ...array_values($item->get_privacy_fields() ?? [])] as $key) {
                $this->assertTrue(get_string_manager()->string_exists($key, 'quizaccess_practice'), $key);
            }
        }
    }

    /**
     * All three places are found, also for the teacher who let people through.
     */
    public function test_places(): void {
        $ids = provider::get_contexts_for_userid((int) $this->students['anna']->id)->get_contextids();
        $this->assertEqualsCanonicalizing(array_column($this->contexts, 'id'), $ids);
        $ids = provider::get_contexts_for_userid((int) $this->teacher->id)->get_contextids();
        $this->assertEquals([$this->contexts[0]->id], $ids);
        $students = array_column($this->students, 'id');
        foreach ([[...$students, $this->teacher->id], $students, $students] as $i => $expected) {
            $list = new userlist($this->contexts[$i], 'quizaccess_practice');
            provider::get_users_in_context($list);
            $this->assertEqualsCanonicalizing($expected, $list->get_userids());
        }
        $list = new userlist(\context_user::instance($this->teacher->id), 'quizaccess_practice');
        provider::get_users_in_context($list);
        $this->assertCount(0, $list);
    }

    /**
     * The export holds the own data and nothing of others, with the answers of a run that is still open.
     */
    public function test_export(): void {
        $this->setUser($this->students['anna']);
        run::start(scope::for_quiz($this->quiz->cmid));
        provider::export_user_data($this->approve($this->students['anna']));
        $path = [get_string('pluginname', 'quizaccess_practice')];
        foreach ($this->contexts as $context) {
            $data = json_encode(writer::with_context($context)->get_data($path));
            $this->assertStringContainsString('True or false', $data);
            $this->assertStringNotContainsString('ben', $data);
        }
        $data = writer::with_context($this->contexts[0])->get_data($path);
        $this->assertSame('Reason anna', $data->exempt[0]->reason);
        $this->assertSame('inprogress', $data->run[0]->state);
        $this->assertCount(1, $data->sent);
        $this->assertObjectNotHasProperty('given', $data);
        $run = get_string('privacy:run', 'quizaccess_practice', $this->get_run_id());
        $questions = [...$path, $run, get_string('questions', 'core_question'), 1];
        $this->assertNotEmpty(writer::with_context($this->contexts[0])->get_data($questions));

        writer::reset();
        $this->setUser($this->teacher);
        provider::export_user_data($this->approve($this->teacher));
        $data = writer::with_context($this->contexts[0])->get_data($path);
        $this->assertSame(['Reason anna', 'Reason ben'], array_column($data->given, 'reason'));
    }

    /**
     * Number of the only run.
     *
     * @return int
     */
    private function get_run_id(): int {
        global $DB;
        return (int) $DB->get_field('quizaccess_practice_run', 'id', []);
    }

    /**
     * Deleting one person leaves the other alone. A teacher only disappears as the author.
     */
    public function test_delete_person(): void {
        global $DB;
        $this->setUser($this->students['anna']);
        $usage = run::start(scope::for_quiz($this->quiz->cmid))->get_row()->qubaid;
        provider::delete_data_for_user($this->approve($this->students['anna']));
        $this->assertFalse($DB->record_exists('question_usages', ['id' => $usage]));
        foreach (['run' => 0, 'skill' => 3, 'exempt' => 1, 'sent' => 1] as $table => $left) {
            $this->assertSame($left, $DB->count_records("quizaccess_practice_$table"), $table);
            $this->assertFalse($DB->record_exists("quizaccess_practice_$table", ['userid' => $this->students['anna']->id]));
        }
        provider::delete_data_for_user($this->approve($this->teacher));
        $this->assertEquals(0, $DB->get_field('quizaccess_practice_exempt', 'usermodified', []));
    }

    /**
     * Deleting several people, and then everybody, in one place only.
     */
    public function test_delete_in_place(): void {
        global $DB;
        $ids = [$this->students['ben']->id];
        provider::delete_data_for_users(new approved_userlist($this->contexts[0], 'quizaccess_practice', $ids));
        $this->assertSame(1, $DB->count_records('quizaccess_practice_skill', ['quizid' => $this->quiz->id]));
        $this->assertSame(5, $DB->count_records('quizaccess_practice_skill'));
        provider::delete_data_for_all_users_in_context($this->contexts[0]);
        $this->assertSame(0, $DB->count_records('quizaccess_practice_exempt'));
        $this->assertSame(4, $DB->count_records('quizaccess_practice_skill'));
        provider::delete_data_for_all_users_in_context($this->contexts[2]);
        $this->assertSame(2, $DB->count_records('quizaccess_practice_skill'));
        provider::delete_data_for_all_users_in_context(\context_user::instance($this->teacher->id));
        $this->assertSame(2, $DB->count_records('quizaccess_practice_skill'));
    }
}
