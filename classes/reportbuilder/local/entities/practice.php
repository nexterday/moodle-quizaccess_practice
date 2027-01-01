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
 * Practised techniques for own reports.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use quizaccess_practice\local\techniques;

/**
 * One technique that one person has tried.
 */
class practice extends base {
    /**
     * Tables of this entity.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return ['quizaccess_practice_skill'];
    }

    /**
     * Title of this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('pluginname', 'quizaccess_practice');
    }

    /**
     * Adds columns and filters.
     *
     * @return base
     */
    public function initialise(): base {
        $alias = $this->get_table_alias('quizaccess_practice_skill');
        $name = $this->get_entity_name();
        $text = fn(string $key) => new lang_string($key, 'quizaccess_practice');
        $this->add_column((new column('skill', $text('report_skill'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("$alias.skill")
            ->set_is_sortable(true)
            ->add_callback(fn(?string $skill): string => $skill ? s(techniques::get_label($skill)) : ''));
        foreach (['timefirst' => 'report_first', 'timelast' => 'report_time'] as $field => $title) {
            $this->add_column((new column($field, $text($title), $name))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_TIMESTAMP)
                ->add_field("$alias.$field")
                ->set_is_sortable(true)
                ->add_callback([format::class, 'userdate']));
        }
        $this->add_column((new column('trouble', $text('report_troublecount'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("$alias.trouble")
            ->set_is_sortable(true));
        $names = [];
        foreach ([...techniques::ANSWERING, ...techniques::HANDLING] as $skill) {
            $names[$skill] = techniques::get_label($skill);
        }
        $filters = [
            (new filter(select::class, 'skill', $text('report_skill'), $name, "$alias.skill"))->set_options($names),
            new filter(date::class, 'timelast', $text('report_time'), $name, "$alias.timelast"),
            new filter(number::class, 'trouble', $text('report_troublecount'), $name, "$alias.trouble"),
        ];
        foreach ($filters as $filter) {
            $filter->add_joins($this->get_joins());
            $this->add_filter($filter)->add_condition($filter);
        }
        return $this;
    }
}
