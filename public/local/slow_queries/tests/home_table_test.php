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
 * Regression tests for the dynamic slow query table.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries;

use advanced_testcase;
use local_slow_queries\repository\queries_repository;
use local_slow_queries\table\home_table;
use local_slow_queries\table\home_table_filterset;

/**
 * Verify dynamic table filters and access control.
 */
final class home_table_test extends advanced_testcase {
    /**
     * The dynamic table accepts the existing SQL and duration filters.
     *
     * @covers \local_slow_queries\table\home_table_filterset
     * @return void
     */
    public function test_filters(): void {
        $filters = new home_table_filterset();
        $this->assertSame("", $filters->get_search());
        $this->assertSame(3.0, $filters->get_minexec());

        $filters->add_filter_from_params("search", $filters::JOINTYPE_ALL, [" SELECT "]);
        $filters->add_filter_from_params("minexec", $filters::JOINTYPE_ALL, ["12.5"]);
        $this->assertSame("SELECT", $filters->get_search());
        $this->assertSame(12.5, $filters->get_minexec());

        $invalid = new home_table_filterset();
        $invalid->add_filter_from_params("minexec", $invalid::JOINTYPE_ALL, ["-2"]);
        $this->assertSame(0.0, $invalid->get_minexec());
    }

    /**
     * The count query does not calculate averages or read backtraces.
     *
     * @covers \local_slow_queries\repository\queries_repository::get_count_grouped_sql
     * @return void
     */
    public function test_count_query(): void {
        $repository = new queries_repository();
        [$sql, $params] = $repository->get_count_grouped_sql("SELECT", 3.0);

        $this->assertStringContainsString("GROUP BY sqltext", $sql);
        $this->assertStringNotContainsString("backtrace", $sql);
        $this->assertStringNotContainsString("AVG(", $sql);
        $this->assertSame(3.0, $params["minexec"]);
        $this->assertArrayHasKey("search", $params);
    }

    /**
     * The native AJAX endpoint must not expose slow query logs to ordinary users.
     *
     * @covers \local_slow_queries\table\home_table::query_db
     * @return void
     */
    public function test_dynamic_query_requires_site_config(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $table = new home_table("local_slow_queries_test");

        $this->expectException(\required_capability_exception::class);
        $table->query_db(30, false);
    }
}
