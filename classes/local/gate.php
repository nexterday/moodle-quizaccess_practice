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
 * Who still has to practise before the first attempt.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use stdClass;

/**
 * Answers one question: does this person need a practice run before the first attempt at this quiz?
 *
 * A fault of this plugin never keeps somebody out of an exam. Every error ends in "no", and staff find it in the log.
 */
final class gate {
    /** @var string[]|null techniques that are missing, once they were looked up */
    private ?array $missing = null;

    /**
     * Creates the gate for one person.
     *
     * @param quiz_settings $quizobj the quiz, with the exceptions of the person
     * @param settings $settings settings of the practice run
     * @param int $userid the person
     */
    public function __construct(
        /** @var quiz_settings the quiz */
        private readonly quiz_settings $quizobj,
        /** @var settings settings of the practice run */
        private readonly settings $settings,
        /** @var int the person */
        private readonly int $userid,
    ) {
    }

    /**
     * Whether the first attempt has to wait.
     *
     * @return bool
     */
    public function is_closed(): bool {
        if (!$this->settings->get('duty')) {
            return false;
        }
        try {
            return !$this->quizobj->is_preview_user()
                && $this->get_missing()
                && !$this->has_attempt()
                && !self::is_exempt($this->quizobj->get_quizid(), $this->userid);
        } catch (\Throwable $error) {
            $this->report($error);
            return false;
        }
    }

    /**
     * Techniques of this quiz that the person has not tried yet.
     *
     * Handling techniques such as the zoom are practised too, but nobody is kept out because of them.
     *
     * @return string[]
     */
    public function get_missing(): array {
        if ($this->missing === null) {
            $quiz = $this->quizobj;
            $scope = scope::of_quiz($quiz->get_course(), $quiz->get_cm(), $quiz->get_quiz(), $this->settings, false);
            $needed = [...$scope->get_answering(), 'submit'];
            $tried = credit::get_tried($this->userid, $scope);
            $this->missing = array_values(array_diff($needed, $tried));
        }
        return $this->missing;
    }

    /**
     * Whether the person has begun the quiz before. Attempts that Moodle has prepared do not count.
     *
     * @return bool
     */
    private function has_attempt(): bool {
        global $DB;
        return $DB->record_exists_select(
            'quiz_attempts',
            'quiz = :quiz AND userid = :userid AND preview = 0 AND state <> :state',
            ['quiz' => $this->quizobj->get_quizid(), 'userid' => $this->userid, 'state' => quiz_attempt::NOT_STARTED]
        );
    }

    /**
     * Whether staff have let the person through, alone or with a group.
     *
     * @param int $quizid number of the quiz
     * @param int $userid number of the person
     * @return bool
     */
    public static function is_exempt(int $quizid, int $userid): bool {
        global $DB;
        return $DB->record_exists_sql(
            "SELECT 1
               FROM {quizaccess_practice_exempt} e
          LEFT JOIN {groups_members} m ON m.groupid = e.groupid AND m.userid = :member
              WHERE e.quizid = :quizid AND (e.userid = :userid OR (e.groupid > 0 AND m.id IS NOT NULL))",
            ['quizid' => $quizid, 'userid' => $userid, 'member' => $userid]
        );
    }

    /**
     * Tells staff about a fault, without adding another one.
     *
     * @param \Throwable $error what went wrong
     */
    private function report(\Throwable $error): void {
        debugging('Exam practice run let somebody through: ' . $error->getMessage(), DEBUG_DEVELOPER);
        try {
            \quizaccess_practice\event\gate_failed::create([
                'context' => $this->quizobj->get_context(),
                'relateduserid' => $this->userid,
                'other' => ['quizid' => $this->quizobj->get_quizid(), 'error' => get_class($error)],
            ])->trigger();
        } catch (\Throwable) {
            // Nothing more to do. The attempt goes on.
            return;
        }
    }
}
