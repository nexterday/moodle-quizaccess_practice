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
 * Coach line and safe sending of a practice run.
 *
 * @module     quizaccess_practice/run
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {watch} from 'quizaccess_practice/observer';

/** @var {number} how often the page is looked at, in milliseconds */
const PULSE = 300;

/** @var {number} how long a tick stays before the next task, in milliseconds */
const PRAISE = 1100;

/** @var {number} how long the server may take to answer before we speak of an outage, in milliseconds */
const PATIENCE = 6000;

/**
 * Runs the coach line of a page.
 *
 * @param {HTMLElement} root the element around the run
 * @param {HTMLElement} line the coach line
 */
const startCoach = (root, line) => {
    const tasks = JSON.parse(line.dataset.tasks);
    const text = line.querySelector('[data-region="task"]');
    const actions = line.querySelector('[data-region="actions"]');
    const tick = actions.querySelector('[data-action="tick"]');
    let current = 0;
    let watcher = null;
    let pausing = false;

    const show = () => {
        watcher?.stop();
        const task = tasks[current];
        line.classList.toggle('done', !task);
        text.textContent = task?.text ?? line.dataset.after;
        const visible = Boolean(task) && task.kind !== 'server';
        if (!visible && actions.contains(document.activeElement)) {
            // The button is about to disappear. The sentence takes the focus, else it would fall to the page.
            text.tabIndex = -1;
            text.focus();
        }
        actions.hidden = !visible;
        tick.hidden = !task?.manual;
        watcher = visible ? watch(task) : null;
    };

    const note = region => {
        const field = root.querySelector(`input[data-region="${region}"]`);
        field.value = [field.value, tasks[current].skill].filter(Boolean).join(',');
    };

    const next = region => {
        if (pausing || !tasks[current]) {
            return;
        }
        note(region);
        pausing = true;
        line.classList.toggle('done', region === 'done');
        setTimeout(() => {
            pausing = false;
            current++;
            show();
        }, region === 'done' ? PRAISE : 0);
    };

    actions.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (button) {
            // Without JavaScript the button sends the page.
            event.preventDefault();
            next(button.dataset.action === 'tick' ? 'done' : 'trouble');
        }
    });
    setInterval(() => {
        if (!pausing && watcher?.isDone()) {
            next('done');
        }
    }, PULSE);
    show();
};

/**
 * Asks whether the server answers and the login still holds.
 *
 * @param {HTMLElement} root the element around the run
 * @returns {Promise<string>} empty when all is well, else the message for the person
 */
const findProblem = async root => {
    try {
        const response = await fetch(root.dataset.ping, {
            method: 'POST',
            body: new URLSearchParams({sesskey: root.dataset.sesskey}),
            signal: AbortSignal.timeout(PATIENCE),
        });
        const answer = response.ok ? await response.json() : null;
        if (!answer) {
            return root.dataset.offline;
        }
        return answer.ok ? '' : root.dataset.ended;
    } catch {
        return root.dataset.offline;
    }
};

/**
 * Sends a form only when the server answers, so an outage does not replace the page with an error of the browser.
 *
 * @param {HTMLElement} root the element around the run
 */
const guardSending = root => {
    const problem = root.querySelector('[data-region="problem"]');
    let checked = false;
    let busy = false;
    // On the window and first in line: the scripts of the quiz lock the form as soon as they see it being sent.
    window.addEventListener('submit', async event => {
        if (checked || event.target.id !== 'responseform') {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        if (busy) {
            return;
        }
        busy = true;
        const text = await findProblem(root);
        busy = false;
        problem.hidden = !text;
        problem.textContent = text;
        if (text) {
            problem.scrollIntoView({block: 'center'});
            return;
        }
        checked = true;
        event.target.requestSubmit(event.submitter);
    }, true);
};

/**
 * Starts the page.
 *
 * @param {string} id id of the element around the run
 */
export const init = id => {
    const root = document.getElementById(id);
    const line = root.querySelector('[data-region="coach"]');
    if (line) {
        startCoach(root, line);
    }
    guardSending(root);
};
