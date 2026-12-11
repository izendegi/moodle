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
 * index.php
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . "/../../config.php");
require_once("{$CFG->libdir}/tablelib.php");
require_once("{$CFG->libdir}/adminlib.php");

use local_slow_queries\check\dboptions;
use local_slow_queries\table\home_table_filterset;

admin_externalpage_setup("localslowqueries", "", null, "", ["pagelayout" => "report"]);

$PAGE->set_url(new moodle_url("/local/slow_queries/"));

\local_slow_queries\mcp_banner::dismiss_if_requested($PAGE->url);
$PAGE->set_title(get_string("index_title", "local_slow_queries"));
$PAGE->set_heading(get_string("index_title", "local_slow_queries"));
$PAGE->add_body_class("local-slow-queries");

// Prepare filters without reading the query log.
$search = optional_param("search", "", PARAM_RAW_TRIMMED);
$minexec = max(0, optional_param("minexec", 3, PARAM_FLOAT));
$filters = new home_table_filterset();
$filters->add_filter_from_params("search", $filters::JOINTYPE_ALL, [$search]);
$filters->add_filter_from_params("minexec", $filters::JOINTYPE_ALL, [(string)$minexec]);

$PAGE->requires->js_call_amd("local_slow_queries/home", "init");

echo $OUTPUT->header();
if (\local_slow_queries\mcp_banner::should_show()) {
    echo \local_slow_queries\mcp_banner::render($OUTPUT, $PAGE->url);
}


echo $OUTPUT->render_from_template("local_slow_queries/install", dboptions::test_logslow());

$template = [
    "reporturl" => (new moodle_url("/local/slow_queries/report.php"))->out(false),
    "search" => $search,
    "minexec" => $minexec,
    "tablefilters" => json_encode($filters),
    "tablesort" => json_encode([["sortby" => "avgtime", "sortorder" => SORT_DESC]]),
];
echo $OUTPUT->render_from_template("local_slow_queries/index", $template);

echo $OUTPUT->footer();
