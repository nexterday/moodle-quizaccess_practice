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
 * What happens in a practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * Questions, tasks and settings of one run, and what has been done so far.
 *
 * The plan is made once at the start and kept with the run. Somebody who is in the middle is therefore not affected when a
 * teacher changes the quiz or its settings.
 */
final class plan {
    /** @var int version of the format */
    private const FORMAT = 1;

    /** @var int seconds for one task, used for the clock and for the time that is announced */
    private const SECONDS_PER_TASK = 15;

    /** @var int shortest time on the clock in seconds */
    private const MIN_CLOCK = 180;

    /** @var string[] where the keyboard differs most from the mouse, and is worth a try */
    private const KEYBOARD = ['dragtext', 'dragimage', 'dragmarker', 'ordering', 'chooseone', 'choosemany', 'truefalse'];

    /** @var string[] questions that are simple enough to change an answer in */
    private const EASY = ['chooseone', 'truefalse', 'choosemany', 'shorttext', 'number', 'gapselect', 'matching'];

    /**
     * Creates a plan from its data.
     *
     * @param array $data see make()
     */
    private function __construct(
        /** @var array the data */
        private array $data
    ) {
    }

    /**
     * Makes the plan of a new run.
     *
     * @param string[] $answering techniques to answer with, each becomes a question
     * @param string[] $handling techniques to handle the attempt with
     * @param quiz_profile $profile settings of the quiz
     * @param bool $coach whether the coach line is shown
     * @param float $clock time on the clock compared to others, 0 for no clock
     * @return self
     */
    public static function make(array $answering, array $handling, quiz_profile $profile, bool $coach, float $clock): self {
        $slots = array_values($answering);
        // Moving between pages needs two of them, and every other task needs at least one.
        $extra = [];
        $needed = $profile->paged && array_intersect(['goback', 'onward'], $handling) ? 2 : 1;
        $clear = in_array('clear', $handling, true);
        foreach (array_diff(['chooseone', 'truefalse'], $slots) as $skill) {
            // Only a question with one right answer has the link that takes a choice back.
            if (count($slots) < $needed || ($clear && $skill === 'chooseone')) {
                $slots[] = $skill;
                $extra[] = $skill;
            }
        }
        $slots = $slots ? array_combine(range(1, count($slots)), $slots) : [];
        $tasks = self::make_tasks($slots, $handling, $profile->paged);
        $seconds = 0;
        if ($clock > 0 && $profile->timelimit) {
            $seconds = (int) (ceil(max(self::MIN_CLOCK, self::estimate($tasks) * 1.5) / 60) * 60 * max($clock, 0.5));
        }
        return new self([
            'v' => self::FORMAT,
            'slots' => $slots,
            'extra' => $extra,
            'own' => [],
            'handling' => array_values($handling),
            'tasks' => $tasks,
            'behaviour' => $profile->behaviour,
            'free' => $profile->free,
            'paged' => $profile->paged,
            'coach' => $coach,
            'seconds' => $seconds,
            'timeup' => false,
            'furthest' => 0,
            'done' => [],
            'trouble' => [],
        ]);
    }

    /**
     * Spreads the tasks over the questions, a few on each.
     *
     * @param array $slots number of the question => technique
     * @param string[] $handling techniques to handle the attempt with
     * @param bool $paged whether each question has a page of its own
     * @return array list of [technique, number of the question], number 0 for the overview at the end
     */
    private static function make_tasks(array $slots, array $handling, bool $paged): array {
        $last = count($slots);
        $second = min(2, $last);
        $find = function (array $skills, int $default) use ($slots): int {
            foreach ($skills as $skill) {
                $slot = array_search($skill, $slots, true);
                if ($slot !== false) {
                    return $slot;
                }
            }
            return $default;
        };
        // The order within a question: first answer, then change, and "check" last, because it locks the answer.
        $places = [
            'change' => $find(self::EASY, 1),
            'clear' => $find(['chooseone'], 0),
            'keyboard' => $find(self::KEYBOARD, $last),
            'clock' => $second,
            'zoom' => min(3, $last),
            'certainty' => 1,
            'flag' => 1,
            'check' => 1,
            'goback' => $paged ? $second : 0,
            'onward' => $paged ? 1 : 0,
            'review' => $last,
        ];
        $tasks = [];
        foreach ($slots as $slot => $skill) {
            $tasks[] = [$skill, $slot];
            foreach ($places as $name => $place) {
                if ($place === $slot && in_array($name, $handling, true)) {
                    $tasks[] = [$name, $slot];
                }
            }
        }
        if (in_array('submit', $handling, true)) {
            $tasks[] = ['submit', 0];
        }
        return $tasks;
    }

    /**
     * Seconds somebody needs for some tasks.
     *
     * @param array $tasks list of tasks
     * @return int
     */
    private static function estimate(array $tasks): int {
        return count($tasks) * self::SECONDS_PER_TASK;
    }

    /**
     * Notes that the question of a technique was chosen by staff. Nobody knows how many gaps it has, so its task is general.
     *
     * @param string $skill name of the technique
     */
    public function use_own(string $skill): void {
        $this->data['own'][] = $skill;
    }

    /**
     * Minutes this run takes.
     *
     * @return int
     */
    public function get_minutes(): int {
        return max(1, (int) round(self::estimate($this->data['tasks']) / 60));
    }

    /**
     * Reads a plan that was stored.
     *
     * @param string $json stored text
     * @return self
     */
    public static function from_json(string $json): self {
        $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        return new self($data + self::make([], [], new quiz_profile([], []), true, 0)->data);
    }

    /**
     * Text to store.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode($this->data);
    }

    /**
     * One value of the plan.
     *
     * @param string $name slots, extra, own, handling, behaviour, free, paged, coach, seconds, timeup or furthest
     * @return mixed
     */
    public function get(string $name): mixed {
        return $this->data[$name];
    }

    /**
     * Techniques this run is about. Questions that are only there to have a second page do not count.
     *
     * @return string[]
     */
    public function get_skills(): array {
        $skills = array_column($this->data['tasks'], 0);
        return techniques::sort(array_diff($skills, $this->data['extra']));
    }

    /**
     * Number of pages with questions.
     *
     * @return int
     */
    public function count_pages(): int {
        return $this->data['paged'] ? count($this->data['slots']) : 1;
    }

    /**
     * Questions on a page.
     *
     * @param int $page number of the page, beginning with 0
     * @return int[] numbers of the questions
     */
    public function get_slots_on(int $page): array {
        return $this->data['paged'] ? [$page + 1] : array_keys($this->data['slots']);
    }

    /**
     * Page of a question.
     *
     * @param int $slot number of the question
     * @return int
     */
    public function get_page_of(int $slot): int {
        return $this->data['paged'] ? $slot - 1 : 0;
    }

    /**
     * Tasks of a page that are still open.
     *
     * @param int|null $page number of the page, null for the overview at the end
     * @return array list of [technique, number of the question]
     */
    public function get_open_tasks(?int $page): array {
        $slots = $page === null ? [0] : $this->get_slots_on($page);
        return array_values(array_filter(
            $this->data['tasks'],
            fn($task) => in_array($task[1], $slots, true) && !$this->is_settled($task[0])
        ));
    }

    /**
     * Whether a technique was done, or did not work, in this run.
     *
     * @param string $skill name of the technique
     * @return bool
     */
    private function is_settled(string $skill): bool {
        return isset($this->data['done'][$skill]) || isset($this->data['trouble'][$skill]);
    }

    /**
     * Whether a technique was done in this run.
     *
     * @param string $skill name of the technique
     * @return bool
     */
    public function is_done(string $skill): bool {
        return isset($this->data['done'][$skill]);
    }

    /**
     * Whether a technique gave trouble in this run and did not work later either.
     *
     * @param string $skill name of the technique
     * @return bool
     */
    public function is_trouble(string $skill): bool {
        return isset($this->data['trouble'][$skill]) && !$this->is_done($skill);
    }

    /**
     * Notes that a technique was done or gave trouble.
     *
     * @param string $skill name of the technique
     * @param bool $trouble true for trouble
     * @return bool whether this was news
     */
    public function mark(string $skill, bool $trouble = false): bool {
        $list = $trouble ? 'trouble' : 'done';
        if (!in_array($skill, array_column($this->data['tasks'], 0), true) || isset($this->data[$list][$skill])) {
            return false;
        }
        $this->data[$list][$skill] = 1;
        return true;
    }

    /**
     * Notes that somebody was on a page.
     *
     * @param int $page number of the page; the overview counts as the one after the last
     */
    public function visit(int $page): void {
        $this->data['furthest'] = max($this->data['furthest'], $page);
    }

    /**
     * Notes that the clock has run out.
     */
    public function stop_clock(): void {
        $this->data['timeup'] = true;
    }

    /**
     * Takes over what another window of the same person has noted meanwhile.
     *
     * @param self $other the plan as it is stored now
     */
    public function merge(self $other): void {
        $this->data['done'] += $other->data['done'];
        $this->data['trouble'] += $other->data['trouble'];
        $this->data['furthest'] = max($this->data['furthest'], $other->data['furthest']);
        $this->data['timeup'] = $this->data['timeup'] || $other->data['timeup'];
    }
}
