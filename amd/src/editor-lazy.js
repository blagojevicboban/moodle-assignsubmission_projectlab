// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * ProjectLab assignment submission editor and read-only viewer.
 *
 * @module     assignsubmission_projectlab/editor-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {createEditor} from 'filter_projectlab/ui/editor-lazy';
import {draw} from 'filter_projectlab/viewer-lazy';
import {isProcess, parseAny} from 'filter_projectlab/engine/parse-lazy';
import {getPreset} from 'filter_projectlab/presets-lazy';
import {serbian, translatePreset} from 'filter_projectlab/presets_sr-lazy';
import {startOf} from 'filter_projectlab/engine/process/check-lazy';

// The kinds whose work is a set of answers: the plain drawing of the lab shows the right values, not those of the student.
const VALUES = ['evm', 'risk', 'montecarlo', 'makebuy', 'vendors', 'stakeholders', 'change'];

/**
 * Create an empty ProjectLab model for a given diagram/plan kind.
 *
 * @param {string} kind
 * @returns {Object}
 */
const blankModel = (kind) => {
    if (kind === 'wbs') {
        return {schema: 'projectlab-plan-v1', kind: 'wbs', items: []};
    }
    if (kind === 'schedule') {
        return {schema: 'projectlab-plan-v1', kind: 'schedule', activities: []};
    }
    return {schema: 'projectlab-uml-v1', kind: kind || 'class', elements: [], relations: []};
};

/**
 * Parse a ProjectLab JSON string or return null.
 *
 * @param {string} raw
 * @returns {Object|null}
 */
const parseModel = (raw) => {
    if (!raw) {
        return null;
    }
    const res = parseAny(raw);
    return res && res.model ? res.model : null;
};

/**
 * What a student starts from: the diagram of the teacher, a ready exercise in the language of the page, or an empty one.
 * An exercise is given without its solution.
 *
 * @param {string} kind
 * @param {string} presetId
 * @param {string} startJson
 * @returns {Object}
 */
const startModel = (kind, presetId, startJson) => {
    let model = parseModel(startJson);
    if (!model && presetId) {
        const preset = getPreset(presetId);
        const script = serbian(document.documentElement.lang);
        model = preset && script ? translatePreset(preset, script === 'cyrillic') : preset;
    }
    if (!model) {
        return blankModel(kind);
    }
    return isProcess(model) ? startOf(model) : JSON.parse(JSON.stringify(model));
};

/**
 * How the editor works on a model. An exercise is answered without hints and opens with what the student saved; only the
 * limits of a Kanban board are changed on the board that can be tried.
 *
 * @param {Object} model
 * @returns {Object|undefined}
 */
const taskOf = (model) => (isProcess(model) && model.kind !== 'kanban' ? {type: 'answer'} : undefined);

/**
 * Mount the interactive ProjectLab editor inside the submission form.
 *
 * @param {string} hostId
 * @param {string} fieldName
 * @param {string} kind
 * @param {string} presetId
 * @param {string} startJson
 * @param {string} label
 */
export const initEditor = async(hostId, fieldName, kind = 'class', presetId = '', startJson = '', label = 'ProjectLab') => {
    const host = document.getElementById(hostId);
    const input = document.querySelector(`input[name="${fieldName}"]`);
    if (!host || !input) {
        return;
    }
    const model = parseModel(input.value) || startModel(kind, presetId, startJson);
    await createEditor(host, {
        model,
        task: taskOf(model),
        label,
        onChange: (json) => {
            input.value = json;
            input.dispatchEvent(new Event('change', {bubbles: true}));
        },
    });
};

/**
 * Mount the read-only ProjectLab viewer for grading and review.
 *
 * @param {string} hostId
 * @param {string} payload
 * @param {string} label
 */
export const initViewer = async(hostId, payload, label = 'ProjectLab') => {
    const host = document.getElementById(hostId);
    const model = parseModel(payload);
    if (!host || !model) {
        return;
    }
    if (!VALUES.includes(model.kind)) {
        await draw(host, model, label);
        return;
    }
    // The answers as the student gave them, in fields that cannot be changed.
    const fields = document.createElement('fieldset');
    fields.disabled = true;
    host.replaceChildren(fields);
    await createEditor(fields, {model, label, task: {type: 'answer'}});
};
