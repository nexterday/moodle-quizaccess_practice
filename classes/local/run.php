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
 * One practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use moodle_exception;
use question_engine;
use question_usage_by_activity;
use stdClass;

/**
 * Starts, continues and ends the run of the present person.
 *
 * The answers live in a question usage of this component. They are deleted when the run ends, only the names of the
 * techniques stay.
 */
final class run {
    /** @var string somebody is in the middle of it */
    public const IN_PROGRESS = 'inprogress';

    /** @var string it is over, its answers are deleted */
    public const FINISHED = 'finished';

    /** @var string[] tasks that only the browser can see. All others are also checked here */
    private const SEEN_BY_BROWSER = ['change', 'clear', 'clock', 'keyboard', 'zoom', 'certainty'];

    /** @var question_usage_by_activity|null the answers, loaded when they are needed */
    private ?question_usage_by_activity $usage = null;

    /**
     * Creates a run from its row.
     *
     * @param stdClass $row row of the table
     * @param plan $plan its plan
     */
    private function __construct(
        /** @var stdClass row of the table */
        private stdClass $row,
        /** @var plan its plan */
        public readonly plan $plan
    ) {
    }

    /**
     * Loads a run of the present person.
     *
     * @param int $id number of the run
     * @return self
     */
    public static function load(int $id): self {
        global $DB, $USER;
        $row = $DB->get_record('quizaccess_practice_run', ['id' => $id, 'userid' => $USER->id]);
        if (!$row) {
            // The same answer for a run of somebody else and for one that does not exist.
            throw new moodle_exception('error_norun', 'quizaccess_practice');
        }
        return self::from_row($row);
    }

    /**
     * The latest run of the present person in a scope.
     *
     * @param scope $scope quiz, course or site
     * @param string $state IN_PROGRESS or FINISHED
     * @return self|null
     */
    public static function find(scope $scope, string $state): ?self {
        global $DB, $USER;
        $params = ['contextid' => $scope->context->id, 'userid' => $USER->id, 'state' => $state];
        $rows = $DB->get_records('quizaccess_practice_run', $params, 'timestarted DESC, id DESC', '*', 0, 1);
        return $rows ? self::from_row(reset($rows)) : null;
    }

    /**
     * A run from its row.
     *
     * @param stdClass $row row of the table
     * @return self
     */
    private static function from_row(stdClass $row): self {
        return new self($row, plan::from_json($row->plan));
    }

    /**
     * Starts a run, or returns the one that is open already.
     *
     * @param scope $scope quiz, course or site
     * @param string[]|null $only techniques to practise, null for all of the scope
     * @return self
     */
    public static function start(scope $scope, ?array $only = null): self {
        global $DB, $USER;
        // A double click must not start two runs.
        $lock = self::lock("start_$USER->id");
        try {
            $open = self::find($scope, self::IN_PROGRESS);
            if ($open) {
                return $open;
            }
            $plan = self::make_plan($scope, $only);
            $now = \core\di::get(\core\clock::class)->time();
            $row = (object) [
                'userid' => $USER->id,
                'contextid' => $scope->context->id,
                'courseid' => $scope->get_course_id(),
                'quizid' => $scope->get_quiz_id(),
                'state' => self::IN_PROGRESS,
                'preview' => (int) $scope->preview,
                'timestarted' => $now,
                'timemodified' => $now,
            ];
            $usage = self::create_usage($scope, $plan);
            // Both or none: questions without a run would never be deleted.
            $transaction = $DB->start_delegated_transaction();
            question_engine::save_questions_usage_by_activity($usage);
            $row->qubaid = $usage->get_id();
            $row->plan = $plan->to_json();
            $row->id = $DB->insert_record('quizaccess_practice_run', $row);
            $transaction->allow_commit();
            $row->timefinished = null;
        } finally {
            $lock->release();
        }
        \quizaccess_practice\event\run_started::create_from_row($row)->trigger();
        return new self($row, $plan);
    }

    /**
     * Makes the plan for a scope.
     *
     * @param scope $scope quiz, course or site
     * @param string[]|null $only techniques to practise, null for all of the scope
     * @return plan
     */
    public static function make_plan(scope $scope, ?array $only = null): plan {
        $profile = $scope->get_profile();
        $answering = $scope->get_answering();
        $handling = $profile->get_handling();
        $settings = $scope->settings;
        $clock = $settings->get('clock') ? $scope->get_time_factor() : 0.0;
        if (!$clock) {
            $handling = array_values(array_diff($handling, ['clock']));
        }
        if ($only !== null && array_intersect($only, [...$answering, ...$handling])) {
            $answering = array_values(array_intersect($answering, $only));
            $handling = array_values(array_intersect($handling, $only));
        }
        return plan::make($answering, $handling, $profile, (bool) $settings->get('coach'), $clock);
    }

    /**
     * Creates the questions of a run.
     *
     * @param scope $scope quiz, course or site
     * @param plan $plan its plan
     * @return question_usage_by_activity not saved yet
     */
    private static function create_usage(scope $scope, plan $plan): question_usage_by_activity {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        // Samples are written here, before the transaction of the run, so that the next person finds them at once.
        $ids = [];
        foreach ($plan->get('slots') as $slot => $skill) {
            $own = own_samples::get_question_id($skill, $scope->get_course_id());
            if ($own) {
                $plan->use_own($skill);
            }
            $ids[$slot] = $own ?? sample_library::get_question_id($skill);
        }
        $usage = question_engine::make_questions_usage_by_activity('quizaccess_practice', $scope->context);
        $usage->set_preferred_behaviour($plan->get('behaviour'));
        foreach ($ids as $id) {
            $usage->add_question(\question_bank::load_question($id));
        }
        $usage->start_all_questions();
        return $usage;
    }

    /**
     * Number of the run.
     *
     * @return int
     */
    public function get_id(): int {
        return (int) $this->row->id;
    }

    /**
     * Row of the run.
     *
     * @return stdClass a copy
     */
    public function get_row(): stdClass {
        return clone $this->row;
    }

    /**
     * Whether the run is over.
     *
     * @return bool
     */
    public function is_finished(): bool {
        return $this->row->state === self::FINISHED;
    }

    /**
     * The answers.
     *
     * @return question_usage_by_activity
     */
    public function get_usage(): question_usage_by_activity {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        return $this->usage ??= question_engine::load_questions_usage_by_activity($this->row->qubaid);
    }

    /**
     * Seconds left on the clock.
     *
     * @return int|null null when there is no clock or it has run out
     */
    public function get_seconds_left(): ?int {
        if (!$this->plan->get('seconds') || $this->plan->get('timeup')) {
            return null;
        }
        $end = $this->row->timestarted + $this->plan->get('seconds');
        return max(1, $end - \core\di::get(\core\clock::class)->time());
    }

    /**
     * The page somebody may see who asks for one. Without a way back, that is never an earlier one.
     *
     * @param int $page number of the page asked for; count_pages() stands for the overview at the end
     * @return int
     */
    public function get_allowed_page(int $page): int {
        $furthest = $this->plan->get('furthest');
        $page = max(0, min($page, $this->plan->count_pages()));
        if ($this->plan->get('free')) {
            return $page;
        }
        // From the overview one may return to the last page, as in the quiz.
        $first = min($furthest, $this->plan->count_pages() - 1);
        return max($first, min($page, $furthest + 1));
    }

    /**
     * Notes that a page is shown now.
     *
     * @param int $page number of the page; count_pages() stands for the overview at the end
     */
    public function visit(int $page): void {
        $furthest = $this->plan->get('furthest');
        $skills = [];
        if ($page < $furthest) {
            $skills[] = 'goback';
        } else if ($page > $furthest) {
            $skills[] = 'onward';
        }
        if ($page >= $this->plan->count_pages()) {
            $skills[] = 'review';
        }
        $this->plan->visit($page);
        $news = $this->mark($skills);
        if ($news || $page > $furthest) {
            $this->save();
        }
    }

    /**
     * Saves the answers of a page that was sent.
     *
     * @param int $page number of the page
     * @param string[] $done tasks the browser saw being done
     * @param string[] $trouble tasks that did not work
     * @param bool $timeup whether the clock has run out
     */
    public function process(int $page, array $done, array $trouble, bool $timeup): void {
        // Two windows may send at the same moment. The second one then finds what the first has saved.
        $this->alone(fn() => $this->process_alone($page, $done, $trouble, $timeup));
    }

    /**
     * Does something while no other request changes this run, and only if the run is still open.
     *
     * @param callable $work what to do
     */
    private function alone(callable $work): void {
        global $DB;
        $lock = self::lock('run_' . $this->row->id);
        try {
            $state = $DB->get_field('quizaccess_practice_run', 'state', ['id' => $this->row->id]);
            if ($state === self::IN_PROGRESS) {
                $this->usage = null;
                $work();
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Waits until nobody else does the same.
     *
     * @param string $name what is locked
     * @return \core\lock\lock
     */
    private static function lock(string $name): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('quizaccess_practice')->get_lock($name, 10);
        if (!$lock) {
            throw new moodle_exception('error_busy', 'quizaccess_practice');
        }
        return $lock;
    }

    /**
     * Saves the answers of a page that was sent, see process().
     *
     * @param int $page number of the page
     * @param string[] $done tasks the browser saw being done
     * @param string[] $trouble tasks that did not work
     * @param bool $timeup whether the clock has run out
     */
    private function process_alone(int $page, array $done, array $trouble, bool $timeup): void {
        global $DB;
        $usage = $this->get_usage();
        $slots = $this->plan->get_slots_on($page);
        if (optional_param('slots', '', PARAM_SEQUENCE) !== implode(',', $slots)) {
            throw new \invalid_parameter_exception('The questions do not belong to this page.');
        }
        // Writes nothing yet. Refuses a page that another window has sent already.
        $usage->process_all_actions(\core\di::get(\core\clock::class)->time());
        $transaction = $DB->start_delegated_transaction();
        question_engine::save_questions_usage_by_activity($usage);
        $transaction->allow_commit();
        $onpage = array_column($this->plan->get_open_tasks($page), 0);
        // What the browser says about an answer counts too: a cleared answer was still given before.
        $believed = array_intersect($done, $onpage, [...techniques::ANSWERING, ...self::SEEN_BY_BROWSER]);
        $foreign = array_filter(array_intersect($done, $onpage), fn($skill) => str_starts_with($skill, techniques::OTHER));
        $this->mark([...$believed, ...$foreign, ...$this->find_done($slots)]);
        $this->mark(array_intersect($trouble, $onpage), true);
        if ($timeup) {
            $this->plan->stop_clock();
        }
        $this->save();
    }

    /**
     * Tasks that the saved answers prove.
     *
     * @param int[] $slots numbers of the questions
     * @return string[] names of techniques
     */
    private function find_done(array $slots): array {
        $usage = $this->get_usage();
        $skills = [];
        foreach ($slots as $slot) {
            $attempt = $usage->get_question_attempt($slot);
            if (!in_array($attempt->get_state(), [\question_state::$todo, \question_state::$invalid], true)) {
                $skills[] = $this->plan->get('slots')[$slot];
            }
            if ($attempt->is_flagged()) {
                $skills[] = 'flag';
            }
            if ($attempt->get_last_behaviour_var('submit') !== null) {
                $skills[] = 'check';
            }
        }
        return $skills;
    }

    /**
     * Notes techniques in the plan and, unless it is a try by staff, for the person.
     *
     * @param string[] $skills names of techniques
     * @param bool $trouble whether they did not work
     * @return bool whether anything was new
     */
    private function mark(array $skills, bool $trouble = false): bool {
        $news = false;
        foreach ($skills as $skill) {
            if (!$this->plan->mark($skill, $trouble)) {
                continue;
            }
            $news = true;
            if (!$this->row->preview && !in_array($skill, $this->plan->get('extra'), true)) {
                $row = $this->row;
                skill_store::record((int) $row->userid, (int) $row->courseid, (int) $row->quizid, $skill, $trouble);
            }
        }
        return $news;
    }

    /**
     * Stores the plan, together with what another window has stored meanwhile.
     */
    private function save(): void {
        global $DB;
        $stored = $DB->get_field('quizaccess_practice_run', 'plan', ['id' => $this->row->id]);
        if ($stored) {
            $this->plan->merge(plan::from_json($stored));
        }
        $this->row->plan = $this->plan->to_json();
        $this->row->timemodified = \core\di::get(\core\clock::class)->time();
        $DB->update_record('quizaccess_practice_run', (object) [
            'id' => $this->row->id, 'plan' => $this->row->plan, 'timemodified' => $this->row->timemodified,
        ]);
    }

    /**
     * Ends the run and deletes its answers.
     */
    public function finish(): void {
        $this->alone(fn() => $this->finish_alone());
    }

    /**
     * Ends the run, see finish().
     */
    private function finish_alone(): void {
        global $DB;
        $this->mark(['submit']);
        $this->save();
        $usageid = $this->row->qubaid;
        $this->row->state = self::FINISHED;
        $this->row->qubaid = null;
        $this->row->timefinished = $this->row->timemodified;
        $DB->update_record('quizaccess_practice_run', $this->row);
        question_engine::delete_questions_usage_by_activity($usageid);
        $this->usage = null;
        \quizaccess_practice\event\run_finished::create_from_row($this->row)->trigger();
    }
}
