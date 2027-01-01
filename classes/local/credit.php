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
 * What somebody has practised already, here or elsewhere.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * Finds the techniques that need not be practised again.
 */
final class credit {
    /** @var int how long a run counts when it counts for a year */
    private const YEAR = 365 * DAYSECS;

    /**
     * What is worth practising now.
     *
     * @param int $userid number of the person
     * @param scope $scope the quiz or the page
     * @return string[]|null techniques, or null for all of them
     */
    public static function get_open(int $userid, scope $scope): ?array {
        if ($scope->settings->get('length') === 'all' || $scope->preview) {
            return null;
        }
        $tried = self::get_tried($userid, $scope);
        $answering = array_diff($scope->get_answering(), $tried);
        $handling = array_diff($scope->get_profile()->get_handling(), $tried);
        // Every run ends by looking over the answers and handing in, so these two alone are no reason for a run.
        $ending = ['review', 'submit'];
        return $answering || array_diff($handling, $ending) ? [...$answering, ...$handling, ...$ending] : null;
    }

    /**
     * Techniques somebody has tried, as far as they count for a quiz or a page.
     *
     * A technique that did not work counts as well: the person knows about it, and staff do too.
     *
     * @param int $userid number of the person
     * @param scope $scope the quiz or the page
     * @return string[]
     */
    public static function get_tried(int $userid, scope $scope): array {
        global $DB;
        $params = ['userid' => $userid];
        $where = 'userid = :userid';
        switch ($scope->settings->get('validity')) {
            case settings::VALID_QUIZ:
                $where .= ' AND quizid = :quizid AND courseid = :courseid';
                $params += ['quizid' => $scope->get_quiz_id(), 'courseid' => $scope->get_course_id()];
                break;
            case settings::VALID_COURSE:
                $where .= ' AND courseid = :courseid';
                $params['courseid'] = $scope->get_course_id();
                break;
            default:
                $where .= ' AND (timelast > :since OR timetrouble > :since2)';
                $params['since'] = $params['since2'] = \core\di::get(\core\clock::class)->time() - self::YEAR;
        }
        return $DB->get_fieldset_sql("SELECT DISTINCT skill FROM {quizaccess_practice_skill} WHERE $where", $params);
    }
}
