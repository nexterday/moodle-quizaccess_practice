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
 * Tests of the reminders.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_practice\local\reminders;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\skill_store;

/**
 * Who gets a message, when, and never twice.
 */
#[CoversClass(reminders::class)]
#[CoversClass(task\send_reminders::class)]
final class reminders_test extends \advanced_testcase {
    /**
     * The latest reminder that is due counts.
     *
     * @param int $left days until the opening
     * @param int|null $expected reminder that is due
     */
    #[DataProvider('due_provider')]
    public function test_due_day(int $left, ?int $expected): void {
        $this->assertSame($expected, reminders::get_due_day([7, 2], 1000000 + $left * DAYSECS, 1000000));
    }

    /**
     * Days until the opening, and the reminder that is due.
     *
     * @return array
     */
    public static function due_provider(): array {
        return [[8, null], [7, 7], [3, 7], [2, 2], [1, 2], [0, null], [-1, null]];
    }

    /**
     * From the first reminder to the opening, with people who do not need one.
     */
    public function test_messages(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Signals & Systems']);
        $quiz = $generator->create_module('quiz', [
            'course' => $course->id, 'name' => 'Filters < 5 kHz', 'timeopen' => $clock->time() + 10 * DAYSECS,
        ]);
        settings::from_preset('exam')->save($quiz->id);
        $people = [];
        foreach (['plain', 'done', 'exempt', 'later', 'suspended'] as $name) {
            $status = $name === 'suspended' ? ENROL_USER_SUSPENDED : ENROL_USER_ACTIVE;
            $people[$name] = $generator->create_user(['username' => $name]);
            $generator->enrol_user($people[$name]->id, $course->id, 'student', 'manual', 0, 0, $status);
        }
        $generator->create_and_enrol($course, 'editingteacher');
        skill_store::record($people['done']->id, $course->id, $quiz->id, 'submit', false);
        $DB->insert_record('quizaccess_practice_exempt', (object) [
            'quizid' => $quiz->id, 'userid' => $people['exempt']->id, 'reason' => 'x', 'timecreated' => 1,
        ]);
        $generator->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'userid' => $people['later']->id, 'timeopen' => $clock->time() + 20 * DAYSECS,
        ]);
        $sink = $this->redirectMessages();
        $run = function () use ($sink): array {
            ob_start();
            (new task\send_reminders())->execute();
            ob_end_clean();
            $to = array_map(fn($message) => \core_user::get_user($message->useridto)->username, $sink->get_messages());
            $this->last = $sink->get_messages()[0] ?? null;
            $sink->clear();
            sort($to);
            return $to;
        };
        $this->assertSame([], $run());
        $clock->bump(3 * DAYSECS);
        $this->assertSame(['plain'], $run());
        $this->assertStringContainsString('"Filters < 5 kHz" in Signals & Systems opens', $this->last->fullmessage);
        $this->assertStringContainsString('Filters &lt; 5 kHz', $this->last->fullmessagehtml);
        $this->assertSame([], $run(), 'Not twice.');
        $clock->bump(6 * DAYSECS);
        $this->assertSame(['plain'], $run());
        $clock->bump(5 * DAYSECS);
        $this->assertSame(['later'], $run(), 'Own opening date.');
        $clock->bump(4 * DAYSECS);
        set_coursemodule_visible($quiz->cmid, 0);
        $this->assertSame([], $run(), 'A hidden quiz says nothing.');
    }

    /** @var \stdClass|null the first message of the last round */
    private ?\stdClass $last = null;
}
