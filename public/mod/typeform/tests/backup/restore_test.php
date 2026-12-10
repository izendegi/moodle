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

namespace mod_typeform\backup;

use mod_typeform\hidden_fields;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests that a backup and restore of a typeform activity keeps its settings.
 *
 * @package     mod_typeform
 * @copyright   2026 3ipunt {@link https://www.tresipunt.com}
 * @author      3IPUNT <contacte@tresipunt.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\backup_typeform_activity_structure_step::class)]
#[CoversClass(\restore_typeform_activity_structure_step::class)]
final class restore_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        parent::setUpBeforeClass();
    }

    /**
     * Back up one activity and restore it into another course.
     *
     * @param int $cmid Course module to back up.
     * @param int $courseid Course to restore into.
     * @return \stdClass The restored typeform record.
     */
    private function backup_and_restore(int $cmid, int $courseid): \stdClass {
        global $USER;

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $rc = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        return \core\di::get(\moodle_database::class)->get_record('typeform', ['course' => $courseid], '*', MUST_EXIST);
    }

    /**
     * The restored activity keeps the survey, the student code setting and the hidden field values.
     */
    public function test_restore_keeps_settings_and_hidden_fields(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $source = $generator->create_course();
        $target = $generator->create_course();
        $typeform = $generator->create_module('typeform', [
            'course' => $source->id,
            'typeformid' => 'abc123',
            'workspaceid' => 'ws1',
            'typeformtitle' => 'Survey',
            'includestudentcode' => 1,
            'hiddenfields' => hidden_fields::encode(['grado' => 'GADE', 'materia' => 'Materia ñ']),
            'completionsubmit' => 1,
        ]);

        $restored = $this->backup_and_restore($typeform->cmid, $target->id);

        $this->assertNotEquals($typeform->id, $restored->id);
        $this->assertSame('abc123', $restored->typeformid);
        $this->assertSame('ws1', $restored->workspaceid);
        $this->assertSame('Survey', $restored->typeformtitle);
        $this->assertEquals(1, $restored->includestudentcode);
        $this->assertEquals(1, $restored->completionsubmit);
        $this->assertSame(['grado' => 'GADE', 'materia' => 'Materia ñ'], hidden_fields::decode($restored->hiddenfields));
    }

    /**
     * An activity without hidden field values is restored without them.
     */
    public function test_restore_without_hidden_fields(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $source = $generator->create_course();
        $target = $generator->create_course();
        $typeform = $generator->create_module('typeform', [
            'course' => $source->id,
            'typeformid' => 'abc123',
            'workspaceid' => 'ws1',
            'hiddenfields' => '',
        ]);

        $restored = $this->backup_and_restore($typeform->cmid, $target->id);

        $this->assertSame([], hidden_fields::decode($restored->hiddenfields));
    }
}
