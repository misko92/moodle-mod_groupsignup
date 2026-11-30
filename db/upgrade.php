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

    if ($oldversion < 2026113001) {
        // Several groups per question, who-is-in-each-group display, answer order, open/close dates.
        $table = new xmldb_table('groupsignup');
        $fields = [
            new xmldb_field('minchoices', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'maxpergroup'),
            new xmldb_field('maxchoices', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'minchoices'),
            new xmldb_field('showmembers', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'maxchoices'),
            new xmldb_field('sortby', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showmembers'),
            new xmldb_field('timeopen', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sortby'),
            new xmldb_field('timeclose', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timeopen'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        // Per-group limits.
        $table = new xmldb_table('groupsignup_limit');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('groupsignupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('maxmembers', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('groupsignupid', XMLDB_KEY_FOREIGN, ['groupsignupid'], 'groupsignup', ['id']);
        $table->add_key('groupid', XMLDB_KEY_FOREIGN, ['groupid'], 'groups', ['id']);
        $table->add_index('groupsignupid-groupid', XMLDB_INDEX_UNIQUE, ['groupsignupid', 'groupid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026113001, 'groupsignup');
    }

    return true;
}
