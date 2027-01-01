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
 * Source for own reports about practice runs.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\reportbuilder\datasource;

use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\entities\user;
use quizaccess_practice\reportbuilder\local\entities\practice as practice_entity;

/**
 * Who has tried which technique, in which course.
 */
class practice extends datasource {
    /**
     * Name of the source.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('pluginname', 'quizaccess_practice');
    }

    /**
     * Connects the tables.
     */
    protected function initialise(): void {
        $practice = new practice_entity();
        $p = $practice->get_table_alias('quizaccess_practice_skill');
        $this->set_main_table('quizaccess_practice_skill', $p);
        $this->add_entity($practice);
        $user = new user();
        $u = $user->get_table_alias('user');
        $this->add_entity($user->add_join("JOIN {user} $u ON $u.id = $p.userid AND $u.deleted = 0"));
        $course = new course();
        $c = $course->get_table_alias('course');
        $this->add_entity($course->add_join("LEFT JOIN {course} $c ON $c.id = $p.courseid"));
        $this->add_all_from_entities();
    }

    /**
     * Columns of a new report.
     *
     * @return string[]
     */
    public function get_default_columns(): array {
        return ['user:fullname', 'course:fullname', 'practice:skill', 'practice:timelast', 'practice:trouble'];
    }

    /**
     * Filters of a new report.
     *
     * @return string[]
     */
    public function get_default_filters(): array {
        return ['user:fullname', 'practice:skill'];
    }

    /**
     * Conditions of a new report.
     *
     * @return string[]
     */
    public function get_default_conditions(): array {
        return ['practice:timelast'];
    }
}
