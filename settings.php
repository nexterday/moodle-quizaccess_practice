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
 * Settings for the whole site.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $samples = html_writer::link(
        new moodle_url('/mod/quiz/accessrule/practice/samples.php'),
        get_string('samples_title', 'quizaccess_practice')
    );
    $settings->add(new admin_setting_heading('quizaccess_practice/samples', '', $samples));
    $presets = [];
    foreach (['off', 'offer', 'exam'] as $name) {
        $presets[$name] = new lang_string("preset_$name", 'quizaccess_practice');
    }
    $settings->add(new admin_setting_configselect(
        'quizaccess_practice/defaultpreset',
        new lang_string('defaultpreset', 'quizaccess_practice'),
        new lang_string('defaultpreset_desc', 'quizaccess_practice'),
        'off',
        $presets
    ));
    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_practice/lockpreset',
        new lang_string('lockpreset', 'quizaccess_practice'),
        new lang_string('lockpreset_desc', 'quizaccess_practice'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_practice/coursepage',
        new lang_string('coursepage', 'quizaccess_practice'),
        new lang_string('coursepage_desc', 'quizaccess_practice'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'quizaccess_practice/sitepage',
        new lang_string('sitepage', 'quizaccess_practice'),
        new lang_string('sitepage_desc', 'quizaccess_practice', $CFG->wwwroot . '/mod/quiz/accessrule/practice/practice.php'),
        0
    ));
    $settings->add(new admin_setting_configselect(
        'quizaccess_practice/keepdays',
        new lang_string('keepdays', 'quizaccess_practice'),
        new lang_string('keepdays_desc', 'quizaccess_practice'),
        1095,
        [
            365 => new lang_string('numyear', 'core', 1),
            730 => new lang_string('numyears', 'core', 2),
            1095 => new lang_string('numyears', 'core', 3),
            0 => new lang_string('keepdays_forever', 'quizaccess_practice'),
        ]
    ));
}
