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
 * Upgrade steps.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade mod_groupsignup.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_groupsignup_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112801) {
        // Early installs declared groupingids with an empty-string default, which XMLDB does not allow.
        $table = new xmldb_table('groupsignup');
        $field = new xmldb_field('groupingids', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'introformat');
        $dbman->change_field_default($table, $field);
        upgrade_mod_savepoint(true, 2026112801, 'groupsignup');
    }

    if ($oldversion < 2026113000) {
        // Optional limit on how many students can sign up for each group.
        $table = new xmldb_table('groupsignup');
        $field = new xmldb_field('maxpergroup', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'allowchange');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026113000, 'groupsignup');
    }

    return true;
}
