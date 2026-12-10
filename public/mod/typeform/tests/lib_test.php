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

namespace mod_typeform;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;

/**
 * Tests for saving the hidden field values of a typeform activity.
 *
 * @package     mod_typeform
 * @copyright   2026 3ipunt {@link https://www.tresipunt.com}
 * @author      3IPUNT <contacte@tresipunt.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hidden_fields::class)]
#[CoversFunction('typeform_add_instance')]
#[CoversFunction('typeform_update_instance')]
final class lib_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/typeform/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Create a typeform activity with the given hidden field values, as the settings form saves them.
     *
     * @param array $hiddenfields field => value, as typed in the settings form.
     * @return \stdClass The created module, with the course module id in cmid.
     */
    private function create_typeform(array $hiddenfields): \stdClass {
        $course = $this->getDataGenerator()->create_course();

        return $this->getDataGenerator()->create_module('typeform', [
            'course' => $course->id,
            'typeformid' => 'abc123',
            'workspaceid' => 'ws1',
            'typeformtitle' => 'Survey',
            'includestudentcode' => 1,
            'hiddenfields' => hidden_fields::encode($hiddenfields),
        ]);
    }

    /**
     * Values typed in the settings form are stored and read back as they were typed.
     */
    public function test_add_instance_stores_hidden_fields(): void {
        $this->resetAfterTest();

        $typeform = $this->create_typeform(['grado' => 'GADE', 'materia' => 'Materia ñ']);

        $stored = \core\di::get(\moodle_database::class)->get_field('typeform', 'hiddenfields', ['id' => $typeform->id]);
        $this->assertSame(['grado' => 'GADE', 'materia' => 'Materia ñ'], hidden_fields::decode($stored));
    }

    /**
     * Blank values and student_code are not stored; with nothing left the column is empty.
     */
    public function test_add_instance_drops_blank_values_and_student_code(): void {
        $this->resetAfterTest();

        $typeform = $this->create_typeform(['grado' => '  ', 'student_code' => 'x']);

        $stored = \core\di::get(\moodle_database::class)->get_field('typeform', 'hiddenfields', ['id' => $typeform->id]);
        $this->assertSame('', (string) $stored);
        $this->assertSame([], hidden_fields::decode($stored));
    }

    /**
     * Editing the activity replaces the stored values with the new ones.
     */
    public function test_update_instance_replaces_hidden_fields(): void {
        $this->resetAfterTest();

        $typeform = $this->create_typeform(['grado' => 'GADE', 'materia' => 'Materia']);

        $data = (object) [
            'instance' => $typeform->id,
            'coursemodule' => $typeform->cmid,
            'name' => $typeform->name,
            'typeformid' => 'abc123',
            'workspaceid' => 'ws1',
            'hiddenfields' => hidden_fields::encode(['grado' => 'GIM', 'materia' => '']),
        ];
        $this->assertTrue(typeform_update_instance($data, null));

        $stored = \core\di::get(\moodle_database::class)->get_field('typeform', 'hiddenfields', ['id' => $typeform->id]);
        $this->assertSame(['grado' => 'GIM'], hidden_fields::decode($stored));
    }

    /**
     * A column left empty or broken by an older version reads as no values instead of failing.
     */
    public function test_decode_ignores_unexpected_contents(): void {
        $this->assertSame([], hidden_fields::decode(null));
        $this->assertSame([], hidden_fields::decode(''));
        $this->assertSame([], hidden_fields::decode('not json'));
        $this->assertSame(['a' => '1'], hidden_fields::decode('{"a":1,"student_code":"x","b":["y"]}'));
    }
}
