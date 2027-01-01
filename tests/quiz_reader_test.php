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
 * Tests of reading a quiz.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice;

use context_module;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_practice\hook\collect_samples;
use quizaccess_practice\local\quiz_profile;
use quizaccess_practice\local\quiz_reader;
use quizaccess_practice\local\sample_library;
use quizaccess_practice\local\techniques;

/**
 * Techniques, settings and the cache.
 */
#[CoversClass(quiz_reader::class)]
#[CoversClass(quiz_profile::class)]
#[CoversClass(techniques::class)]
#[CoversClass(collect_samples::class)]
#[CoversClass(observer::class)]
final class quiz_reader_test extends \advanced_testcase {
    /** @var \stdClass a course */
    private \stdClass $course;

    /** @var \core_question_generator generator of questions */
    private \core_question_generator $questions;

    /**
     * A course.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->questions = $this->getDataGenerator()->get_plugin_generator('core_question');
    }

    /**
     * Creates a quiz.
     *
     * @param array $settings settings of the quiz
     * @return \stdClass
     */
    private function create_quiz(array $settings = []): \stdClass {
        $settings += ['course' => $this->course->id, 'questionsperpage' => 1, 'preferredbehaviour' => 'deferredfeedback'];
        return $this->getDataGenerator()->create_module('quiz', $settings);
    }

    /**
     * Creates a category in a question bank of the course.
     *
     * @return \stdClass
     */
    private function create_category(): \stdClass {
        $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $this->course->id]);
        return $this->questions->create_question_category(['contextid' => context_module::instance($bank->cmid)->id]);
    }

    /**
     * Reads a quiz with its present settings.
     *
     * @param \stdClass $quiz the quiz
     * @return quiz_profile
     */
    private function read(\stdClass $quiz): quiz_profile {
        global $DB;
        return quiz_reader::read($DB->get_record('quiz', ['id' => $quiz->id]), context_module::instance($quiz->cmid));
    }

    /**
     * Puts a question drawn at random into a quiz.
     *
     * @param \stdClass $quiz the quiz
     * @param int $category category to draw from
     */
    private function add_random(\stdClass $quiz, int $category): void {
        $structure = \mod_quiz\quiz_settings::create($quiz->id)->get_structure();
        $structure->add_random_questions(0, 1, ['filter' => ['category' => [
            'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT,
            'values' => [$category],
            'filteroptions' => ['includesubcategories' => false],
        ]]]);
    }

    /**
     * Question types and templates of the core generator with the technique they need.
     *
     * The generator cannot create every type. Those begin as another question, and the table and fields say what to change.
     *
     * @return array
     */
    public static function questions_provider(): array {
        return [
            'true or false' => ['truefalse', null, ['truefalse']],
            'one answer' => ['multichoice', 'one_of_four', ['chooseone']],
            'several answers' => ['multichoice', 'two_of_four', ['choosemany']],
            'short answer' => ['shortanswer', null, ['shorttext']],
            'number' => ['numerical', null, ['number']],
            'calculated' => ['calculated', null, ['number']],
            'calculated simple' => ['truefalse', null, ['number'], 'question', ['qtype' => 'calculatedsimple']],
            'calculated choice' => ['calculatedmulti', 'singleresponse', ['chooseone']],
            'calculated choices' => [
                'calculatedmulti', 'singleresponse', ['choosemany'], 'question_calculated_options', ['single' => 0],
            ],
            'matching' => ['match', null, ['matching']],
            'random matching' => ['truefalse', null, ['matching'], 'question', ['qtype' => 'randomsamatch']],
            'text' => ['essay', 'editor', ['essay']],
            'text and file' => ['essay', 'editorfilepicker', ['essay', 'upload']],
            'file only' => [
                'essay', 'editorfilepicker', ['upload'], 'qtype_essay_options', ['responseformat' => 'noinline'],
            ],
            'words into text' => ['ddwtos', null, ['dragtext']],
            'labels on a picture' => ['truefalse', null, ['dragimage'], 'question', ['qtype' => 'ddimageortext']],
            'markers' => ['truefalse', null, ['dragmarker'], 'question', ['qtype' => 'ddmarker']],
            'gaps' => ['truefalse', null, ['gapselect'], 'question', ['qtype' => 'gapselect']],
            'order' => ['ordering', null, ['ordering']],
            'several gaps' => ['multianswer', null, ['cloze']],
            'information only' => ['description', null, []],
        ];
    }

    /**
     * Each question type of Moodle leads to the right technique.
     *
     * @param string $type question type
     * @param string|null $which template of the generator
     * @param string[] $expected techniques
     * @param string $table table to change afterwards
     * @param array $change fields to change there
     */
    #[DataProvider('questions_provider')]
    public function test_question_types(
        string $type,
        ?string $which,
        array $expected,
        string $table = '',
        array $change = []
    ): void {
        global $DB;
        $quiz = $this->create_quiz();
        $category = $this->create_category();
        $question = $this->questions->create_question($type, $which, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        $key = ['question' => 'id', 'question_calculated_options' => 'question'][$table] ?? 'questionid';
        foreach ($change as $field => $value) {
            $DB->set_field($table, $field, $value, [$key => $question->id]);
        }
        $profile = $this->read($quiz);
        $this->assertSame($expected, $profile->certain);
        $this->assertSame([], $profile->possible);
    }

    /**
     * Every question type that comes with Moodle has a technique with a sample, so nothing new slips through unseen.
     */
    public function test_no_core_type_is_forgotten(): void {
        foreach (\core_plugin_manager::standard_plugins_list('qtype') as $type) {
            if (in_array($type, ['multichoice', 'calculatedmulti', 'essay'])) {
                continue;
            }
            foreach (techniques::of_questions([1 => $type])[1] as $skill) {
                $this->assertContains($skill, techniques::ANSWERING);
            }
        }
        foreach ([...techniques::ANSWERING, ...techniques::HANDLING] as $skill) {
            $this->assertStringNotContainsString('[[', techniques::get_label($skill));
        }
        $this->assertDebuggingNotCalled();
    }

    /**
     * A random question may bring any type of its pool. What all of them need is certain.
     */
    public function test_random_questions(): void {
        $mixed = $this->create_category();
        $this->questions->create_question('truefalse', null, ['category' => $mixed->id]);
        $this->questions->create_question('ddwtos', null, ['category' => $mixed->id]);
        $quiz = $this->create_quiz();
        $this->add_random($quiz, $mixed->id);
        $profile = $this->read($quiz);
        $this->assertSame([], $profile->certain);
        $this->assertSame(['truefalse', 'dragtext'], $profile->possible);

        $same = $this->create_category();
        $this->questions->create_question('truefalse', null, ['category' => $same->id]);
        $this->questions->create_question('truefalse', null, ['category' => $same->id]);
        $this->add_random($quiz, $same->id);
        $profile = $this->read($quiz);
        $this->assertSame(['truefalse'], $profile->certain);
        $this->assertSame(['dragtext'], $profile->possible);
        $this->assertSame(['truefalse', 'dragtext'], $profile->get_answering());

        $this->add_random($quiz, $this->create_category()->id);
        $this->assertSame(['truefalse', 'dragtext'], $this->read($quiz)->get_answering());
    }

    /**
     * A question type that is not installed any more stops nobody.
     */
    public function test_missing_and_foreign_types(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $category = $this->create_category();
        $question = $this->questions->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        $DB->set_field('question', 'qtype', 'goneforgood', ['id' => $question->id]);
        $this->assertSame([], $this->read($quiz)->certain);
        $this->assertSame([7 => ['type_circuitlab']], techniques::of_questions([7 => 'circuitlab']));
        $this->assertSame('circuitlab', techniques::get_label('type_circuitlab'));
        $this->assertSame(['truefalse', 'essay', 'submit', 'type_circuitlab'], techniques::sort(
            ['type_circuitlab', 'submit', 'essay', 'truefalse', 'essay']
        ));
    }

    /**
     * The settings of the quiz decide which tasks make sense.
     */
    public function test_handling(): void {
        $profile = new quiz_profile(['essay'], []);
        $this->assertSame(['change', 'flag', 'goback', 'keyboard', 'zoom', 'review', 'submit'], $profile->get_handling());
        $profile = new quiz_profile(['chooseone'], [], 'immediatecbm', false, true, 600);
        $this->assertSame(
            ['change', 'clear', 'flag', 'onward', 'clock', 'keyboard', 'zoom', 'check', 'certainty', 'review', 'submit'],
            $profile->get_handling()
        );
        $profile = new quiz_profile([], ['essay'], 'interactive', true, false);
        $this->assertSame(['change', 'flag', 'keyboard', 'zoom', 'check', 'review', 'submit'], $profile->get_handling());
    }

    /**
     * Settings come from the quiz at once, questions from the cache until the quiz or the time changes.
     */
    public function test_cache(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $quiz = $this->create_quiz(['timelimit' => 600]);
        $category = $this->create_category();
        $first = $this->questions->create_question('multichoice', 'one_of_four', ['category' => $category->id]);
        quiz_add_quiz_question($first->id, $quiz);
        $profile = $this->read($quiz);
        $this->assertSame([['chooseone'], true, false, 600], [
            $profile->certain, $profile->free, $profile->paged, $profile->timelimit,
        ]);

        $DB->set_field('quiz', 'navmethod', 'sequential', ['id' => $quiz->id]);
        $DB->set_field('qtype_multichoice_options', 'single', 0, ['questionid' => $first->id]);
        $profile = $this->read($quiz);
        $this->assertSame([['chooseone'], false], [$profile->certain, $profile->free]);
        $clock->bump(601);
        $this->assertSame(['choosemany'], $this->read($quiz)->certain);

        // A change of the quiz is seen at once.
        $second = $this->questions->create_question('essay', 'editor', ['category' => $category->id]);
        quiz_add_quiz_question($second->id, $quiz, 2);
        $profile = $this->read($quiz);
        $this->assertSame([['choosemany', 'essay'], true], [$profile->certain, $profile->paged]);
        \mod_quiz\quiz_settings::create($quiz->id)->get_structure()->remove_slot(2);
        $this->assertSame(['choosemany'], $this->read($quiz)->certain);
    }

    /**
     * Nothing of the quiz but names of techniques and settings gets into the profile.
     */
    public function test_profile_holds_no_content(): void {
        $quiz = $this->create_quiz(['name' => 'Thermal <b>expansion</b>']);
        $category = $this->create_category();
        $question = $this->questions->create_question('truefalse', null, [
            'category' => $category->id,
            'name' => 'Secret name',
            'questiontext' => ['text' => 'Secret text', 'format' => FORMAT_HTML],
        ]);
        quiz_add_quiz_question($question->id, $quiz);
        $profile = json_encode($this->read($quiz)) . json_encode(\cache::make('quizaccess_practice', 'profiles')->get($quiz->id));
        foreach (['Secret', 'Thermal', $category->name] as $text) {
            $this->assertStringNotContainsString($text, $profile);
        }
    }

    /**
     * Another question type brings its own sample.
     */
    public function test_sample_of_another_plugin(): void {
        $calls = [];
        $this->redirectHook(collect_samples::class, function (collect_samples $hook) use (&$calls): void {
            $calls[] = $hook->lang;
            $hook->add('nosuchtype', '<quiz></quiz>', 'Nothing');
            $xml = '<quiz><question type="shortanswer"><name><text>Own</text></name><questiontext format="html">'
                . '<text>Type ohm</text></questiontext><answer fraction="100"><text>ohm</text></answer></question></quiz>';
            $hook->add('shortanswer', $xml, 'Type the unit');
        });
        $this->assertNull(sample_library::get_question_id('type_nosuchtype'));
        $id = sample_library::get_question_id('type_shortanswer');
        $this->assertSame('Type ohm', \question_bank::load_question($id)->questiontext);
        $this->assertSame($id, sample_library::get_question_id('type_shortanswer'));
        $this->assertSame(['en', 'en', 'en'], $calls);
    }
}
