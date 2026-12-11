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
 * Filter definitions for the dynamic slow queries table.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries\table;

use core_table\local\filter\filterset;
use core_table\local\filter\string_filter;

/**
 * Filters accepted by the slow queries table.
 */
class home_table_filterset extends filterset {
    /**
     * Define supported optional filters.
     *
     * @return array
     */
    protected function get_optional_filters(): array {
        return [
            "search" => string_filter::class,
            "minexec" => string_filter::class,
        ];
    }

    /**
     * Return the SQL search term.
     *
     * @return string
     */
    public function get_search(): string {
        if (!$this->has_filter("search")) {
            return "";
        }
        $values = $this->get_filter("search")->get_filter_values();
        return trim($values[0] ?? "");
    }

    /**
     * Return the minimum execution time in seconds.
     *
     * @return float
     */
    public function get_minexec(): float {
        if (!$this->has_filter("minexec")) {
            return 3.0;
        }
        $values = $this->get_filter("minexec")->get_filter_values();
        $value = $values[0] ?? "3";
        $seconds = is_numeric($value) ? (float)$value : 3.0;
        return is_finite($seconds) ? max(0.0, $seconds) : 3.0;
    }
}
