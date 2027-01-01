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
 * What a practice run belongs to.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use cm_info;
use context;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * A quiz, a course or the whole site, with the rights of the present person. Every page begins with one of the three
 * constructors, which log in and check the rights, so no page can forget it.
 */
final class scope {
    /** @var quiz_profile|null what is practised, read when it is needed */
    private ?quiz_profile $profile = null;

    /**
     * Creates a scope.
     *
     * @param context $context its context
     * @param stdClass $course its course
     * @param settings $settings settings of the practice run
     * @param bool $preview whether the present person is staff who only tries it
     * @param stdClass|null $quiz row of the quiz
     * @param cm_info|null $cm course module of the quiz
     */
    private function __construct(
        /** @var context its context */
        public readonly context $context,
        /** @var stdClass its course */
        public readonly stdClass $course,
        /** @var settings settings of the practice run */
        public readonly settings $settings,
        /** @var bool whether the present person is staff who only tries it */
        public readonly bool $preview,
        /** @var stdClass|null row of the quiz */
        public readonly ?stdClass $quiz = null,
        /** @var cm_info|null course module of the quiz */
        public readonly ?cm_info $cm = null,
    ) {
    }

    /**
     * Practice for a quiz.
     *
     * @param int $cmid course module of the quiz
     * @return self
     */
    public static function for_quiz(int $cmid): self {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
        require_login($course, false, $cm);
        $context = \context_module::instance($cm->id);
        $preview = has_capability('mod/quiz:preview', $context);
        if (!$preview) {
            require_capability('mod/quiz:attempt', $context);
        }
        $settings = settings::of_quiz($cm->instance);
        if (!$settings) {
            throw new moodle_exception('error_off', 'quizaccess_practice', new moodle_url('/mod/quiz/view.php', ['id' => $cm->id]));
        }
        $quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
        return new self($context, $course, $settings, $preview, $quiz, $cm);
    }

    /**
     * The same for somebody whose rights were checked before. Only for the quiz page and for tasks, not for own pages.
     *
     * @param stdClass $course the course
     * @param stdClass|cm_info $cm the course module
     * @param stdClass $quiz the quiz
     * @param settings $settings settings of the practice run
     * @param bool $preview whether the person only tries it
     * @return self
     */
    public static function of_quiz(stdClass $course, $cm, stdClass $quiz, settings $settings, bool $preview): self {
        $context = \context_module::instance($cm->id);
        return new self($context, $course, $settings, $preview, $quiz, cm_info::create($cm));
    }

    /**
     * Practice in a course, without a quiz.
     *
     * @param int $courseid number of the course
     * @return self
     */
    public static function for_course(int $courseid): self {
        $course = get_course($courseid);
        if ((int) $course->id === (int) SITEID) {
            return self::for_site();
        }
        require_login($course);
        self::refuse_guests();
        if (!get_config('quizaccess_practice', 'coursepage')) {
            $url = new moodle_url('/course/view.php', ['id' => $course->id]);
            throw new moodle_exception('error_pageoff', 'quizaccess_practice', $url);
        }
        $context = \context_course::instance($course->id);
        return new self($context, $course, settings::from_preset('offer'), !is_enrolled($context));
    }

    /**
     * Practice for everybody who has an account.
     *
     * @return self
     */
    public static function for_site(): self {
        require_login(null, false);
        self::refuse_guests();
        if (!get_config('quizaccess_practice', 'sitepage')) {
            throw new moodle_exception('error_pageoff', 'quizaccess_practice', new moodle_url('/my/'));
        }
        return new self(\context_system::instance(), get_site(), settings::from_preset('offer'), false);
    }

    /**
     * The scope of a run that exists.
     *
     * @param stdClass $row row of the run
     * @return self
     */
    public static function for_run(stdClass $row): self {
        if ($row->quizid) {
            return self::for_quiz(get_coursemodule_from_instance('quiz', $row->quizid, 0, false, MUST_EXIST)->id);
        }
        return $row->courseid ? self::for_course((int) $row->courseid) : self::for_site();
    }

    /**
     * Guests share one account, so they would see the runs of each other.
     */
    private static function refuse_guests(): void {
        if (isguestuser()) {
            throw new moodle_exception('noguest');
        }
    }

    /**
     * Number of the quiz.
     *
     * @return int 0 without a quiz
     */
    public function get_quiz_id(): int {
        return (int) ($this->quiz->id ?? 0);
    }

    /**
     * Number of the course.
     *
     * @return int 0 for the page of the site
     */
    public function get_course_id(): int {
        return (int) $this->course->id === (int) SITEID && !$this->quiz ? 0 : (int) $this->course->id;
    }

    /**
     * What is practised here.
     *
     * @return quiz_profile
     */
    public function get_profile(): quiz_profile {
        if (!$this->profile) {
            $all = new quiz_profile(techniques::ANSWERING, [], timelimit: HOURSECS);
            if (!$this->quiz) {
                return $this->profile = $all;
            }
            $profile = quiz_reader::read($this->quiz, $this->context);
            $chosen = $this->settings->get('techniques');
            if (!$this->settings->get('showtypes')) {
                // The list would tell what comes up. Practising everything tells nothing.
                $profile = $profile->with_techniques(techniques::ANSWERING, []);
            } else if ($chosen) {
                $keep = fn(array $skills) => array_values(array_filter(
                    $skills,
                    fn($skill) => in_array($skill, $chosen, true) || str_starts_with($skill, techniques::OTHER)
                ));
                $profile = $profile->with_techniques($keep($profile->certain), $keep($profile->possible));
            }
            $this->profile = $profile;
        }
        return $this->profile;
    }

    /**
     * Techniques that can be practised here. Question types without a sample are left out.
     *
     * @return string[]
     */
    public function get_answering(): array {
        return array_values(array_filter(
            $this->get_profile()->get_answering(),
            fn($skill) => sample_library::has_sample($skill, $this->get_course_id())
        ));
    }

    /**
     * Question types of the quiz that nobody has a sample for.
     *
     * @return string[]
     */
    public function get_without_sample(): array {
        return array_values(array_diff($this->get_profile()->get_answering(), $this->get_answering()));
    }

    /**
     * How much longer or shorter than others the present person may work, for example 1.25 with a quarter more time.
     *
     * @return float 1 for no difference, 0 when this person has no time limit
     */
    public function get_time_factor(): float {
        global $USER;
        if (!$this->quiz || !$this->quiz->timelimit) {
            return 1.0;
        }
        $own = \mod_quiz\quiz_settings::create($this->quiz->id, $USER->id)->get_quiz()->timelimit;
        return $own / $this->quiz->timelimit;
    }

    /**
     * Address of the start page.
     *
     * @return moodle_url
     */
    public function get_url(): moodle_url {
        $params = match (true) {
            $this->cm !== null => ['cmid' => $this->cm->id],
            $this->get_course_id() > 0 => ['courseid' => $this->course->id],
            default => [],
        };
        return new moodle_url('/mod/quiz/accessrule/practice/practice.php', $params);
    }

    /**
     * Address to return to.
     *
     * @return moodle_url
     */
    public function get_back_url(): moodle_url {
        return match (true) {
            $this->cm !== null => new moodle_url('/mod/quiz/view.php', ['id' => $this->cm->id]),
            $this->get_course_id() > 0 => new moodle_url('/course/view.php', ['id' => $this->course->id]),
            default => new moodle_url('/my/'),
        };
    }

    /**
     * Prepares the page, the same way the quiz does for an attempt.
     *
     * @param moodle_url $url address of the page
     * @param string $name last part of the page type
     */
    public function set_up_page(moodle_url $url, string $name): void {
        global $PAGE;
        $PAGE->set_url($url);
        if (!$this->cm && !$this->get_course_id()) {
            $PAGE->set_context($this->context);
        }
        // The page type gives the body the class of the quiz, and with it the styles of its navigation and clock.
        $PAGE->set_pagetype("mod-quiz-accessrule-practice-$name");
        $PAGE->set_pagelayout('incourse');
        $PAGE->add_body_class('limitedwidth');
        $place = format_string($this->cm ? $this->cm->name : $this->course->shortname);
        $PAGE->set_title(get_string('pluginname', 'quizaccess_practice') . ': ' . $place);
        $PAGE->set_heading(format_string($this->course->fullname));
        $PAGE->activityheader->disable();
        $PAGE->navbar->add(get_string('pluginname', 'quizaccess_practice'), $this->get_url());
    }
}
