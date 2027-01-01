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
 * ProjectLab submission plugin for Moodle Assignments.
 *
 * @package    assignsubmission_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Library class for the ProjectLab submission plugin.
 *
 * @package    assignsubmission_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_projectlab extends assign_submission_plugin {
    /** @var string Name of the form field holding the serialized submission payload. */
    const FIELD = 'assignsubmission_projectlab_data';

    /** @var int Maximum serialized submission size in bytes. */
    const MAX_BYTES = 262144;

    /** @var array<string, string[]> Presets by topic; the Pareto and control charts are left out, a student has nothing to do there. */
    private const PRESETS = [
        'uml' => [
            'uml-class-library', 'uml-class-blank', 'uml-class-solid', 'uml-class-patterns',
            'uml-usecase-library', 'uml-usecase-blank', 'uml-sequence-library', 'uml-sequence-blank',
            'uml-activity-library', 'uml-activity-blank', 'uml-activity-userflow',
            'uml-component-library', 'uml-component-blank', 'uml-component-microservices',
            'uml-deployment-library', 'uml-deployment-blank', 'uml-deployment-microservices',
        ],
        'plan' => [
            'wbs-library', 'wbs-blank', 'schedule-library', 'schedule-blank',
        ],
        'agile' => [
            'cards-waterfall', 'cards-vmodel', 'cards-models', 'vendors-models',
            'cards-roles', 'cards-quality', 'cards-iso-constraints', 'cards-devops', 'cards-retro',
            'scrum-library', 'kanban-library', 'story-library', 'story-blank',
        ],
        'costquality' => [
            'cards-estimating', 'evm-library', 'evm-blank',
            'cards-fishbone', 'cards-quality-work', 'form-qualityplan',
        ],
        'riskprocure' => [
            'risk-library', 'risk-blank', 'cards-risk-response', 'montecarlo-library',
            'cards-contracts', 'makebuy-library', 'vendors-library', 'form-procurement',
        ],
        'govern' => [
            'stakeholders-library', 'stakeholders-blank', 'change-library',
            'cards-project-ops', 'cards-org-types', 'cards-raci', 'cards-itto',
            'form-charter', 'form-projectbrief', 'form-pmp', 'form-minutes',
            'form-changerequest', 'form-closure', 'form-spec', 'form-testplan', 'form-testreport',
        ],
    ];

    /**
     * Build grouped preset options with localized titles from filter_projectlab.
     *
     * @param string $current Currently saved preset ID, if any.
     * @return array[]
     */
    public static function preset_options(string $current = ''): array {
        $sm = get_string_manager();
        $label = static function (string $id) use ($sm): string {
            $key = 'preset_' . str_replace('-', '_', $id);
            if ($sm->string_exists($key, 'filter_projectlab')) {
                return get_string($key, 'filter_projectlab') . ' (' . $id . ')';
            }
            return $id;
        };
        $none = get_string('preset_none', 'assignsubmission_projectlab');
        $groups = ['' => ['' => $none]];
        $all = [];
        foreach (self::PRESETS as $group => $ids) {
            $groupname = get_string('group_' . $group, 'assignsubmission_projectlab');
            $groups[$groupname] = array_combine($ids, array_map($label, $ids));
            $all = array_merge($all, $ids);
        }
        if ($current !== '' && !in_array($current, $all, true)) {
            $groups[''][$current] = $label($current);
        }
        return $groups;
    }

    /**
     * Get the name of the submission plugin.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_projectlab');
    }

    /**
     * Fetch the submission record from assignsubmission_projectlab.
     *
     * @param int $submissionid
     * @return stdClass|false
     */
    private function get_record(int $submissionid) {
        global $DB;
        return $DB->get_record('assignsubmission_projectlab', ['submission' => $submissionid]);
    }

    /**
     * Validate and count items in the submitted payload.
     *
     * @param string $raw
     * @return array [string $cleanpayload, int $count]
     */
    protected function parse_payload(string $raw): array {
        $trimmed = trim($raw);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_BYTES) {
            return ['', 0];
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded) || empty($decoded['schema']) || strpos((string) $decoded['schema'], 'projectlab-') !== 0) {
            return ['', 0];
        }
        $count = 0;
        $arraykeys = [
            'elements', 'items', 'activities', 'cards', 'risks', 'people', 'requests',
            'sections', 'columns', 'periods', 'vendors', 'criteria', 'causes', 'samples',
        ];
        foreach ($arraykeys as $k) {
            if (is_array($decoded[$k] ?? null)) {
                $count += count($decoded[$k]);
            }
        }
        if ($count === 0 && (!empty($decoded['story']) || !empty($decoded['criteria']) || !empty($decoded['make']))) {
            $count = 1;
        }
        return $count > 0 ? [$trimmed, $count] : ['', 0];
    }

    /**
     * Settings for this submission plugin in the assignment form.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function get_settings(MoodleQuickForm $mform) {
        $kinds = [];
        foreach (['class', 'usecase', 'component', 'deployment', 'sequence', 'activity', 'wbs', 'schedule'] as $kind) {
            $kinds[$kind] = get_string('kind_' . $kind, 'assignsubmission_projectlab');
        }
        $mform->addElement(
            'select',
            'assignsubmission_projectlab_diagramkind',
            get_string('diagramkind', 'assignsubmission_projectlab'),
            $kinds
        );
        $mform->addHelpButton('assignsubmission_projectlab_diagramkind', 'diagramkind', 'assignsubmission_projectlab');
        $mform->setDefault('assignsubmission_projectlab_diagramkind', (string) ($this->get_config('diagramkind') ?: 'class'));
        $mform->hideIf('assignsubmission_projectlab_diagramkind', 'assignsubmission_projectlab_enabled', 'notchecked');

        $currentpreset = (string) $this->get_config('preset');
        $mform->addElement(
            'selectgroups',
            'assignsubmission_projectlab_preset',
            get_string('preset', 'assignsubmission_projectlab'),
            self::preset_options($currentpreset)
        );
        $mform->addHelpButton('assignsubmission_projectlab_preset', 'preset', 'assignsubmission_projectlab');
        $mform->setDefault('assignsubmission_projectlab_preset', $currentpreset);
        $mform->hideIf('assignsubmission_projectlab_preset', 'assignsubmission_projectlab_enabled', 'notchecked');

        $mform->addElement(
            'textarea',
            'assignsubmission_projectlab_startdiagram',
            get_string('startdiagram', 'assignsubmission_projectlab'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('assignsubmission_projectlab_startdiagram', PARAM_RAW);
        $mform->addHelpButton('assignsubmission_projectlab_startdiagram', 'startdiagram', 'assignsubmission_projectlab');
        $mform->setDefault('assignsubmission_projectlab_startdiagram', (string) $this->get_config('startdiagram'));
        $mform->hideIf('assignsubmission_projectlab_startdiagram', 'assignsubmission_projectlab_enabled', 'notchecked');
    }

    /**
     * Save the settings for the ProjectLab submission plugin.
     *
     * @param stdClass $data
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $this->set_config('diagramkind', (string) ($data->assignsubmission_projectlab_diagramkind ?? 'class'));
        $this->set_config('preset', trim((string) ($data->assignsubmission_projectlab_preset ?? '')));
        $this->set_config('startdiagram', trim((string) ($data->assignsubmission_projectlab_startdiagram ?? '')));
        return true;
    }

    /**
     * Add form elements for the student submission editor.
     *
     * @param mixed $submission
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        global $PAGE;
        $stored = '';
        if ($submission) {
            $rec = $this->get_record((int) $submission->id);
            if ($rec && !empty($rec->payload)) {
                $stored = (string) $rec->payload;
            }
        }
        $mform->addElement('hidden', self::FIELD, $stored);
        $mform->setType(self::FIELD, PARAM_RAW);
        $hostid = 'assignsubmission_projectlab_editor_' . ($submission ? (int) $submission->id : 0);
        $mform->addElement(
            'static',
            'assignsubmission_projectlab_host',
            get_string('submissionlabel', 'assignsubmission_projectlab'),
            html_writer::div('', 'assignsubmission_projectlab_container filter-projectlab-workspace', [
                'id' => $hostid,
                'data-settings' => json_encode([
                    'kind' => (string) ($this->get_config('diagramkind') ?: 'class'),
                    'preset' => (string) $this->get_config('preset'),
                    'start' => (string) $this->get_config('startdiagram'),
                    'label' => get_string('submissionlabel', 'assignsubmission_projectlab'),
                ]),
            ])
        );
        $PAGE->requires->js_call_amd('assignsubmission_projectlab/editor', 'initEditor', [$hostid, self::FIELD]);
        return true;
    }

    /**
     * Save the student's submission.
     *
     * @param stdClass $submission
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        global $DB;
        $raw = (string) ($data->{self::FIELD} ?? '');
        $trimmed = trim($raw);
        if (strlen($trimmed) > self::MAX_BYTES) {
            $this->set_error(get_string('error_toolarge', 'assignsubmission_projectlab', (int) (self::MAX_BYTES / 1024)));
            return false;
        }
        if ($trimmed !== '') {
            $decoded = json_decode($trimmed, true);
            $valid = is_array($decoded) && !empty($decoded['schema'])
                && strpos((string) $decoded['schema'], 'projectlab-') === 0;
            if (!$valid) {
                $this->set_error(get_string('error_invalid', 'assignsubmission_projectlab'));
                return false;
            }
        }
        [$payload, $count] = $this->parse_payload($raw);
        $existing = $this->get_record((int) $submission->id);
        if ($existing) {
            $existing->payload = $payload;
            $existing->summarycount = $count;
            return $DB->update_record('assignsubmission_projectlab', $existing);
        }
        $rec = (object) [
            'assignment' => (int) $this->assignment->get_instance()->id,
            'submission' => (int) $submission->id,
            'payload' => $payload,
            'summarycount' => $count,
        ];
        return $DB->insert_record('assignsubmission_projectlab', $rec) > 0;
    }

    /**
     * Short summary in the grading table (links to the full interactive view).
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload) || (int) $rec->summarycount === 0) {
            return '';
        }
        $showviewlink = true;
        return get_string('summarycount', 'assignsubmission_projectlab', (int) $rec->summarycount);
    }

    /**
     * Full interactive view for the teacher (in Grader) and the student.
     *
     * @param stdClass $submission
     * @return string
     */
    public function view(stdClass $submission) {
        global $PAGE;
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload)) {
            return '';
        }
        $hostid = 'assignsubmission_projectlab_view_' . (int) $submission->id;
        $PAGE->requires->js_call_amd('assignsubmission_projectlab/editor', 'initViewer', [$hostid]);
        return html_writer::div('', 'assignsubmission_projectlab_container filter-projectlab-workspace', [
                'id' => $hostid,
                'data-payload' => (string) $rec->payload,
                'data-settings' => json_encode([
                    'label' => get_string('submissionlabel', 'assignsubmission_projectlab'),
                ]),
            ]);
    }

    /**
     * Whether the submission is empty.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        $rec = $this->get_record((int) $submission->id);
        return !$rec || empty($rec->payload) || (int) $rec->summarycount === 0;
    }

    /**
     * Copy submission data to a new attempt.
     *
     * @param stdClass $sourcesubmission
     * @param stdClass $destsubmission
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        global $DB;
        $rec = $this->get_record((int) $sourcesubmission->id);
        if ($rec) {
            unset($rec->id);
            $rec->submission = (int) $destsubmission->id;
            $DB->insert_record('assignsubmission_projectlab', $rec);
        }
        return true;
    }

    /**
     * Remove a single submission record.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function remove(stdClass $submission) {
        global $DB;
        $DB->delete_records('assignsubmission_projectlab', ['submission' => (int) $submission->id]);
        return true;
    }

    /**
     * Delete all records when the assignment instance is deleted.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignsubmission_projectlab', ['assignment' => (int) $this->assignment->get_instance()->id]);
        return true;
    }
}
