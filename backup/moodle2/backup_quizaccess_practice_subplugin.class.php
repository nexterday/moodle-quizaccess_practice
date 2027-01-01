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
 * Backup of the practice run of a quiz.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/backup_mod_quiz_access_subplugin.class.php');

/**
 * Saves the settings and, when the backup holds people, what they have tried and who was let through.
 *
 * The runs themselves are left out: they are over in minutes, and what counts afterwards is the list of techniques.
 */
class backup_quizaccess_practice_subplugin extends backup_mod_quiz_access_subplugin {
    /**
     * Describes the data of a quiz.
     *
     * @return backup_subplugin_element
     */
    protected function define_quiz_subplugin_structure() {
        parent::define_quiz_subplugin_structure();
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $settings = new backup_nested_element('quizaccess_practice_settings', null, ['preset', 'duty', 'reminders', 'config']);
        $skills = new backup_nested_element('quizaccess_practice_skills');
        $skill = new backup_nested_element('quizaccess_practice_skill', ['id'], [
            'userid', 'skill', 'timefirst', 'timelast', 'trouble', 'timetrouble',
        ]);
        $exempts = new backup_nested_element('quizaccess_practice_exempts');
        $exempt = new backup_nested_element('quizaccess_practice_exempt', ['id'], [
            'userid', 'groupid', 'reason', 'usermodified', 'timecreated',
        ]);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($settings);
        $wrapper->add_child($skills);
        $skills->add_child($skill);
        $wrapper->add_child($exempts);
        $exempts->add_child($exempt);

        $params = ['quizid' => backup::VAR_ACTIVITYID];
        $settings->set_source_table('quizaccess_practice', $params);
        if ($this->get_setting_value('userinfo')) {
            $skill->set_source_table('quizaccess_practice_skill', $params, 'id');
            $exempt->set_source_table('quizaccess_practice_exempt', $params, 'id');
            $skill->annotate_ids('user', 'userid');
            $exempt->annotate_ids('user', 'userid');
            $exempt->annotate_ids('user', 'usermodified');
            $exempt->annotate_ids('group', 'groupid');
        }
        return $subplugin;
    }
}
