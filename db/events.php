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
 * Events this plugin listens to.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
$names = [
    'slot_created', 'slot_deleted', 'slot_version_updated', 'slot_filtercondition_updated', 'slot_moved',
    'page_break_created', 'page_break_deleted', 'quiz_repaginated',
];
foreach ($names as $name) {
    $observers[] = [
        'eventname' => "\\mod_quiz\\event\\$name",
        'callback' => '\quizaccess_practice\observer::slots_changed',
    ];
}
$names = [
    'course_deleted' => 'course_deleted',
    'course_reset_ended' => 'course_reset',
    'user_deleted' => 'user_deleted',
    'group_deleted' => 'group_deleted',
];
foreach ($names as $name => $method) {
    $observers[] = [
        'eventname' => "\\core\\event\\$name",
        'callback' => "\\quizaccess_practice\\observer::$method",
    ];
}
