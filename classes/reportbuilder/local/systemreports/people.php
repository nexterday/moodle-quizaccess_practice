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
 * Table of the staff page.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\reportbuilder\local\systemreports;

use context_module;
use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\filters\boolean_select;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\action;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use core_reportbuilder\system_report;
use lang_string;
use moodle_url;
use pix_icon;
use quizaccess_practice\local\access;
use quizaccess_practice\local\credit;
use quizaccess_practice\local\figures;
use quizaccess_practice\local\settings;
use quizaccess_practice\local\techniques;
use stdClass;

/**
 * Who has practised for a quiz.
 */
class people extends system_report {
    /**
     * Whether the present person may see the table. Asked again for each page, filter and download.
     *
     * @return bool
     */
    protected function can_view(): bool {
        return $this->get_context()->contextlevel == CONTEXT_MODULE
            && has_capability('quizaccess/practice:viewreport', $this->get_context());
    }

    /**
     * Columns, filters and values.
     */
    protected function initialise(): void {
        $context = $this->get_context();
        [, $cm] = get_course_and_cm_from_cmid($context->instanceid, 'quiz');
        $settings = settings::of_quiz($cm->instance) ?? settings::from_preset('offer');
        $groupid = $this->get_parameter('groupid', 0, PARAM_INT);
        $figures = new figures($cm, $settings, $groupid);

        $user = new user();
        $u = $user->get_table_alias('user');
        $this->set_main_table('user', $u);
        $this->add_entity($user);
        $this->annotate_entity('practice', new lang_string('pluginname', 'quizaccess_practice'));

        [$students, $params] = self::rename(access::get_students_sql($cm, $groupid));
        $this->add_base_condition_sql("$u.id IN ($students)", $params);
        [$tried, $params] = self::rename($figures->get_tried_sql());
        $this->add_join("LEFT JOIN ($tried) pt ON pt.userid = $u.id");
        $this->add_base_condition_sql('1 = 1', $params);
        [$exempt, $params] = self::rename($figures->get_exempt_sql());
        $this->add_join("LEFT JOIN ($exempt) pe ON pe.userid = $u.id");
        $this->add_base_condition_sql('2 = 2', $params);

        $needed = count($figures->get_needed());
        $state = "CASE WHEN COALESCE(pt.tried, 0) >= $needed THEN 'ready' WHEN pe.userid IS NOT NULL THEN 'exempt'
                       WHEN COALESCE(pt.tried, 0) > 0 THEN 'part' ELSE 'none' END";
        $this->add_people($user, $context);
        $this->add_state($state, $needed);
        $this->add_trouble($settings, (int) $cm->course, (int) $cm->instance, $u);
        if (has_capability('quizaccess/practice:exempt', $context)) {
            $url = new moodle_url('/mod/quiz/accessrule/practice/exempt.php', ['cmid' => $cm->id, 'userid' => ':id']);
            $text = new lang_string('exempt', 'quizaccess_practice');
            $this->add_base_fields("$u.id, $state AS practicestate");
            $this->add_action((new action($url, new pix_icon('t/unlock', ''), [], false, $text))
                ->add_callback(fn(stdClass $row): bool => in_array($row->practicestate, ['none', 'part'], true)));
        }
        $this->set_initial_sort_column('user:fullnamewithlink', SORT_ASC);
        $this->set_downloadable(true, get_string('report_title', 'quizaccess_practice'));
    }

    /**
     * Gives the values of a query the kind of names that the report builder accepts.
     *
     * @param array $query query and its values
     * @return array the same with other names
     */
    private static function rename(array $query): array {
        [$sql, $params] = $query;
        $names = [];
        $values = [];
        foreach ($params as $name => $value) {
            $names[$name] = database::generate_param_name();
            $values[$names[$name]] = $value;
        }
        return [preg_replace_callback('/(?<!:):(\w+)/', fn($match) => ':' . $names[$match[1]], $sql), $values];
    }

    /**
     * Name and the fields that identify people on this site.
     *
     * @param user $user people
     * @param context_module $context the quiz
     */
    private function add_people(user $user, context_module $context): void {
        $this->add_column_from_entity('user:fullnamewithlink');
        foreach ($user->get_identity_columns($context) as $column) {
            $this->add_column($column);
        }
        $this->add_filter_from_entity('user:fullname');
    }

    /**
     * How far somebody is.
     *
     * @param string $state expression for the state
     * @param int $needed number of techniques that are needed
     */
    private function add_state(string $state, int $needed): void {
        $title = new lang_string('report_state', 'quizaccess_practice');
        $names = [];
        foreach (['ready', 'part', 'none', 'exempt'] as $name) {
            $names[$name] = get_string("report_$name", 'quizaccess_practice');
        }
        $this->add_column((new column('state', $title, 'practice'))
            ->set_type(column::TYPE_TEXT)
            ->add_field($state, 'practicestate')
            ->add_field('COALESCE(pt.tried, 0)', 'practicetried')
            ->set_is_sortable(true)
            ->add_callback(fn(?string $value, stdClass $row): string => $value === 'part'
                ? get_string('report_part_of', 'quizaccess_practice', ['tried' => $row->practicetried, 'total' => $needed])
                : $names[$value] ?? ''));
        $this->add_column((new column('lasttime', new lang_string('report_time', 'quizaccess_practice'), 'practice'))
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field('pt.lasttime')
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedatetimeshort', 'core_langconfig')));
        $this->add_filter((new filter(select::class, 'state', $title, 'practice', $state))->set_options($names));
    }

    /**
     * What did not work.
     *
     * @param settings $settings settings of the practice run
     * @param int $courseid number of the course
     * @param int $quizid number of the quiz
     * @param string $u name of the table of people
     */
    private function add_trouble(settings $settings, int $courseid, int $quizid, string $u): void {
        global $DB;
        [$where, $params] = self::rename(credit::get_where($settings, $courseid, $quizid, 'practice'));
        $list = $DB->sql_group_concat('skill', ',');
        $sql = "SELECT userid, $list AS skills FROM {quizaccess_practice_skill}
                 WHERE $where AND timetrouble > COALESCE(timelast, 0) GROUP BY userid";
        $this->add_join("LEFT JOIN ($sql) pw ON pw.userid = $u.id");
        $this->add_base_condition_sql('3 = 3', $params);
        $title = new lang_string('report_trouble', 'quizaccess_practice');
        $this->add_column((new column('trouble', $title, 'practice'))
            ->set_type(column::TYPE_TEXT)
            ->add_field('pw.skills')
            ->add_callback(fn(?string $value): string => s(implode(', ', array_map(
                [techniques::class, 'get_label'],
                techniques::sort(array_filter(explode(',', (string) $value)))
            )))));
        $this->add_filter(new filter(
            boolean_select::class,
            'trouble',
            $title,
            'practice',
            'CASE WHEN pw.userid IS NULL THEN 0 ELSE 1 END'
        ));
    }
}
