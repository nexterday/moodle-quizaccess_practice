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
 * Form for letting somebody through.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\form;

use quizaccess_practice\local\exemptions;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * A reason, and a group if it is not about one person.
 */
class exempt_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $data = $this->_customdata;
        $mform->addElement('hidden', 'cmid', $data['cmid']);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('hidden', 'userid', $data['userid']);
        $mform->setType('userid', PARAM_INT);
        if ($data['userid']) {
            $mform->addElement('static', 'person', get_string('fullnameuser'), s($data['name']));
        } else {
            $mform->addElement('select', 'groupid', get_string('group'), $data['groups']);
        }
        $mform->addElement('textarea', 'reason', get_string('exempt_reason', 'quizaccess_practice'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addRule('reason', get_string('maximumchars', '', exemptions::MAX_REASON), 'maxlength', exemptions::MAX_REASON);
        $mform->addHelpButton('reason', 'exempt_reason', 'quizaccess_practice');
        $this->add_action_buttons(true, get_string('exempt', 'quizaccess_practice'));
    }
}
