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
 * Settings of the practice run of a quiz.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use stdClass;

/**
 * One checked set of settings. Everything that comes from a form, the database or a backup passes through from_array().
 */
final class settings {
    /** @var int version of the format of the JSON field */
    private const FORMAT = 1;

    /** @var string no practice run */
    public const OFF = 'off';

    /** @var string own values */
    public const CUSTOM = 'custom';

    /** @var string a finished run counts for this quiz only */
    public const VALID_QUIZ = 'quiz';

    /** @var string it counts for all quizzes of the course */
    public const VALID_COURSE = 'course';

    /** @var string it counts everywhere, for one year */
    public const VALID_YEAR = 'year';

    /** @var array values that hold unless a preset or a person says otherwise */
    public const DEFAULTS = [
        'duty' => 0,
        'reminders' => '',
        'techniques' => [],
        'length' => 'new',
        'clock' => 1,
        'coach' => 1,
        'showtypes' => 1,
        'validity' => self::VALID_COURSE,
        'intro' => '',
    ];

    /** @var array presets and what they change */
    public const PRESETS = [
        'offer' => [],
        'exam' => ['duty' => 1, 'reminders' => '7,2'],
    ];

    /** @var int earliest day of a reminder, counted back from the opening */
    public const MAX_DAY = 60;

    /** @var int longest text above the practice run */
    public const MAX_INTRO = 2000;

    /**
     * Creates the settings.
     *
     * @param string $preset name of the preset
     * @param array $values checked values with the keys of DEFAULTS
     */
    private function __construct(
        /** @var string name of the preset */
        public readonly string $preset,
        /** @var array checked values with the keys of DEFAULTS */
        private readonly array $values,
    ) {
    }

    /**
     * Settings of a preset.
     *
     * @param string $preset name of the preset
     * @return self
     */
    public static function from_preset(string $preset): self {
        $preset = isset(self::PRESETS[$preset]) ? $preset : 'offer';
        return new self($preset, self::PRESETS[$preset] + self::DEFAULTS);
    }

    /**
     * Settings from values that may be wrong. Each wrong value is replaced by its default.
     *
     * @param string $preset name of the preset
     * @param array $raw values
     * @return self
     */
    public static function from_array(string $preset, array $raw): self {
        if (isset(self::PRESETS[$preset])) {
            return self::from_preset($preset);
        }
        $values = self::DEFAULTS;
        foreach (['duty', 'clock', 'coach', 'showtypes'] as $name) {
            $values[$name] = (int) !empty($raw[$name] ?? $values[$name]);
        }
        $values['length'] = ($raw['length'] ?? '') === 'all' ? 'all' : 'new';
        $validity = $raw['validity'] ?? '';
        if (in_array($validity, [self::VALID_QUIZ, self::VALID_COURSE, self::VALID_YEAR], true)) {
            $values['validity'] = $validity;
        }
        $techniques = array_filter((array) ($raw['techniques'] ?? []), 'is_string');
        $values['techniques'] = array_values(array_intersect(techniques::ANSWERING, $techniques));
        $values['reminders'] = implode(',', self::read_days($raw['reminders'] ?? '') ?? []);
        $intro = is_string($raw['intro'] ?? null) ? trim($raw['intro']) : '';
        $values['intro'] = \core_text::substr($intro, 0, self::MAX_INTRO);
        return new self(self::CUSTOM, $values);
    }

    /**
     * Reads a list of days such as "7, 2".
     *
     * @param mixed $text what somebody typed
     * @return int[]|null days, the largest first, or null when the text is wrong
     */
    public static function read_days(mixed $text): ?array {
        $text = is_scalar($text) ? trim((string) $text) : '';
        if ($text === '') {
            return [];
        }
        if (!preg_match('/^\d{1,2}(\s*[,;]\s*\d{1,2}){0,4}$/', $text)) {
            return null;
        }
        $days = array_unique(array_map('intval', preg_split('/\s*[,;]\s*/', $text)));
        rsort($days);
        return end($days) >= 1 && $days[0] <= self::MAX_DAY ? $days : null;
    }

    /**
     * Settings of a quiz.
     *
     * @param int $quizid number of the quiz
     * @return self|null null when there is no practice run
     */
    public static function of_quiz(int $quizid): ?self {
        global $DB;
        $row = $DB->get_record('quizaccess_practice', ['quizid' => $quizid]);
        return $row ? self::from_row($row) : null;
    }

    /**
     * Settings from a row of the table.
     *
     * @param stdClass $row with the fields preset, duty, reminders and config
     * @return self
     */
    public static function from_row(stdClass $row): self {
        $config = json_decode((string) $row->config, true);
        $raw = ['duty' => $row->duty, 'reminders' => $row->reminders] + (is_array($config) ? $config : []);
        return self::from_array((string) $row->preset, $raw);
    }

    /**
     * Saves the settings for a quiz.
     *
     * @param int $quizid number of the quiz
     */
    public function save(int $quizid): void {
        global $DB, $USER;
        $config = array_diff_key($this->values, ['duty' => 1, 'reminders' => 1]);
        $row = (object) [
            'quizid' => $quizid,
            'preset' => $this->preset,
            'duty' => $this->values['duty'],
            'reminders' => $this->values['reminders'] === '' ? null : $this->values['reminders'],
            'config' => json_encode(['v' => self::FORMAT] + $config),
            'usermodified' => $USER->id,
            'timemodified' => time(),
        ];
        $row->id = $DB->get_field('quizaccess_practice', 'id', ['quizid' => $quizid]);
        if ($row->id) {
            $DB->update_record('quizaccess_practice', $row);
        } else {
            unset($row->id);
            $DB->insert_record('quizaccess_practice', $row);
        }
    }

    /**
     * Ends the practice run of a quiz. What people have tried stays, because it may count elsewhere.
     *
     * @param int $quizid number of the quiz
     */
    public static function switch_off(int $quizid): void {
        global $DB;
        $DB->delete_records('quizaccess_practice', ['quizid' => $quizid]);
    }

    /**
     * One value.
     *
     * @param string $name a key of DEFAULTS
     * @return mixed
     */
    public function get(string $name): mixed {
        return $this->values[$name];
    }

    /**
     * All values.
     *
     * @return array
     */
    public function to_array(): array {
        return $this->values;
    }

    /**
     * Days before the opening on which reminders are sent.
     *
     * @return int[] the largest first
     */
    public function get_days(): array {
        return self::read_days($this->values['reminders']) ?? [];
    }
}
