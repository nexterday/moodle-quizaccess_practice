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
 * The quiz access rule.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_practice\local\gate;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\settings_form;

/**
 * Connects the practice run with a quiz.
 */
class quizaccess_practice extends access_rule_base {
    /** @var gate says whether the first attempt has to wait */
    private gate $gate;

    /** @var bool|null answer of the gate, asked only once for each page */
    private ?bool $closed = null;

    /**
     * Creates the rule.
     *
     * @param quiz_settings $quizobj the quiz
     * @param int $timenow present time
     * @param settings $settings settings of the practice run
     */
    public function __construct($quizobj, $timenow, settings $settings) {
        global $USER;
        parent::__construct($quizobj, $timenow);
        $this->gate = new gate($quizobj, $settings, (int) $USER->id);
    }

    /**
     * Says whether this rule has anything to do for a quiz.
     *
     * @param quiz_settings $quizobj the quiz
     * @param int $timenow present time
     * @param bool $canignoretimelimits whether the person may ignore time limits
     * @return self|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $quiz = $quizobj->get_quiz();
        if (empty($quiz->practicerow_preset)) {
            return null;
        }
        $settings = settings::from_row((object) [
            'preset' => $quiz->practicerow_preset,
            'duty' => $quiz->practicerow_duty,
            'reminders' => $quiz->practicerow_reminders,
            'config' => $quiz->practicerow_config,
        ]);
        $rule = new self($quizobj, $timenow, $settings);
        // The app refuses every quiz with a rule it does not know. So it only meets this one while it has something to say.
        return WS_SERVER && !$rule->is_closed() ? null : $rule;
    }

    /**
     * Asks the gate, once.
     *
     * @return bool
     */
    private function is_closed(): bool {
        return $this->closed ??= $this->gate->is_closed();
    }

    /**
     * The card with the way to the practice run.
     *
     * @return string
     */
    private function render_card(): string {
        global $OUTPUT;
        $staff = $this->quizobj->is_preview_user();
        try {
            $done = !$staff && !$this->gate->get_missing();
        } catch (\Throwable) {
            $done = false;
        }
        $cmid = $this->quizobj->get_cmid();
        $url = new moodle_url('/mod/quiz/accessrule/practice/practice.php', ['cmid' => $cmid]);
        $report = new moodle_url('/mod/quiz/accessrule/practice/report.php', ['cmid' => $cmid]);
        $mayview = has_capability('quizaccess/practice:viewreport', $this->quizobj->get_context());
        return $OUTPUT->render_from_template('quizaccess_practice/card', [
            'url' => $url->out(false),
            'closed' => $this->is_closed(),
            'done' => $done,
            'staff' => $staff,
            'reporturl' => $mayview ? $report->out(false) : '',
        ]);
    }

    /**
     * What the page of the quiz says about this rule.
     *
     * @return string
     */
    public function description() {
        global $USER;
        $context = $this->quizobj->get_context();
        if (isguestuser() || !isloggedin() || !has_any_capability(['mod/quiz:attempt', 'mod/quiz:preview'], $context, $USER)) {
            return '';
        }
        return $this->render_card();
    }

    /**
     * Keeps a first attempt from being started, also in the app.
     *
     * @param int $numprevattempts number of attempts so far
     * @param stdClass|false $lastattempt the last attempt
     * @return string|false reason, or false when nothing speaks against it
     */
    public function prevent_new_attempt($numprevattempts, $lastattempt) {
        return $this->is_closed() ? get_string(WS_SERVER ? 'gate_closed_app' : 'gate_closed', 'quizaccess_practice') : false;
    }

    /**
     * The app shows this text, while it cannot show a text from the start form. It never concerns a running attempt,
     * because the gate is open for everybody who has begun.
     *
     * @return string|false reason, or false when nothing speaks against it
     */
    public function prevent_access() {
        return WS_SERVER && $this->is_closed() ? get_string('gate_closed_app', 'quizaccess_practice') : false;
    }

    /**
     * Attempts that Moodle has prepared are started without asking prevent_new_attempt(), so the start form asks.
     *
     * @param int|null $attemptid number of the attempt
     * @return bool
     */
    public function is_preflight_check_required($attemptid) {
        global $DB;
        if (!$this->is_closed()) {
            return false;
        }
        return !$attemptid || $DB->get_field('quiz_attempts', 'state', ['id' => $attemptid]) === quiz_attempt::NOT_STARTED;
    }

    /**
     * Shows the card in the start form.
     *
     * @param preflight_check_form $quizform the form
     * @param MoodleQuickForm $mform its fields
     * @param int|null $attemptid number of the attempt
     */
    public function add_preflight_check_form_fields(preflight_check_form $quizform, MoodleQuickForm $mform, $attemptid) {
        $mform->addElement('header', 'practiceheader', get_string('pluginname', 'quizaccess_practice'));
        $mform->addElement('static', 'practice_gate', '', $this->render_card());
    }

    /**
     * Refuses the start until the practice run is done.
     *
     * @param array $data values of the form
     * @param array $files files of the form
     * @param array $errors errors found so far
     * @param int|null $attemptid number of the attempt
     * @return array errors by name of the field
     */
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        if ($this->is_closed()) {
            $errors['practice_gate'] = get_string('gate_closed', 'quizaccess_practice');
        }
        return $errors;
    }

    /**
     * Adds the settings to the form of the quiz.
     *
     * @param mod_quiz_mod_form $quizform the form
     * @param MoodleQuickForm $mform its fields
     */
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        settings_form::add_fields($quizform, $mform);
    }

    /**
     * Checks the settings.
     *
     * @param array $errors errors found so far
     * @param array $data values of the form
     * @param array $files files of the form
     * @param mod_quiz_mod_form $quizform the form
     * @return array errors by name of the field
     */
    public static function validate_settings_form_fields(array $errors, array $data, $files, mod_quiz_mod_form $quizform) {
        return settings_form::validate($errors, $data);
    }

    /**
     * Saves the settings.
     *
     * @param stdClass $quiz the quiz with the values of the form
     */
    public static function save_settings($quiz) {
        settings_form::save($quiz);
    }

    /**
     * Deletes everything about a quiz.
     *
     * @param stdClass $quiz the quiz
     */
    public static function delete_settings($quiz) {
        \quizaccess_practice\local\cleaner::delete_quiz((int) $quiz->id);
    }

    /**
     * Reads the settings together with the quiz, so that no page needs a query of its own.
     *
     * @param int $quizid number of the quiz
     * @return array fields, joins and values
     */
    public static function get_settings_sql($quizid) {
        return [
            'practicerow.preset AS practicerow_preset, practicerow.duty AS practicerow_duty, '
                . 'practicerow.reminders AS practicerow_reminders, practicerow.config AS practicerow_config',
            'LEFT JOIN {quizaccess_practice} practicerow ON practicerow.quizid = quiz.id',
            [],
        ];
    }
}
