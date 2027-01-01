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
 * Thin entrypoint for assignsubmission_projectlab: loads the full editor lazily only on assignment pages.
 *
 * @module     assignsubmission_projectlab/editor
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Mount the interactive ProjectLab editor. The settings are on the element: js_call_amd is only for short arguments.
 *
 * @param {string} hostId element with data-settings
 * @param {string} fieldName hidden field that keeps the work
 * @returns {Promise<void>}
 */
export const initEditor = async(hostId, fieldName) => {
    const settings = JSON.parse(document.getElementById(hostId)?.dataset.settings || '{}');
    const mod = await import('assignsubmission_projectlab/editor-lazy');
    return mod.initEditor(hostId, fieldName, settings.kind, settings.preset, settings.start, settings.label);
};

/**
 * Mount the read-only ProjectLab viewer for grading and review.
 *
 * @param {string} hostId element with data-payload and data-settings
 * @returns {Promise<void>}
 */
export const initViewer = async(hostId) => {
    const data = document.getElementById(hostId)?.dataset || {};
    const settings = JSON.parse(data.settings || '{}');
    const mod = await import('assignsubmission_projectlab/editor-lazy');
    return mod.initViewer(hostId, data.payload, settings.label);
};
