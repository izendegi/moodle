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
 * Storage format of the Typeform hidden fields configured in an activity.
 *
 * @package    mod_typeform
 * @copyright  2026 3ipunt {@link https://www.tresipunt.com}
 * @author     3IPUNT <contacte@tresipunt.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_typeform;

/**
 * Reads and writes the typeform.hiddenfields column.
 *
 * The column holds a JSON object {"field": "value", ...}. A single column keeps the activity
 * in one row: the values are never queried or filtered on their own, they are read as a whole
 * when the survey is embedded.
 */
class hidden_fields {
    /**
     * Hidden field the plugin fills on its own when includestudentcode is on.
     *
     * It is never stored as a configured value: its checkbox decides whether it is sent and its
     * value is always the anonymised code, so a value typed by hand could neither duplicate nor
     * replace it.
     */
    public const STUDENT_CODE = 'student_code';

    /**
     * Names of the hidden fields of a survey that get a box in the activity settings.
     *
     * Leaves out student_code, which has its own checkbox, and any name that is not plain
     * letters, digits, hyphens and underscores: the name becomes part of a form element name and
     * is printed as its label.
     *
     * @param string $formid Typeform form ID.
     * @return array|null Field names, or null when Typeform could not be asked.
     */
    public static function get_survey_fields(string $formid): ?array {
        $names = typeform_api::get_form_hidden_fields($formid);
        if ($names === false) {
            return null;
        }

        return array_values(array_filter($names, function (string $name): bool {
            return $name !== self::STUDENT_CODE && $name !== '' && clean_param($name, PARAM_ALPHANUMEXT) === $name;
        }));
    }

    /**
     * Turn the stored column into a field => value array.
     *
     * Anything unexpected in the column is ignored rather than thrown: an activity must keep
     * working even if its stored value is empty or was left behind by an older version.
     *
     * @param string|null $stored Contents of typeform.hiddenfields.
     * @return array
     */
    public static function decode(?string $stored): array {
        if ($stored === null || trim($stored) === '') {
            return [];
        }

        $decoded = json_decode($stored, true);
        if (!is_array($decoded)) {
            return [];
        }

        $values = [];
        foreach ($decoded as $name => $value) {
            if (!is_string($name) || $name === '' || $name === self::STUDENT_CODE || !is_scalar($value)) {
                continue;
            }
            $values[$name] = (string) $value;
        }

        return $values;
    }

    /**
     * Turn a field => value array into what the column stores.
     *
     * Fields left blank are dropped: an empty value has nothing to say to Typeform, and the
     * list of field names comes from the survey itself, not from this column.
     *
     * @param array $values
     * @return string Empty string when there is nothing to store.
     */
    public static function encode(array $values): string {
        $clean = [];
        foreach ($values as $name => $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $name = trim((string) $name);
            $value = trim((string) $value);
            if ($name === '' || $name === self::STUDENT_CODE || $value === '') {
                continue;
            }
            $clean[$name] = $value;
        }

        if (empty($clean)) {
            return '';
        }

        return json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
