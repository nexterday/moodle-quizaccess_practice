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
 * Restore of the practice run of a quiz.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_practice\local\exemptions;
use quizaccess_practice\local\settings;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Reads settings and data of people. A backup is a file that anybody may have edited, so every value is checked.
 */
class restore_quizaccess_practice_subplugin extends restore_mod_quiz_access_subplugin {
    /**
     * Names the parts to read.
     *
     * @return restore_path_element[]
     */
    protected function define_quiz_subplugin_structure() {
        $paths = [];
        $parts = [
            'quizaccess_practice_settings' => '/quizaccess_practice_settings',
            'quizaccess_practice_skill' => '/quizaccess_practice_skills/quizaccess_practice_skill',
            'quizaccess_practice_exempt' => '/quizaccess_practice_exempts/quizaccess_practice_exempt',
        ];
        foreach ($parts as $name => $path) {
            $paths[] = new restore_path_element($name, $this->get_pathfor($path));
        }
        return $paths;
    }

    /**
     * Restores the settings. Unknown and wrong values become defaults.
     *
     * @param array|stdClass $data the values of the file
     */
    public function process_quizaccess_practice_settings($data) {
        $data = (object) ((array) $data + ['preset' => '', 'duty' => 0, 'reminders' => '', 'config' => '']);
        settings::from_row($data)->save($this->get_new_parentid('quiz'));
    }

    /**
     * Restores what somebody has tried.
     *
     * @param array|stdClass $data the values of the file
     */
    public function process_quizaccess_practice_skill($data) {
        global $DB;
        $data = (object) $data;
        $userid = (int) $this->get_mappingid('user', $data->userid);
        if (!$userid || !preg_match('/^[a-z][a-z0-9_]{0,59}$/', (string) $data->skill)) {
            return;
        }
        $key = [
            'userid' => $userid,
            'quizid' => $this->get_new_parentid('quiz'),
            'courseid' => $this->task->get_courseid(),
            'skill' => $data->skill,
        ];
        if (!$DB->record_exists('quizaccess_practice_skill', $key)) {
            $DB->insert_record('quizaccess_practice_skill', (object) ($key + [
                'timefirst' => self::read_time($data->timefirst),
                'timelast' => self::read_time($data->timelast),
                'trouble' => max(0, min(99, (int) $data->trouble)),
                'timetrouble' => self::read_time($data->timetrouble),
            ]));
        }
    }

    /**
     * Restores who was let through.
     *
     * @param array|stdClass $data the values of the file
     */
    public function process_quizaccess_practice_exempt($data) {
        global $DB;
        $data = (object) $data;
        $groupid = $data->groupid ? (int) $this->get_mappingid('group', $data->groupid) : 0;
        $userid = $data->groupid ? 0 : (int) $this->get_mappingid('user', $data->userid);
        $key = ['quizid' => $this->get_new_parentid('quiz'), 'userid' => $userid, 'groupid' => $groupid];
        if ((!$userid && !$groupid) || $DB->record_exists('quizaccess_practice_exempt', $key)) {
            return;
        }
        $id = $DB->insert_record('quizaccess_practice_exempt', (object) ($key + [
            'reason' => \core_text::substr(clean_param((string) $data->reason, PARAM_TEXT), 0, exemptions::MAX_REASON),
            'usermodified' => (int) $this->get_mappingid('user', $data->usermodified),
            'timecreated' => self::read_time($data->timecreated) ?? time(),
        ]));
        $this->set_mapping('quizaccess_practice_exempt', $data->id, $id);
    }

    /**
     * A moment in the past.
     *
     * @param mixed $value value of the file
     * @return int|null null for none
     */
    private static function read_time($value): ?int {
        return (int) $value > 0 ? min((int) $value, time()) : null;
    }
}
