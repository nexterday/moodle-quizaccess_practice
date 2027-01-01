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
 * Tests of backup, reset, deletion and cleaning.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use backup;
use backup_controller;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_practice\local\cleaner;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\skill_store;
use restore_controller;
use restore_dbops;

/**
 * What becomes of the data when a quiz is copied, a course starts again, or something is deleted.
 */
#[CoversClass(cleaner::class)]
#[CoversClass(observer::class)]
#[CoversClass(\quizaccess_practice\task\clean_up::class)]
#[CoversClass(\backup_quizaccess_practice_subplugin::class)]
#[CoversClass(\restore_quizaccess_practice_subplugin::class)]
final class life_test extends \advanced_testcase {
    /** @var string[] tables of this plugin with something about people */
    private const TABLES = ['run', 'skill', 'exempt', 'sent'];

    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \stdClass a quiz with own settings */
    private \stdClass $quiz;

    /** @var \stdClass a student with a run, a technique, an exemption and a reminder */
    private \stdClass $student;

    /** @var \stdClass a group that was let through */
    private \stdClass $group;

    /**
     * A quiz with something in every table.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->quiz = $generator->create_module('quiz', ['course' => $this->course->id]);
        $own = ['duty' => 1, 'clock' => 0, 'validity' => 'quiz', 'reminders' => '9,2', 'intro' => 'Bring <b>paper</b> & pen'];
        settings::from_array('custom', $own)->save($this->quiz->id);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->group = $generator->create_group(['courseid' => $this->course->id]);
        $this->fill($this->quiz->id, (int) $this->student->id);
    }

    /**
     * Writes one row into each table.
     *
     * @param int $quizid number of the quiz
     * @param int $userid number of the person
     * @param int $days how old it is
     */
    private function fill(int $quizid, int $userid, int $days = 0): void {
        global $DB;
        $time = time() - $days * DAYSECS;
        $DB->insert_record('quizaccess_practice_run', (object) [
            'userid' => $userid, 'contextid' => \context_module::instance($this->quiz->cmid)->id, 'courseid' => $this->course->id,
            'quizid' => $quizid, 'state' => run::FINISHED, 'plan' => '{}', 'timestarted' => $time, 'timemodified' => $time,
        ]);
        $DB->insert_record('quizaccess_practice_skill', (object) [
            'userid' => $userid, 'courseid' => $this->course->id, 'quizid' => $quizid, 'skill' => 'truefalse',
            'timefirst' => $time, 'timelast' => $time, 'trouble' => 2, 'timetrouble' => $time - 60,
        ]);
        foreach ([[$userid, 0], [0, $this->group->id]] as [$person, $group]) {
            $DB->insert_record('quizaccess_practice_exempt', (object) [
                'quizid' => $quizid, 'userid' => $person, 'groupid' => $group, 'reason' => 'Help desk',
                'usermodified' => get_admin()->id, 'timecreated' => $time,
            ]);
        }
        $DB->insert_record('quizaccess_practice_sent', (object) [
            'quizid' => $quizid, 'userid' => $userid, 'daysbefore' => 2, 'timesent' => $time,
        ]);
    }

    /**
     * Rows in the tables about people.
     *
     * @param array $where fields and values all these tables have
     * @return int[] in the order run, skill, exempt, sent
     */
    private function count_rows(array $where = []): array {
        global $DB;
        return array_map(fn($table) => $DB->count_records("quizaccess_practice_$table", $where), self::TABLES);
    }

    /**
     * Copies the course with its people.
     *
     * @param callable|null $edit changes the file of the quiz in the backup
     * @return \stdClass the quiz in the new course
     */
    private function copy_course(?callable $edit = null): \stdClass {
        global $DB, $USER;
        $controller = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $controller->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $controller->get_plan()->get_setting('users')->set_value(true);
        $controller->get_plan()->get_setting('groups')->set_status(\backup_setting::NOT_LOCKED);
        $controller->get_plan()->get_setting('groups')->set_value(true);
        $id = $controller->get_backupid();
        $controller->execute_plan();
        $controller->destroy();
        if ($edit) {
            $file = make_backup_temp_directory($id) . "/activities/quiz_{$this->quiz->cmid}/quiz.xml";
            $xml = file_get_contents($file);
            $new = $edit($xml);
            $this->assertNotSame($xml, $new);
            file_put_contents($file, $new);
        }
        $courseid = restore_dbops::create_new_course('Copy', 'copy', $this->course->category);
        $controller = new restore_controller(
            $id,
            $courseid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($controller->execute_precheck());
        $controller->execute_plan();
        $controller->destroy();
        return $DB->get_record('quiz', ['course' => $courseid], '*', MUST_EXIST);
    }

    /**
     * A duplicated quiz has the settings and nothing about people.
     */
    public function test_duplicate(): void {
        $class = '\core_courseformat\local\cmactions';
        $cm = method_exists($class, 'duplicate')
            ? \core_courseformat\formatactions::cm($this->course)->duplicate($this->quiz->cmid)
            : duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($this->quiz->cmid));
        $this->assertSame(settings::of_quiz($this->quiz->id)->to_array(), settings::of_quiz($cm->instance)->to_array());
        $this->assertSame([0, 0, 0, 0], $this->count_rows(['quizid' => $cm->instance]));
    }

    /**
     * A copy with people knows what they have tried and who was let through, with the new numbers.
     */
    public function test_restore_with_people(): void {
        global $DB;
        $quiz = $this->copy_course();
        $this->assertSame(settings::of_quiz($this->quiz->id)->to_array(), settings::of_quiz($quiz->id)->to_array());
        $this->assertSame([0, 1, 2, 0], $this->count_rows(['quizid' => $quiz->id]));
        $old = $DB->get_record('quizaccess_practice_skill', ['quizid' => $this->quiz->id]);
        $new = $DB->get_record('quizaccess_practice_skill', ['quizid' => $quiz->id]);
        $this->assertEquals($quiz->course, $new->courseid);
        foreach (['userid', 'skill', 'timefirst', 'timelast', 'trouble', 'timetrouble'] as $field) {
            $this->assertSame($old->$field, $new->$field);
        }
        $groupid = $DB->get_field('quizaccess_practice_exempt', 'groupid', ['quizid' => $quiz->id, 'userid' => 0]);
        $this->assertTrue($DB->record_exists('groups', ['id' => $groupid, 'courseid' => $quiz->course]));
    }

    /**
     * A backup that somebody has edited brings no wrong values.
     */
    public function test_restore_edited(): void {
        global $DB;
        $quiz = $this->copy_course(fn(string $xml) => str_replace(
            ['<skill>truefalse', '<trouble>2<', '<reason>Help desk', '<preset>custom', '<reminders>9,2'],
            [
                '<skill>x y', '<trouble>5000<', '<reason>&lt;script&gt;alert(1)&lt;/script&gt;ok', '<preset>nosuch',
                '<reminders>999,x',
            ],
            $xml
        ));
        $this->assertSame([0, 0, 2, 0], $this->count_rows(['quizid' => $quiz->id]));
        $this->assertStringNotContainsString('<', $DB->get_field('quizaccess_practice_exempt', 'reason', [
            'quizid' => $quiz->id, 'groupid' => 0,
        ]));
        $this->assertSame([], settings::of_quiz($quiz->id)->get_days());
    }

    /**
     * A reset with the attempts empties everything about people, but settings and groups stay.
     */
    public function test_reset(): void {
        $options = ['id' => $this->course->id, 'courseid' => $this->course->id];
        reset_course_userdata((object) $options);
        $this->assertSame([1, 1, 2, 1], $this->count_rows());
        reset_course_userdata((object) ($options + ['reset_quiz_attempts' => 1]));
        $this->assertSame([0, 0, 1, 0], $this->count_rows());
        $this->assertNotNull(settings::of_quiz($this->quiz->id));
    }

    /**
     * Nothing stays behind of a course, a person or a group.
     */
    public function test_deleted(): void {
        global $DB;
        groups_delete_group($this->group);
        $this->assertSame([1, 1, 1, 1], $this->count_rows());
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->fill($this->quiz->id, (int) $other->id);
        delete_user($this->student);
        $this->assertSame([0, 0, 0, 0], $this->count_rows(['userid' => $this->student->id]));
        $this->assertSame([1, 1, 2, 1], $this->count_rows());
        // Also what was practised on the page of the course.
        skill_store::record((int) $other->id, $this->course->id, 0, 'truefalse', false);
        delete_course($this->course, false);
        $this->assertSame([0, 0, 0, 0], $this->count_rows());
        $this->assertSame(0, $DB->count_records('quizaccess_practice'));
    }

    /**
     * The task deletes runs left open, old data and rows of quizzes that are gone, and leaves the rest.
     */
    public function test_clean_up(): void {
        global $DB;
        set_config('coursepage', 1, 'quizaccess_practice');
        $this->setUser($this->student);
        $open = run::start(scope::for_course($this->course->id));
        $usage = $open->get_row()->qubaid;
        $second = (int) $this->getDataGenerator()->create_user()->id;
        $third = (int) $this->getDataGenerator()->create_user()->id;
        $DB->delete_records('quizaccess_practice_exempt', ['groupid' => $this->group->id]);
        $this->fill($this->quiz->id, $second, 400);
        $this->group->id++;
        $this->fill($this->quiz->id + 1000, $third);
        $task = new task\clean_up();
        $this->assertNotEmpty($task->get_name());

        set_config('keepdays', 0, 'quizaccess_practice');
        $task->execute();
        $this->assertSame([3, 2, 3, 2], $this->count_rows());
        set_config('keepdays', 365, 'quizaccess_practice');
        $task->execute();
        $this->assertSame([2, 1, 3, 1], $this->count_rows());
        $this->assertTrue($DB->record_exists('question_usages', ['id' => $usage]));

        $DB->set_field('quizaccess_practice_run', 'timemodified', time() - 8 * DAYSECS, ['id' => $open->get_id()]);
        $task->execute();
        $this->assertSame([1, 1, 3, 1], $this->count_rows());
        $this->assertFalse($DB->record_exists('question_usages', ['id' => $usage]));
    }
}
