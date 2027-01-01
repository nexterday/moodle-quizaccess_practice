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
 * The part of the quiz form about the practice run.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use context;
use mod_quiz_mod_form;
use MoodleQuickForm;
use stdClass;

/**
 * Fields in the settings of a quiz. One list is enough for most quizzes, the rest shows up with "Own settings".
 */
final class settings_form {
    /** @var string[] fields for own settings */
    private const FIELDS = [
        'duty', 'length', 'validity', 'techniques', 'reminders', 'clock', 'coach', 'showtypes', 'intro',
    ];

    /**
     * Whether the present person may change the practice run of a quiz.
     *
     * @param context $context context of the quiz, or of the course for a new one
     * @return bool
     */
    public static function can_manage(context $context): bool {
        return has_capability('quizaccess/practice:manage', $context)
            && !get_config('quizaccess_practice', 'lockpreset');
    }

    /**
     * Preset of new quizzes.
     *
     * @return string
     */
    public static function get_default(): string {
        $preset = (string) get_config('quizaccess_practice', 'defaultpreset');
        return isset(settings::PRESETS[$preset]) ? $preset : settings::OFF;
    }

    /**
     * Adds the fields.
     *
     * @param mod_quiz_mod_form $quizform the form
     * @param MoodleQuickForm $mform its fields
     */
    public static function add_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform): void {
        if (!self::can_manage($quizform->get_context())) {
            return;
        }
        $component = 'quizaccess_practice';
        $quizid = (int) $quizform->get_instance();
        $current = $quizid ? settings::of_quiz($quizid) : null;
        $preset = $current->preset ?? ($quizid ? settings::OFF : self::get_default());
        $presets = [];
        foreach ([settings::OFF, 'offer', 'exam', settings::CUSTOM] as $name) {
            $presets[$name] = get_string("preset_$name", $component);
        }
        $mform->addElement('select', 'practice_preset', get_string('pluginname', $component), $presets);
        $mform->addHelpButton('practice_preset', 'preset', $component);
        $mform->setDefault('practice_preset', $preset);

        $yesno = fn(string $name) => $mform->addElement('selectyesno', "practice_$name", get_string("set_$name", $component));
        $yesno('duty');
        $mform->addElement('select', 'practice_length', get_string('set_length', $component), [
            'new' => get_string('length_new', $component),
            'all' => get_string('length_all', $component),
        ]);
        $mform->addElement('select', 'practice_validity', get_string('set_validity', $component), [
            settings::VALID_QUIZ => get_string('validity_quiz', $component),
            settings::VALID_COURSE => get_string('validity_course', $component),
            settings::VALID_YEAR => get_string('validity_year', $component),
        ]);
        $names = [];
        foreach (techniques::ANSWERING as $skill) {
            $names[$skill] = techniques::get_label($skill);
        }
        $mform->addElement('autocomplete', 'practice_techniques', get_string('set_techniques', $component), $names, [
            'multiple' => true,
            'noselectionstring' => get_string('techniques_all', $component),
        ]);
        $mform->addElement('text', 'practice_reminders', get_string('set_reminders', $component), ['size' => 10]);
        $mform->setType('practice_reminders', PARAM_TEXT);
        $yesno('clock');
        $yesno('coach');
        $yesno('showtypes');
        $mform->addElement('textarea', 'practice_intro', get_string('set_intro', $component), ['rows' => 3, 'cols' => 60]);
        $mform->setType('practice_intro', PARAM_RAW);

        $values = $current ? $current->to_array() : settings::DEFAULTS;
        foreach (self::FIELDS as $name) {
            $mform->setDefault("practice_$name", $values[$name]);
            $mform->hideIf("practice_$name", 'practice_preset', 'neq', settings::CUSTOM);
        }
        foreach (['duty', 'validity', 'reminders', 'showtypes', 'intro'] as $name) {
            $mform->addHelpButton("practice_$name", "set_$name", $component);
        }
    }

    /**
     * Checks the fields.
     *
     * @param array $errors errors found so far
     * @param array $data values of the form
     * @return array errors by name of the field
     */
    public static function validate(array $errors, array $data): array {
        if (($data['practice_preset'] ?? '') !== settings::CUSTOM) {
            return $errors;
        }
        if (settings::read_days($data['practice_reminders'] ?? '') === null) {
            $errors['practice_reminders'] = get_string('error_reminders', 'quizaccess_practice', settings::MAX_DAY);
        }
        if (\core_text::strlen($data['practice_intro'] ?? '') > settings::MAX_INTRO) {
            $errors['practice_intro'] = get_string('maximumchars', '', settings::MAX_INTRO);
        }
        return $errors;
    }

    /**
     * Saves the fields.
     *
     * @param stdClass $quiz the quiz with the values of the form
     */
    public static function save(stdClass $quiz): void {
        $cmid = $quiz->coursemodule ?? get_coursemodule_from_instance('quiz', $quiz->id, 0, false, MUST_EXIST)->id;
        $context = \context_module::instance($cmid);
        if (!isset($quiz->practice_preset) || !self::can_manage($context)) {
            // Somebody without the right, or a quiz made by a script. A new quiz gets what the site wants.
            if (empty($quiz->instance) && self::get_default() !== settings::OFF) {
                settings::from_preset(self::get_default())->save($quiz->id);
            }
            return;
        }
        if ($quiz->practice_preset === settings::OFF) {
            settings::switch_off($quiz->id);
            return;
        }
        $raw = [];
        foreach (self::FIELDS as $name) {
            if (isset($quiz->{"practice_$name"})) {
                $raw[$name] = $quiz->{"practice_$name"};
            }
        }
        settings::from_array((string) $quiz->practice_preset, $raw)->save($quiz->id);
    }
}
