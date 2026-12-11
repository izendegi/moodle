// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

/**
 * Load and filter the native dynamic slow queries table.
 *
 * @module local_slow_queries/home
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(["jquery", "core_table/dynamic", "core/notification"], function ($, Dynamic, Notification) {
    "use strict";

    const init = function () {
        const tableId = "local_slow_queries_home";
        const form = document.querySelector("[data-region='slow-queries-filters']");
        if (!form) {
            return;
        }
        const submit = form.querySelector("button[type='submit']");
        let busy = false;
        Dynamic.init();

        const load = function (filters) {
            if (busy) {
                return;
            }
            busy = true;
            submit.disabled = true;

            Promise.resolve().then(function () {
                const root = Dynamic.getTableFromId(tableId);
                if (filters) {
                    return Dynamic.updateTable(root, {filters: filters, pageNumber: 1}, false);
                }
                return root;
            }).then(function (root) {
                return Dynamic.refreshTableContent(root);
            }).catch(Notification.exception).finally(function () {
                busy = false;
                submit.disabled = false;
            });
        };

        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const values = new FormData(form);
            load({
                jointype: 2,
                filters: [
                    {name: "search", jointype: 2, values: [String(values.get("search") || "")]},
                    {name: "minexec", jointype: 2, values: [String(values.get("minexec") || "3")]}
                ]
            });
        });

        load();
    };

    return {init: init};
});
