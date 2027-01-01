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
 * Tests of the staff page and of letting people through.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use core_reportbuilder\system_report_factory;
use core_reportbuilder\table\system_report_table;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\access;
use quizaccess_practice\local\exemptions;
use quizaccess_practice\local\figures;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\skill_store;
use quizaccess_practice\reportbuilder\local\systemreports\people;

/**
 * Who sees whom, what is counted, and who is let through.
 */
#[CoversClass(access::class)]
#[CoversClass(exemptions::class)]
#[CoversClass(figures::class)]
#[CoversClass(people::class)]
#[CoversClass(\quizaccess_practice\reportbuilder\datasource\practice::class)]
#[CoversClass(\quizaccess_practice\reportbuilder\local\entities\practice::class)]
#[CoversClass(\quizaccess_practice\event\exemption_event::class)]
#[CoversClass(\quizaccess_practice\event\exemption_created::class)]
#[CoversClass(\quizaccess_practice\event\exemption_deleted::class)]
final class staff_test extends \advanced_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \stdClass a quiz with a true/false and a short answer question */
    private \stdClass $quiz;

    /** @var \stdClass[] two groups */
    private array $groups;

    /** @var \stdClass[] anna and ben in the first group, carl in the second, dora in none */
    private array $students;

    /** @var \stdClass non-editing teacher in the first group */
    private \stdClass $teacher;

    /**
     * A quiz with separate groups, four students and a teacher.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->quiz = $generator->create_module('quiz', ['course' => $this->course->id, 'groupmode' => SEPARATEGROUPS]);
        $bank = $generator->create_module('qbank', ['course' => $this->course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($bank->cmid)->id]);
        foreach (['truefalse', 'shortanswer'] as $type) {
            quiz_add_quiz_question($questions->create_question($type, null, ['category' => $category->id])->id, $this->quiz);
        }
        settings::from_preset('exam')->save($this->quiz->id);
        foreach ([0, 1] as $i) {
            $this->groups[$i] = $generator->create_group(['courseid' => $this->course->id, 'name' => "Lab & <b>$i</b>"]);
        }
        foreach (['anna' => 0, 'ben' => 0, 'carl' => 1, 'dora' => null] as $name => $group) {
            $user = $generator->create_and_enrol($this->course, 'student', ['firstname' => $name, 'lastname' => 'Keller']);
            $this->students[$name] = $user;
            if ($group !== null) {
                $generator->create_group_member(['groupid' => $this->groups[$group]->id, 'userid' => $user->id]);
            }
        }
        $this->teacher = $generator->create_and_enrol($this->course, 'teacher');
        $generator->create_group_member(['groupid' => $this->groups[0]->id, 'userid' => $this->teacher->id]);
    }

    /**
     * The quiz as the present person sees it.
     *
     * @return \cm_info
     */
    private function get_cm(): \cm_info {
        return get_fast_modinfo($this->course->id)->get_cm($this->quiz->cmid);
    }

    /**
     * Notes techniques as tried.
     *
     * @param string $name first name of the student
     * @param string[] $skills names of techniques
     * @param bool $trouble whether they did not work
     */
    private function tried(string $name, array $skills, bool $trouble = false): void {
        foreach ($skills as $skill) {
            skill_store::record((int) $this->students[$name]->id, $this->course->id, $this->quiz->id, $skill, $trouble);
        }
    }

    /**
     * Rows of the table, as the present person gets them.
     *
     * @param int $groupid only this group
     * @return string[] first name => the other cells as plain text
     */
    private function get_table(int $groupid = 0): array {
        global $PAGE;
        $PAGE->set_url('/');
        // Reports are kept for the rest of a request, whatever their parameters.
        \core_reportbuilder\manager::reset_caches();
        $report = system_report_factory::create(people::class, $this->get_cm()->context, parameters: ['groupid' => $groupid]);
        $table = system_report_table::create($report->get_report_persistent()->get('id'), $report->get_parameters());
        $table->define_baseurl(new \moodle_url('/'));
        $table->setup();
        $table->query_db(0, false);
        $rows = [];
        foreach ($table->rawdata as $row) {
            $cells = array_map(fn($cell) => trim(strip_tags((string) $cell)), $table->format_row($row));
            $name = strtok(current(array_filter($cells, fn($cell) => str_contains($cell, 'Keller'))), ' ');
            $rows[$name] = implode('|', array_filter($cells));
        }
        $table->close_recordset();
        ksort($rows);
        return $rows;
    }

    /**
     * Each state has its own word, and a technique that failed is named.
     */
    public function test_table(): void {
        $this->tried('anna', ['truefalse', 'shorttext', 'submit']);
        $this->tried('ben', ['truefalse']);
        $this->tried('ben', ['shorttext'], true);
        exemptions::add($this->get_cm(), (int) $this->students['carl']->id, 0, 'Practised at the help desk');
        $rows = $this->get_table();
        $this->assertSame(['anna', 'ben', 'carl', 'dora'], array_keys($rows));
        $this->assertStringContainsString('Ready', $rows['anna']);
        $this->assertStringContainsString('2 of 3 tried', $rows['ben']);
        $this->assertStringContainsString('Type a word', $rows['ben']);
        $this->assertStringContainsString('Let through', $rows['carl']);
        $this->assertStringContainsString('Not practised', $rows['dora']);

        $figures = new figures($this->get_cm(), settings::of_quiz($this->quiz->id), 0);
        $this->assertSame(['all' => 4, 'ready' => 1], $figures->count());
        $this->assertSame(['shorttext' => 1], $figures->get_trouble());
        // Once it works, nobody needs to help any more.
        $this->waitForSecond();
        $this->tried('ben', ['shorttext']);
        $this->assertSame([], $figures->get_trouble());
    }

    /**
     * With separate groups, staff see their own group only: in the table, the figures and the exemptions.
     */
    public function test_separate_groups(): void {
        exemptions::add($this->get_cm(), (int) $this->students['carl']->id, 0, 'Secret');
        exemptions::add($this->get_cm(), 0, (int) $this->groups[1]->id, 'Secret');
        exemptions::add($this->get_cm(), 0, (int) $this->groups[0]->id, 'Own');
        $this->assertCount(3, exemptions::get_all($this->get_cm()));
        $this->setUser($this->teacher);
        $this->assertSame(['anna', 'ben'], array_keys($this->get_table()));
        // A changed number in the request brings nobody from another group.
        $this->assertSame([], $this->get_table((int) $this->groups[1]->id));
        $settings = settings::of_quiz($this->quiz->id);
        $this->assertSame(2, (new figures($this->get_cm(), $settings, 0))->count()['all']);
        $this->assertSame(['Own'], array_column(exemptions::get_all($this->get_cm()), 'reason'));
        $this->assertSame('Lab & 0', exemptions::get_all($this->get_cm())[0]->name);
    }

    /**
     * Somebody without a group sees nobody.
     */
    public function test_no_group(): void {
        groups_remove_member($this->groups[0], $this->teacher);
        $this->setUser($this->teacher);
        $this->assertSame([], access::get_groups($this->get_cm()));
        $this->assertSame([], $this->get_table());
    }

    /**
     * Nobody lets through a person of another group, a teacher or somebody from elsewhere.
     */
    public function test_target(): void {
        $this->setUser($this->teacher);
        $cm = $this->get_cm();
        $stranger = $this->getDataGenerator()->create_user();
        $foreign = $this->getDataGenerator()->create_group(['courseid' => $this->getDataGenerator()->create_course()->id]);
        $tries = [
            [$this->students['carl']->id, 0], [$stranger->id, 0], [$this->teacher->id, 0], [0, $this->groups[1]->id],
            [0, $foreign->id], [0, 0],
        ];
        foreach ($tries as [$userid, $groupid]) {
            try {
                exemptions::add($cm, (int) $userid, (int) $groupid, 'x');
                $this->fail("$userid, $groupid");
            } catch (\moodle_exception $e) {
                $this->assertSame('error_target', $e->errorcode);
            }
        }
        $this->setAdminUser();
        $this->expectExceptionMessage(get_string('error_target', 'quizaccess_practice'));
        exemptions::add($this->get_cm(), 0, (int) $foreign->id, 'x');
    }

    /**
     * Letting through and taking back leave a trace, without the reason.
     */
    public function test_events(): void {
        global $DB;
        $this->setUser($this->teacher);
        $sink = $this->redirectEvents();
        $cm = $this->get_cm();
        exemptions::add($cm, (int) $this->students['anna']->id, 0, str_repeat('ä', 600));
        exemptions::add($cm, (int) $this->students['anna']->id, 0, 'Pressed twice');
        $row = $DB->get_record('quizaccess_practice_exempt', []);
        $this->assertSame(500, \core_text::strlen($row->reason));
        exemptions::delete($cm, (int) $row->id);
        $this->assertSame(0, $DB->count_records('quizaccess_practice_exempt'));
        $events = $sink->get_events();
        $this->assertSame(
            [event\exemption_created::class, event\exemption_deleted::class],
            array_map('get_class', $events)
        );
        foreach ($events as $event) {
            $this->assertEquals($this->students['anna']->id, $event->relateduserid);
            $this->assertStringNotContainsString('ää', json_encode($event->get_data(), JSON_UNESCAPED_UNICODE));
            $this->assertStringContainsString($this->students['anna']->id, $event->get_description());
            $this->assertNotEmpty($event->get_name());
            $this->assertStringContainsString('report.php', $event->get_url()->out());
        }
    }

    /**
     * The list gives plain names. The template escapes them, and doing it twice would show "&amp;".
     */
    public function test_names_are_plain(): void {
        $this->setUser($this->teacher);
        $cm = $this->get_cm();
        exemptions::add($cm, 0, (int) $this->groups[0]->id, 'p<0.05 & more');
        $row = exemptions::get_all($cm)[0];
        $this->assertSame('Lab & 0', $row->name);
        $this->assertSame('p<0.05 & more', $row->reason);
    }

    /**
     * An exemption of another quiz cannot be taken back from here.
     */
    public function test_delete_elsewhere(): void {
        global $DB;
        $id = $DB->insert_record('quizaccess_practice_exempt', (object) [
            'quizid' => $this->quiz->id + 1, 'userid' => $this->students['anna']->id, 'reason' => 'x', 'timecreated' => 1,
        ]);
        $this->expectException(\dml_missing_record_exception::class);
        exemptions::delete($this->get_cm(), $id);
    }

    /**
     * Students have no way to the table.
     */
    public function test_students_refused(): void {
        $this->setUser($this->students['anna']);
        $this->expectException(\core_reportbuilder\exception\report_access_exception::class);
        $this->get_table();
    }

    /**
     * Own reports can use the data.
     */
    public function test_datasource(): void {
        $this->tried('anna', ['truefalse']);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report([
            'name' => 'Practice', 'source' => reportbuilder\datasource\practice::class, 'default' => 1,
        ]);
        $table = \core_reportbuilder\table\custom_report_table_view::create($report->get('id'));
        $table->setup();
        $table->query_db(0, false);
        $rows = [];
        foreach ($table->rawdata as $row) {
            $rows[] = implode('|', array_map('strval', $table->format_row($row)));
        }
        $table->close_recordset();
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('anna Keller', $rows[0]);
        $this->assertStringContainsString('True or false', $rows[0]);
    }
}
