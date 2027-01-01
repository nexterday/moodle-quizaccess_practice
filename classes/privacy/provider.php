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
 * What this plugin stores about people, and how they get or delete it.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\privacy;

use context;
use context_course;
use context_module;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use quizaccess_practice\local\cleaner;
use quizaccess_practice\local\techniques;

/**
 * Runs, techniques, exemptions and reminders belong to the quiz, to the course or, for the practice page of the site, to the
 * whole site.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] tables with one person per row */
    private const TABLES = ['run', 'skill', 'exempt', 'sent'];

    /**
     * Describes the stored data.
     *
     * @param collection $collection list to add to
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $tables = [
            'run' => ['userid', 'state', 'plan', 'timestarted', 'timefinished'],
            'skill' => ['userid', 'skill', 'timefirst', 'timelast', 'trouble', 'timetrouble'],
            'exempt' => ['userid', 'reason', 'usermodified', 'timecreated'],
            'sent' => ['userid', 'daysbefore', 'timesent'],
        ];
        foreach ($tables as $table => $fields) {
            $texts = [];
            foreach ($fields as $field) {
                $texts[$field] = "privacy:metadata:$field";
            }
            $collection->add_database_table("quizaccess_practice_$table", $texts, "privacy:metadata:table_$table");
        }
        foreach (['quizaccess_practice', 'quizaccess_practice_sample'] as $table) {
            $fields = ['usermodified' => 'privacy:metadata:usermodified'];
            $collection->add_database_table($table, $fields, 'privacy:metadata:settings');
        }
        return $collection->add_subsystem_link('core_question', [], 'privacy:metadata:question')
            ->add_subsystem_link('core_message', [], 'privacy:metadata:message');
    }

    /**
     * Places with data about a person.
     *
     * @param int $userid number of the person
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql('SELECT contextid FROM {quizaccess_practice_run} WHERE userid = :userid', ['userid' => $userid]);
        $module = "JOIN {course_modules} cm ON cm.instance = t.quizid
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                   JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :level";
        foreach (['skill' => 'userid', 'exempt' => 'userid', 'sent' => 'userid'] as $table => $field) {
            $sql = "SELECT c.id FROM {quizaccess_practice_$table} t $module WHERE t.$field = :userid";
            $list->add_from_sql($sql, ['level' => CONTEXT_MODULE, 'userid' => $userid]);
        }
        $list->add_from_sql(
            "SELECT c.id FROM {quizaccess_practice_exempt} t $module WHERE t.usermodified = :userid",
            ['level' => CONTEXT_MODULE, 'userid' => $userid]
        );
        $list->add_from_sql(
            'SELECT c.id FROM {quizaccess_practice_skill} t
               JOIN {context} c ON c.instanceid = t.courseid AND c.contextlevel = :level
              WHERE t.userid = :userid AND t.quizid = 0 AND t.courseid > 0',
            ['level' => CONTEXT_COURSE, 'userid' => $userid]
        );
        $list->add_from_sql(
            'SELECT c.id FROM {context} c WHERE c.contextlevel = :level AND EXISTS (
                 SELECT 1 FROM {quizaccess_practice_skill} t WHERE t.userid = :userid AND t.quizid = 0 AND t.courseid = 0)',
            ['level' => CONTEXT_SYSTEM, 'userid' => $userid]
        );
        return $list;
    }

    /**
     * People with data in a place.
     *
     * @param userlist $userlist list to fill
     */
    public static function get_users_in_context(userlist $userlist) {
        $place = self::get_place($userlist->get_context());
        if (!$place) {
            return;
        }
        foreach (self::get_tables($place) as $table) {
            [$where, $params] = self::get_where($place);
            $sql = "SELECT userid FROM {quizaccess_practice_$table} WHERE $where AND userid > 0";
            $userlist->add_from_sql('userid', $sql, $params);
        }
        if ($place['quizid']) {
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {quizaccess_practice_exempt} WHERE quizid = :quizid AND usermodified > 0',
                ['quizid' => $place['quizid']]
            );
        }
    }

    /**
     * Writes the data of a person.
     *
     * @param approved_contextlist $contextlist places the person has chosen
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            $place = self::get_place($context);
            if (!$place) {
                continue;
            }
            [$where, $params] = self::get_where($place);
            $data = [];
            foreach (self::get_tables($place) as $table) {
                $rows = $DB->get_records_select(
                    "quizaccess_practice_$table",
                    "$where AND userid = :userid",
                    $params + ['userid' => $user->id],
                    'id'
                );
                foreach ($rows as $row) {
                    $data[$table][] = self::export_row($row);
                    if (!empty($row->qubaid)) {
                        self::export_answers($context, (int) $row->qubaid, (int) $row->id);
                    }
                }
            }
            if ($place['quizid']) {
                // The reasons somebody wrote are theirs, the names of the people they wrote about are not.
                $given = $DB->get_records('quizaccess_practice_exempt', ['usermodified' => $user->id] + $params, 'id');
                foreach ($given as $row) {
                    $data['given'][] = (object) [
                        'reason' => $row->reason, 'timecreated' => transform::datetime($row->timecreated),
                    ];
                }
            }
            if ($data) {
                $path = [get_string('pluginname', 'quizaccess_practice')];
                writer::with_context($context)->export_data($path, (object) $data);
            }
        }
    }

    /**
     * Writes the answers of a run that is not finished.
     *
     * @param context $context the place
     * @param int $qubaid number of the question usage
     * @param int $runid number of the run
     */
    private static function export_answers(context $context, int $qubaid, int $runid): void {
        global $USER;
        $options = new \question_display_options();
        $path = [get_string('pluginname', 'quizaccess_practice'), get_string('privacy:run', 'quizaccess_practice', $runid)];
        \core_question\privacy\provider::export_question_usage($USER->id, $context, $path, $qubaid, $options, true);
    }

    /**
     * A row in words.
     *
     * @param \stdClass $row row of one of our tables
     * @return \stdClass
     */
    private static function export_row(\stdClass $row): \stdClass {
        $result = [];
        foreach ((array) $row as $name => $value) {
            if (str_ends_with($name, 'id') || in_array($name, ['usermodified', 'plan'], true)) {
                continue;
            }
            $result[$name] = match (true) {
                str_starts_with($name, 'time') => $value ? transform::datetime($value) : '',
                $name === 'skill' => techniques::get_label($value),
                $name === 'preview' => transform::yesno($value),
                default => $value,
            };
        }
        return (object) $result;
    }

    /**
     * Deletes the data of everybody in a place.
     *
     * @param context $context the place
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        $place = self::get_place($context);
        if ($place) {
            self::delete($place, '1 = 1', []);
        }
    }

    /**
     * Deletes the data of a person.
     *
     * @param approved_contextlist $contextlist places the person has chosen
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            $place = self::get_place($context);
            if ($place) {
                self::delete($place, 'userid = :userid', ['userid' => $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Deletes the data of several people.
     *
     * @param approved_userlist $userlist the people and the place
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $place = self::get_place($userlist->get_context());
        if ($place && $userlist->get_userids()) {
            [$in, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
            self::delete($place, "userid $in", $params);
        }
    }

    /**
     * Deletes rows, and takes the names of these people off the exemptions they gave. Those belong to somebody else.
     *
     * @param array $place see get_place()
     * @param string $people condition for the field userid
     * @param array $params its values
     */
    private static function delete(array $place, string $people, array $params): void {
        global $DB;
        [$where, $more] = self::get_where($place);
        cleaner::delete_people("$where AND $people", $more + $params, self::get_tables($place));
        if ($place['quizid']) {
            $author = preg_replace('/(?<!:)\buserid\b/', 'usermodified', $people);
            $DB->set_field_select('quizaccess_practice_exempt', 'usermodified', 0, "$where AND $author", $more + $params);
        }
    }

    /**
     * Quiz and course of a place.
     *
     * @param context $context the place
     * @return array|null numbers of quiz and course, null when we keep nothing there
     */
    private static function get_place(context $context): ?array {
        if ($context instanceof context_module) {
            $cm = get_coursemodule_from_id('quiz', $context->instanceid);
            return $cm ? ['quizid' => (int) $cm->instance, 'courseid' => (int) $cm->course] : null;
        }
        return match (true) {
            $context instanceof context_course => ['quizid' => 0, 'courseid' => (int) $context->instanceid],
            $context instanceof context_system => ['quizid' => 0, 'courseid' => 0],
            default => null,
        };
    }

    /**
     * Tables that may hold something for a place.
     *
     * @param array $place see get_place()
     * @return string[]
     */
    private static function get_tables(array $place): array {
        return $place['quizid'] ? self::TABLES : ['run', 'skill'];
    }

    /**
     * Condition for the rows of a place.
     *
     * @param array $place see get_place()
     * @return array condition and its values
     */
    private static function get_where(array $place): array {
        return $place['quizid']
            ? ['quizid = :quizid', ['quizid' => $place['quizid']]]
            : ['quizid = 0 AND courseid = :courseid', ['courseid' => $place['courseid']]];
    }
}
