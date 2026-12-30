<?php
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
 * English strings for assignsubmission_projectlab.
 *
 * @package    assignsubmission_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['default'] = 'Enabled by default';
$string['default_help'] = 'If set, this submission method will be enabled by default for all new assignments.';
$string['diagramkind'] = 'Diagram / plan type';
$string['diagramkind_help'] = 'Choose the UML diagram or project management plan type for this assignment.';
$string['enabled'] = 'ProjectLab diagram / plan';
$string['enabled_help'] = 'If enabled, students can create UML diagrams or project plans directly as their assignment submission.';
$string['error_invalid'] = 'The submitted ProjectLab data is not valid JSON.';
$string['error_toolarge'] = 'The submission exceeds the maximum size of {$a} KB.';
$string['group_agile'] = 'Process, Scrum, Kanban and user stories';
$string['group_costquality'] = 'Cost and quality';
$string['group_govern'] = 'Stakeholders, changes and documents';
$string['group_plan'] = 'Project plan (WBS, CPM, Gantt)';
$string['group_riskprocure'] = 'Risk and procurement';
$string['group_uml'] = 'UML diagrams';
$string['kind_activity'] = 'UML: activity diagram';
$string['kind_class'] = 'UML: class diagram';
$string['kind_component'] = 'UML: component diagram';
$string['kind_deployment'] = 'UML: deployment diagram';
$string['kind_schedule'] = 'Plan: Gantt and critical path schedule';
$string['kind_sequence'] = 'UML: sequence diagram';
$string['kind_usecase'] = 'UML: use case diagram';
$string['kind_wbs'] = 'Plan: work breakdown structure (WBS)';
$string['pluginname'] = 'ProjectLab diagram / plan';
$string['preset'] = 'Starter preset';
$string['preset_help'] = 'Optional built-in ProjectLab exercise to start from, or leave empty to use the diagram / plan type above.';
$string['preset_none'] = 'None (use diagram / plan type)';
$string['privacy:metadata:assignmentid'] = 'Assignment ID.';
$string['privacy:metadata:payloadpurpose'] = 'The ProjectLab diagram / plan data submitted by the student.';
$string['privacy:metadata:submissionpurpose'] = 'The submission ID that links to submissions for the user.';
$string['privacy:metadata:summarycountpurpose'] = 'Number of items in the submitted work.';
$string['privacy:metadata:tablepurpose'] = 'Stores the ProjectLab diagram / plan work submitted for each assignment attempt.';
$string['startdiagram'] = 'Starter ProjectLab JSON';
$string['startdiagram_help'] = 'Optional starter JSON diagram/plan. Overrides the preset and blank template if provided.';
$string['submissionlabel'] = 'ProjectLab diagram / plan';
$string['summarycount'] = '{$a} elements';
