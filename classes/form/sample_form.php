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
 * Form for choosing a sample question.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * One question out of the question banks.
 */
class sample_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['courseid' => PARAM_INT, 'skill' => PARAM_ALPHANUMEXT] as $name => $type) {
            $mform->addElement('hidden', $name, $this->_customdata[$name]);
            $mform->setType($name, $type);
        }
        $mform->addElement(
            'autocomplete',
            'questionid',
            get_string('question'),
            [0 => ''] + $this->_customdata['questions'],
            ['noselectionstring' => get_string('choosedots')]
        );
        $mform->addRule('questionid', null, 'required', null, 'client');
        $mform->addRule('questionid', null, 'nonzero', null, 'client');
        $mform->addHelpButton('questionid', 'samples_question', 'quizaccess_practice');
        $this->add_action_buttons(true, get_string('samples_use', 'quizaccess_practice'));
    }
}
