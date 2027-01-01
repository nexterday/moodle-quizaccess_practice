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
 * Texts and pictures of the sample questions.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use quizaccess_practice\hook\collect_samples;

/**
 * Reads the samples in the folder "samples" and fills in the texts of a language.
 *
 * A sample is a file in Moodle XML. {{name}} stands for the language string "sample_<skill>_name", and {{file:name.png}} for
 * a picture in samples/images.
 */
final class sample_source {
    /**
     * Techniques that have a sample in this package.
     *
     * @return string[]
     */
    public static function get_skills(): array {
        $skills = [];
        // Not glob(), which finds nothing when Moodle runs from an archive.
        foreach (scandir(self::get_folder()) as $name) {
            if (str_ends_with($name, '.xml')) {
                $skills[] = substr($name, 0, -4);
            }
        }
        return $skills;
    }

    /**
     * What another plugin brings for its question type.
     *
     * @param string $skill name of the technique
     * @param string $lang language of the texts
     * @return array|null with the keys xml and task
     */
    public static function get_foreign(string $skill, string $lang): ?array {
        if (!str_starts_with($skill, techniques::OTHER)) {
            return null;
        }
        $hook = new collect_samples($lang);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get(substr($skill, strlen(techniques::OTHER)));
    }

    /**
     * The question of a technique in Moodle XML.
     *
     * @param string $skill name of the technique
     * @param string $lang language of the texts
     * @return string|null null when there is no sample
     */
    public static function get_xml(string $skill, string $lang): ?string {
        if (!in_array($skill, self::get_skills(), true)) {
            return self::get_foreign($skill, $lang)['xml'] ?? null;
        }
        $manager = get_string_manager();
        return preg_replace_callback('/\{\{(file:)?([a-z0-9_.]+)\}\}/', function (array $match) use ($skill, $lang, $manager) {
            if ($match[1] !== '') {
                return base64_encode(file_get_contents(self::get_folder() . '/images/' . basename($match[2])));
            }
            $text = $manager->get_string("sample_{$skill}_$match[2]", 'quizaccess_practice', null, $lang);
            return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        }, file_get_contents(self::get_folder() . "/$skill.xml"));
    }

    /**
     * Folder of the samples.
     *
     * @return string
     */
    private static function get_folder(): string {
        return dirname(__DIR__, 2) . '/samples';
    }
}
