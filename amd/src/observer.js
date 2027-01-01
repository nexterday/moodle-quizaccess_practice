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
 * Sees in the page whether a task of the coach line is done.
 *
 * Questions of every type are read through their form fields only, so a question type does not have to know about this plugin.
 *
 * @module     quizaccess_practice/observer
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {RegExp} fields that say nothing about the answer */
const TECHNICAL = /(:sequencecheck|:flagged|-certainty|-submit|-tryagain|format|:itemid)$/;

/**
 * Text of a rich text editor. The editor writes to its field only when the page is sent.
 *
 * @param {HTMLTextAreaElement} field the field behind the editor
 * @returns {string|null} null when the field has no editor
 */
const readEditor = field => {
    const editor = window.tinyMCE?.get(field.id);
    return editor?.initialized ? editor.getContent({format: 'text'}).trim() : null;
};

/**
 * What a question holds at the moment.
 *
 * @param {HTMLElement} box the element around the question
 * @returns {Object} values by name of the field, empty ones left out
 */
export const read = box => {
    const values = {};
    box.querySelectorAll('input, select, textarea').forEach(field => {
        if (!field.name || TECHNICAL.test(field.name)) {
            return;
        }
        if (field.type === 'radio' || field.type === 'checkbox') {
            if (field.checked && field.value !== '-1') {
                values[field.name] = field.value;
            }
            return;
        }
        if (field.nodeName === 'SELECT' && field.selectedIndex <= 0) {
            // The first entry of a list is the one for "nothing chosen", whatever its value is.
            return;
        }
        const value = (field.nodeName === 'TEXTAREA' ? readEditor(field) : null) ?? field.value.trim();
        // Hidden fields hold -1 for a choice taken back, and 0 for a gap without an item.
        const empty = field.type === 'hidden' ? ['', '0', '-1'] : [''];
        if (!empty.includes(value)) {
            values[field.name] = value;
        }
    });
    return values;
};

/**
 * Number of files in the file managers of a question.
 *
 * @param {HTMLElement} box the element around the question
 * @returns {number}
 */
const countFiles = box => box.querySelectorAll('.filemanager .fp-content .fp-filename').length;

/**
 * Whether two readings differ.
 *
 * @param {Object} a first reading
 * @param {Object} b second reading
 * @returns {boolean}
 */
const differ = (a, b) => JSON.stringify(a) !== JSON.stringify(b);

/**
 * Starts to watch one task.
 *
 * @param {Object} task kind, need and box of the task
 * @returns {Object} isDone() to ask again and again, and stop()
 */
export const watch = task => {
    const box = document.getElementById(task.box);
    const stopper = new AbortController();
    const listen = (target, type, callback) => target?.addEventListener(type, callback, {signal: stopper.signal, capture: true});
    const first = box ? read(box) : {};
    const zoom = window.devicePixelRatio;
    const width = window.visualViewport?.scale ?? 1;
    let byKeyboard = false;
    let changedByKeyboard = false;
    let clicked = false;

    listen(box, 'keydown', () => {
        byKeyboard = true;
    });
    listen(box, 'pointerdown', () => {
        byKeyboard = false;
    });
    // Two presses of an arrow key may lead back to the first answer. That counts too.
    listen(box, 'change', () => {
        changedByKeyboard ||= byKeyboard;
    });
    listen(document.getElementById('toggle-timer'), 'click', () => {
        clicked = true;
    });

    const tests = {
        fill: () => Object.keys(read(box)).length >= task.need,
        move: () => differ(first, read(box)),
        file: () => countFiles(box) > 0,
        change: () => Object.keys(read(box)).length > 0 && differ(first, read(box)),
        clear: () => Object.keys(first).length > 0 && Object.keys(read(box)).length === 0,
        flag: () => box.querySelector('input.questionflagvalue')?.value === '1',
        certainty: () => box.querySelector('input[name$="-certainty"]:checked') !== null,
        keyboard: () => changedByKeyboard || (byKeyboard && differ(first, read(box))),
        clock: () => clicked && !document.getElementById('quiz-time-left')?.hidden,
        zoom: () => window.devicePixelRatio > zoom * 1.05 || (window.visualViewport?.scale ?? 1) > width * 1.1,
    };
    return {
        isDone: () => Boolean(tests[task.kind] && (box || ['clock', 'zoom'].includes(task.kind)) && tests[task.kind]()),
        stop: () => stopper.abort(),
    };
};
