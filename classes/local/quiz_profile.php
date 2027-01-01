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
 * What a quiz asks of a student.
 *
 * @package    quizaccess_practice
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_practice\local;

/**
 * Techniques and settings of a quiz. Holds no text, no title, no category and no number of questions, so nothing that is made
 * from it can give them away.
 */
final class quiz_profile {
    /**
     * Creates a profile.
     *
     * @param string[] $certain techniques that every attempt needs
     * @param string[] $possible techniques that only a question drawn at random may bring
     * @param string $behaviour how questions behave, a name of a question behaviour
     * @param bool $free whether people may go back to earlier questions
     * @param bool $paged whether there is more than one page
     * @param int $timelimit seconds, 0 for none
     */
    public function __construct(
        /** @var string[] techniques that every attempt needs */
        public readonly array $certain,
        /** @var string[] techniques that only a question drawn at random may bring */
        public readonly array $possible,
        /** @var string how questions behave */
        public readonly string $behaviour = 'deferredfeedback',
        /** @var bool whether people may go back to earlier questions */
        public readonly bool $free = true,
        /** @var bool whether there is more than one page */
        public readonly bool $paged = true,
        /** @var int seconds, 0 for none */
        public readonly int $timelimit = 0,
    ) {
    }

    /**
     * The same quiz with other techniques.
     *
     * @param string[] $certain techniques that every attempt needs
     * @param string[] $possible techniques that only a question drawn at random may bring
     * @return self
     */
    public function with_techniques(array $certain, array $possible): self {
        return new self($certain, $possible, $this->behaviour, $this->free, $this->paged, $this->timelimit);
    }

    /**
     * All ways to answer, those of random questions included.
     *
     * @return string[]
     */
    public function get_answering(): array {
        return techniques::sort([...$this->certain, ...$this->possible]);
    }

    /**
     * Ways to handle the attempt that fit the settings of this quiz.
     *
     * @return string[]
     */
    public function get_handling(): array {
        $skills = ['change', 'flag', 'keyboard', 'zoom', 'review', 'submit'];
        if (in_array('chooseone', $this->get_answering(), true)) {
            $skills[] = 'clear';
        }
        if ($this->paged) {
            $skills[] = $this->free ? 'goback' : 'onward';
        }
        if ($this->timelimit) {
            $skills[] = 'clock';
        }
        if ($this->has_check_button()) {
            $skills[] = 'check';
        }
        if (str_ends_with($this->behaviour, 'cbm')) {
            $skills[] = 'certainty';
        }
        return techniques::sort($skills);
    }

    /**
     * Whether answers are marked one by one during the attempt.
     *
     * @return bool
     */
    public function has_check_button(): bool {
        return str_starts_with($this->behaviour, 'immediate') || str_starts_with($this->behaviour, 'interactive')
            || str_starts_with($this->behaviour, 'adaptive');
    }
}
