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
 * Start page and result card.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\output;

use quizaccess_practice\local\credit;
use quizaccess_practice\local\plan;
use quizaccess_practice\local\run;
use quizaccess_practice\local\scope;
use quizaccess_practice\local\techniques;
use renderable;
use renderer_base;
use templatable;

/**
 * What is practised here, and what somebody has tried so far.
 */
final class practice_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param scope $scope quiz, course or site
     * @param run|null $open the run that is not finished
     * @param run|null $last the last finished run
     */
    public function __construct(
        /** @var scope quiz, course or site */
        private readonly scope $scope,
        /** @var run|null the run that is not finished */
        private readonly ?run $open,
        /** @var run|null the last finished run */
        private readonly ?run $last,
    ) {
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output renderer
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $USER;
        $intro = $this->scope->settings->get('intro');
        $data = [
            'action' => $this->scope->get_url()->out(false),
            'sesskey' => sesskey(),
            'backurl' => $this->scope->get_back_url()->out(false),
            'quiz' => $this->scope->quiz !== null,
            'intro' => $intro === '' ? '' : format_text($intro, FORMAT_MOODLE, ['context' => $this->scope->context]),
            'preview' => $this->scope->preview,
        ];
        if (!$this->open && $this->last) {
            return $data + ['result' => $this->export_result($this->last->plan)];
        }
        $plan = $this->open ? $this->open->plan : run::make_plan($this->scope, credit::get_open($USER->id, $this->scope));
        return $data + ['start' => $this->export_start($plan)];
    }

    /**
     * What is going to happen.
     *
     * @param plan $plan plan of the run
     * @return array
     */
    private function export_start(plan $plan): array {
        $all = $this->scope->get_answering();
        $answering = array_intersect($plan->get_skills(), $all);
        $known = array_diff($all, $answering);
        $possible = $this->scope->get_profile()->possible;
        $missing = $this->scope->get_without_sample();
        $facts = [];
        if ($plan->get('paged')) {
            $facts[] = get_string($plan->get('free') ? 'fact_free' : 'fact_onward', 'quizaccess_practice');
        }
        $facts[] = get_string($plan->get('seconds') ? 'fact_clock' : 'fact_noclock', 'quizaccess_practice');
        return [
            'continue' => $this->open !== null,
            'minutes' => $plan->get_minutes(),
            'skills' => array_map(fn($skill) => [
                'name' => techniques::get_label($skill),
                'possible' => in_array($skill, $possible, true),
            ], array_values($answering)),
            'known' => implode(', ', array_map([techniques::class, 'get_label'], $known)),
            'facts' => $facts,
            'missing' => $this->scope->preview && $missing
                ? implode(', ', array_map([techniques::class, 'get_label'], $missing)) : '',
        ];
    }

    /**
     * What was tried.
     *
     * @param plan $plan plan of the finished run
     * @return array
     */
    private function export_result(plan $plan): array {
        $skills = [];
        $open = 0;
        $trouble = false;
        foreach ($plan->get_skills() as $skill) {
            $done = $plan->is_done($skill);
            $open += (int) !$done;
            $trouble = $trouble || $plan->is_trouble($skill);
            $skills[] = [
                'name' => techniques::get_label($skill),
                'done' => $done,
                'trouble' => $plan->is_trouble($skill),
            ];
        }
        return [
            'skills' => $skills,
            'complete' => !$open,
            'tried' => count($skills) - $open,
            'total' => count($skills),
            'trouble' => $trouble,
        ];
    }
}
