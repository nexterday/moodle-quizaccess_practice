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
 * Who is reminded, and when.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

use mod_quiz\quiz_settings;
use stdClass;

/**
 * Reminds people who have not practised some days before a quiz opens.
 */
final class reminders {
    /**
     * Sends everything that is due.
     *
     * @return int number of messages
     */
    public static function send(): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $now = \core\di::get(\core\clock::class)->time();
        $until = $now + settings::MAX_DAY * DAYSECS;
        // The opening may be another one for a person or a group, so these quizzes are looked at too.
        $quizzes = $DB->get_records_sql(
            "SELECT p.*
               FROM {quizaccess_practice} p
               JOIN {quiz} q ON q.id = p.quizid
              WHERE p.reminders IS NOT NULL
                    AND (q.timeopen BETWEEN :now1 AND :until1
                         OR EXISTS (SELECT 1 FROM {quiz_overrides} o
                                     WHERE o.quiz = q.id AND o.timeopen BETWEEN :now2 AND :until2))",
            ['now1' => $now, 'until1' => $until, 'now2' => $now, 'until2' => $until]
        );
        $count = 0;
        foreach ($quizzes as $row) {
            try {
                $count += self::send_for_quiz((int) $row->quizid, settings::from_row($row), $now);
            } catch (\Throwable $error) {
                // One broken quiz must not stop the reminders of all others.
                mtrace("Quiz $row->quizid: " . $error->getMessage());
            }
        }
        return $count;
    }

    /**
     * Sends what is due for one quiz.
     *
     * @param int $quizid number of the quiz
     * @param settings $settings settings of its practice run
     * @param int $now present time
     * @return int number of messages
     */
    private static function send_for_quiz(int $quizid, settings $settings, int $now): int {
        global $DB;
        $quizobj = quiz_settings::create($quizid);
        $cm = get_fast_modinfo($quizobj->get_courseid())->get_cm($quizobj->get_cmid());
        $course = $quizobj->get_course();
        if (!$cm->visible || !$course->visible || ($course->enddate && $course->enddate < $now)) {
            return 0;
        }
        $context = $quizobj->get_context();
        $users = get_enrolled_users($context, 'mod/quiz:attempt', 0, 'u.*', null, 0, 0, true);
        $users = (new \core_availability\info_module($cm))->filter_user_list($users);
        $special = $DB->record_exists('quiz_overrides', ['quiz' => $quizid]);
        $sent = $DB->get_records_sql_menu(
            'SELECT userid, MIN(daysbefore) FROM {quizaccess_practice_sent} WHERE quizid = ? GROUP BY userid',
            [$quizid]
        );
        $count = 0;
        foreach ($users as $user) {
            $own = $special ? quiz_settings::create($quizid, $user->id) : $quizobj;
            $open = (int) $own->get_quiz()->timeopen;
            $day = self::get_due_day($settings->get_days(), $open, $now);
            if ($day === null || (isset($sent[$user->id]) && $sent[$user->id] <= $day)) {
                continue;
            }
            if (has_capability('mod/quiz:preview', $context, $user) || gate::is_exempt($quizid, $user->id)) {
                continue;
            }
            if (!(new gate($own, $settings, $user->id))->get_missing()) {
                continue;
            }
            // Noted first: after a crash one reminder is missing, which is better than one every hour.
            $DB->insert_record('quizaccess_practice_sent', (object) [
                'quizid' => $quizid, 'userid' => $user->id, 'daysbefore' => $day, 'timesent' => $now,
            ]);
            self::send_to($user, $own, $open, (bool) $settings->get('duty'));
            $count++;
        }
        return $count;
    }

    /**
     * The reminder that is due now.
     *
     * @param int[] $days days before the opening
     * @param int $open time of the opening
     * @param int $now present time
     * @return int|null days of the latest reminder that is due, null for none
     */
    public static function get_due_day(array $days, int $open, int $now): ?int {
        if ($open <= $now) {
            return null;
        }
        $due = array_filter($days, fn($day) => $open - $day * DAYSECS <= $now);
        return $due ? min($due) : null;
    }

    /**
     * Sends one reminder in the language of the person.
     *
     * @param stdClass $user the person
     * @param quiz_settings $quizobj the quiz
     * @param int $open time of the opening for this person
     * @param bool $duty whether the practice run is needed
     */
    private static function send_to(stdClass $user, quiz_settings $quizobj, int $open, bool $duty): void {
        $old = force_current_language($user->lang);
        try {
            $url = new \moodle_url('/mod/quiz/accessrule/practice/practice.php', ['cmid' => $quizobj->get_cmid()]);
            $options = ['context' => $quizobj->get_context(), 'escape' => false];
            $name = format_string($quizobj->get_quiz_name(), true, $options);
            $data = [
                'name' => $name,
                'course' => format_string($quizobj->get_course()->fullname, true, $options),
                'time' => userdate($open, '', $user->timezone),
                'url' => $url->out(false),
            ];
            $key = $duty ? 'reminder_duty' : 'reminder_offer';
            $message = new \core\message\message();
            $message->component = 'quizaccess_practice';
            $message->name = 'reminder';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->courseid = $quizobj->get_courseid();
            $message->subject = get_string('reminder_subject', 'quizaccess_practice', $name);
            $message->fullmessage = get_string($key, 'quizaccess_practice', $data);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html(s($message->fullmessage), false, false, true);
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('start_run', 'quizaccess_practice');
            message_send($message);
        } finally {
            force_current_language($old);
        }
    }
}
