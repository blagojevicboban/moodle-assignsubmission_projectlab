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
 * Unit tests for assignsubmission_projectlab.
 *
 * @package    assignsubmission_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignsubmission_projectlab;

use assign_submission_projectlab;
use assignsubmission_projectlab\privacy\provider;
use core_privacy\local\metadata\collection;
use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Unit tests for the ProjectLab assignment submission plugin.
 *
 * @package    assignsubmission_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assign_submission_projectlab
 */
final class locallib_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /**
     * Saving, viewing, copying, removing, deleting and invalid/oversized rejection work as expected.
     */
    public function test_save_copy_remove_and_validation(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignsubmission_projectlab_enabled' => 1]);
        $plugin = $assign->get_submission_plugin_by_type('projectlab');

        $this->setUser($student);
        $submission = $assign->get_user_submission($student->id, true);
        $this->assertTrue($plugin->is_empty($submission));

        // Oversized payload is rejected with a clear error message instead of silently saving empty.
        $big = str_repeat('a', assign_submission_projectlab::MAX_BYTES + 100);
        $toobig = (object) [assign_submission_projectlab::FIELD => json_encode(['schema' => 'projectlab-uml-v1', 'x' => $big])];
        $this->assertFalse($plugin->save($submission, $toobig));
        $this->assertNotEmpty($plugin->get_error());

        // Invalid JSON / wrong schema is rejected with a clear error message.
        $bad = (object) [assign_submission_projectlab::FIELD => '{"schema":"other-v1"}'];
        $this->assertFalse($plugin->save($submission, $bad));
        $this->assertNotEmpty($plugin->get_error());

        // Valid UML payload is saved and summarised.
        $payload = json_encode([
            'schema' => 'projectlab-uml-v1',
            'kind' => 'class',
            'elements' => [
                ['id' => 'c1', 'type' => 'class', 'name' => 'Book'],
                ['id' => 'c2', 'type' => 'class', 'name' => 'Member'],
            ],
            'relations' => [],
        ]);
        $this->assertTrue($plugin->save($submission, (object) [assign_submission_projectlab::FIELD => $payload]));
        $this->assertFalse($plugin->is_empty($submission));

        $showlink = false;
        $summary = $plugin->view_summary($submission, $showlink);
        $this->assertTrue($showlink);
        $this->assertStringContainsString('2', $summary);

        // Form / process payloads with sections are also counted.
        $formpayload = json_encode([
            'schema' => 'projectlab-doc-v1',
            'kind' => 'form',
            'sections' => [['title' => 'Goal', 'text' => 'Build the system']],
        ]);
        $this->assertTrue($plugin->save($submission, (object) [assign_submission_projectlab::FIELD => $formpayload]));
        $this->assertFalse($plugin->is_empty($submission));

        // The work of every kind of exercise is kept, whatever its content is called.
        $works = [
            ['schema' => 'projectlab-govern-v1', 'kind' => 'stakeholders', 'people' => [['name' => 'Principal']]],
            ['schema' => 'projectlab-govern-v1', 'kind' => 'change', 'requests' => [['name' => 'New report']]],
            ['schema' => 'projectlab-procure-v1', 'kind' => 'makebuy', 'make' => ['fixed' => 1], 'buy' => ['fixed' => 0]],
            ['schema' => 'projectlab-kanban-v1', 'kind' => 'kanban', 'columns' => [['id' => 'todo']]],
            ['schema' => 'projectlab-doc-v1', 'kind' => 'story', 'story' => '', 'criteria' => 'Given a book'],
        ];
        foreach ($works as $work) {
            $data = (object) [assign_submission_projectlab::FIELD => json_encode($work)];
            $this->assertTrue($plugin->save($submission, $data));
            $this->assertFalse($plugin->is_empty($submission), $work['kind']);
        }

        // Copy submission to a new attempt.
        $dest = $assign->get_user_submission($student->id, true, 1);
        $this->assertTrue($plugin->copy_submission($submission, $dest));
        $this->assertFalse($plugin->is_empty($dest));

        // Remove single submission.
        $this->assertTrue($plugin->remove($dest));
        $this->assertTrue($plugin->is_empty($dest));

        // Delete instance removes remaining records.
        $this->assertTrue($plugin->delete_instance());
        $this->assertTrue($plugin->is_empty($submission));
    }

    /**
     * Preset options return all 6 topic groups plus the empty option and preserve custom IDs.
     */
    public function test_preset_options(): void {
        $groups = assign_submission_projectlab::preset_options('custom-projectlab-preset');
        $this->assertCount(7, $groups);
        $flat = array_merge(...array_values($groups));
        $this->assertArrayHasKey('', $flat);
        $this->assertArrayHasKey('uml-class-library', $flat);
        $this->assertArrayHasKey('schedule-library', $flat);
        $this->assertArrayHasKey('scrum-library', $flat);
        $this->assertArrayHasKey('evm-library', $flat);
        $this->assertArrayHasKey('risk-library', $flat);
        $this->assertArrayHasKey('form-charter', $flat);
        $this->assertArrayHasKey('custom-projectlab-preset', $flat);
        // A chart without anything to do cannot be an assignment.
        $this->assertArrayNotHasKey('pareto-library', $flat);
        $this->assertArrayNotHasKey('control-library', $flat);
    }

    /**
     * Privacy provider describes the assignsubmission_projectlab table.
     */
    public function test_privacy_metadata(): void {
        $collection = new collection('assignsubmission_projectlab');
        $collection = provider::get_metadata($collection);
        $this->assertNotEmpty($collection->get_collection());
    }
}
