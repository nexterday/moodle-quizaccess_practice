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
 * Page with questions of a practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\output;

use moodle_url;
use question_display_options;
use quizaccess_practice\local\coach;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use renderable;
use renderer_base;
use templatable;

/**
 * Looks and works like a page of an attempt at the quiz, with the coach line on top.
 */
final class run_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param scope $scope quiz, course or site
     * @param run $run the run
     * @param int $page number of the page; the number after the last page is the overview
     */
    public function __construct(
        /** @var scope quiz, course or site */
        private readonly scope $scope,
        /** @var run the run */
        private readonly run $run,
        /** @var int number of the page */
        private readonly int $page,
    ) {
    }

    /**
     * Whether this is the overview at the end.
     *
     * @return bool
     */
    public function is_overview(): bool {
        return $this->page >= $this->run->plan->count_pages();
    }

    /**
     * How the questions are shown: as during an attempt, without marks.
     *
     * @return question_display_options
     */
    public function get_options(): question_display_options {
        $options = new question_display_options();
        $options->context = $this->scope->context;
        $options->flags = question_display_options::EDITABLE;
        $options->marks = question_display_options::HIDDEN;
        $options->manualcomment = question_display_options::HIDDEN;
        $options->history = question_display_options::HIDDEN;
        $options->numpartscorrect = question_display_options::HIDDEN;
        // Only quizzes with a "Check" button say during the attempt whether an answer is right.
        $check = preg_match('/^(immediate|interactive|adaptive)/', $this->run->plan->get('behaviour'));
        $visible = $check ? question_display_options::VISIBLE : question_display_options::HIDDEN;
        $options->correctness = $visible;
        $options->feedback = $visible;
        $options->generalfeedback = $visible;
        $options->rightanswer = question_display_options::HIDDEN;
        return $options;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output renderer
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $plan = $this->run->plan;
        $data = [
            'id' => $this->run->get_id(),
            'action' => $this->get_url()->out(false),
            'sesskey' => sesskey(),
            'leaveurl' => $this->scope->get_url()->out(false),
            'coach' => $plan->get('coach') ? $this->export_coach() : null,
            'overview' => $this->is_overview(),
            'pingurl' => (new moodle_url('/mod/quiz/accessrule/practice/ping.php'))->out(false),
            'timeup' => $plan->get('timeup'),
            'clock' => $this->run->get_seconds_left() !== null,
        ];
        return $data + ($this->is_overview() ? $this->export_overview() : $this->export_questions());
    }

    /**
     * Address of a page of this run.
     *
     * @param int|null $page number of the page, null for the address without one
     * @return moodle_url
     */
    public function get_url(?int $page = null): moodle_url {
        $params = ['id' => $this->run->get_id()] + ($page === null ? [] : ['page' => $page]);
        return new moodle_url('/mod/quiz/accessrule/practice/run.php', $params);
    }

    /**
     * The coach line.
     *
     * @return array
     */
    private function export_coach(): array {
        $usage = $this->run->get_usage();
        $tasks = coach::describe(
            $this->run->plan,
            $this->is_overview() ? null : $this->page,
            fn($slot) => $usage->get_question_attempt($slot)->get_outer_question_div_unique_id()
        );
        $after = get_string($this->is_overview() ? 'coach_end' : 'coach_next', 'quizaccess_practice');
        return [
            'form' => 'responseform',
            'text' => $tasks[0]['text'] ?? $after,
            'skill' => $tasks[0]['skill'] ?? '',
            'manual' => $tasks && $tasks[0]['kind'] !== 'server',
            'tasks' => json_encode($tasks),
            'after' => $after,
        ];
    }

    /**
     * Questions and buttons of a page.
     *
     * @return array
     */
    private function export_questions(): array {
        $usage = $this->run->get_usage();
        $plan = $this->run->plan;
        $slots = $plan->get_slots_on($this->page);
        $questions = '';
        foreach ($slots as $slot) {
            $questions .= $usage->render_question($slot, $this->get_options(), (string) $slot);
        }
        return [
            'questions' => $questions,
            'page' => $this->page,
            'slots' => implode(',', $slots),
            'previous' => $plan->get('free') && $this->page > 0,
            'last' => $this->page === $plan->count_pages() - 1,
        ];
    }

    /**
     * Table and buttons of the overview.
     *
     * @return array
     */
    private function export_overview(): array {
        $rows = [];
        $open = 0;
        foreach ($this->export_buttons() as $button) {
            $rows[] = $button;
            $open += (int) $button['unanswered'];
        }
        return ['rows' => $rows, 'open' => $open, 'returnurl' => $this->get_url(
            $this->run->plan->get('free') ? $this->run->plan->count_pages() - 1 : $this->page
        )->out(false), 'free' => $this->run->plan->get('free')];
    }

    /**
     * One button for each question.
     *
     * @return array
     */
    private function export_buttons(): array {
        $usage = $this->run->get_usage();
        $plan = $this->run->plan;
        $correctness = (bool) $this->get_options()->correctness;
        $buttons = [];
        foreach ($usage->get_slots() as $slot) {
            $attempt = $usage->get_question_attempt($slot);
            $page = $plan->get_page_of($slot);
            $state = $attempt->get_state_class($correctness);
            $buttons[] = [
                'number' => $slot,
                'page' => $page,
                'current' => $page === $this->page,
                'state' => !$correctness && $state === 'notanswered' ? 'complete' : $state,
                'status' => $attempt->get_state_string($correctness),
                'unanswered' => in_array($attempt->get_state(), [\question_state::$todo, \question_state::$invalid], true),
                'flagged' => $attempt->is_flagged(),
                'reachable' => $plan->get('free'),
                'url' => $this->get_url($page)->out(false),
                'overview' => $this->is_overview(),
            ];
        }
        return $buttons;
    }

    /**
     * Data of the navigation block.
     *
     * @return array
     */
    public function export_navigation(): array {
        return [
            'form' => 'responseform',
            'buttons' => $this->export_buttons(),
            'overview' => $this->is_overview(),
            'method' => $this->run->plan->get('free') ? 'free' : 'sequential',
            'pages' => $this->run->plan->count_pages(),
            'single' => !$this->run->plan->get('paged'),
        ];
    }
}
