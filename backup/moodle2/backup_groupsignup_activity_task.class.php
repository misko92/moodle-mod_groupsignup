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
 * Backup task.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/groupsignup/backup/moodle2/backup_groupsignup_stepslib.php');

/**
 * Backup task for one group sign-up activity.
 */
class backup_groupsignup_activity_task extends backup_activity_task {
    #[\Override]
    protected function define_my_settings() {
    }

    #[\Override]
    protected function define_my_steps() {
        $this->add_step(new backup_groupsignup_activity_structure_step('groupsignup_structure', 'groupsignup.xml'));
    }

    #[\Override]
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace(
            '/(' . $base . '\/mod\/groupsignup\/index.php\?id\=)([0-9]+)/',
            '$@GROUPSIGNUPINDEX*$2@$',
            $content
        );
        return preg_replace('/(' . $base . '\/mod\/groupsignup\/view.php\?id\=)([0-9]+)/', '$@GROUPSIGNUPVIEWBYID*$2@$', $content);
    }
}
