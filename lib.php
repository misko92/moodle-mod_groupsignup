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
 * Library functions.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Features this module supports.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed
 */
function groupsignup_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_COLLABORATION;
        default:
            return null;
    }
}

/**
 * Normalise form data before saving.
 *
 * @param stdClass $data form data
 * @return stdClass
 */
function groupsignup_prepare_record(stdClass $data): stdClass {
    $ids = $data->groupingids ?? [];
    if (!is_array($ids)) {
        $ids = explode(',', (string)$ids);
    }
    $data->groupingids = implode(',', array_values(array_unique(array_filter(array_map('intval', $ids)))));
    $data->allowchange = empty($data->allowchange) ? 0 : 1;
    $data->maxpergroup = max(0, (int)($data->maxpergroup ?? 0));
    $data->minchoices = max(1, (int)($data->minchoices ?? 1));
    $data->maxchoices = max($data->minchoices, (int)($data->maxchoices ?? 1));
    $data->showmembers = min(2, max(0, (int)($data->showmembers ?? 0)));
    $data->sortby = empty($data->sortby) ? 0 : 1;
    $data->timeopen = (int)($data->timeopen ?? 0);
    $data->timeclose = (int)($data->timeclose ?? 0);
    $data->completionsignup = empty($data->completionsignup) ? 0 : 1;
    $data->timemodified = time();
    return $data;
}

/**
 * Save the per-group limits from the settings form (fields limit_<groupid>).
 *
 * An empty field removes the group's own limit, so the activity's "Most students per group" applies.
 * A number (0 = no limit) is that group's own limit. Groups whose field is not in the data are left alone.
 *
 * @param int $id groupsignup id
 * @param stdClass $data form data
 */
function groupsignup_save_limits(int $id, stdClass $data): void {
    global $DB;
    foreach ((array)$data as $key => $value) {
        if (!preg_match('/^limit_(\d+)$/', $key, $m)) {
            continue;
        }
        $groupid = (int)$m[1];
        $params = ['groupsignupid' => $id, 'groupid' => $groupid];
        $value = trim((string)$value);
        if ($value === '') {
            $DB->delete_records('groupsignup_limit', $params);
            continue;
        }
        $max = max(0, (int)$value);
        if ($existing = $DB->get_record('groupsignup_limit', $params)) {
            $DB->set_field('groupsignup_limit', 'maxmembers', $max, ['id' => $existing->id]);
        } else {
            $DB->insert_record('groupsignup_limit', (object)($params + ['maxmembers' => $max]));
        }
    }
}

/**
 * Add an instance.
 *
 * @param stdClass $data form data
 * @param mod_groupsignup_mod_form|null $mform
 * @return int new id
 */
function groupsignup_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    $id = (int)$DB->insert_record('groupsignup', groupsignup_prepare_record($data));
    groupsignup_save_limits($id, $data);
    return $id;
}

/**
 * Update an instance.
 *
 * @param stdClass $data form data
 * @param mod_groupsignup_mod_form|null $mform
 * @return bool
 */
function groupsignup_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    $data->id = $data->instance;
    $DB->update_record('groupsignup', groupsignup_prepare_record($data));
    groupsignup_save_limits((int)$data->id, $data);
    return true;
}

/**
 * Delete an instance. Group memberships made through it are left alone: they belong to the course.
 *
 * @param int $id instance id
 * @return bool
 */
function groupsignup_delete_instance($id): bool {
    global $DB;
    if (!$DB->record_exists('groupsignup', ['id' => $id])) {
        return false;
    }
    $DB->delete_records('groupsignup_limit', ['groupsignupid' => $id]);
    $DB->delete_records('groupsignup', ['id' => $id]);
    return true;
}

/**
 * Course module info: adds the custom completion rule so completion can show it.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|null
 */
function groupsignup_get_coursemodule_info($coursemodule) {
    global $DB;
    $instance = $DB->get_record(
        'groupsignup',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionsignup'
    );
    if (!$instance) {
        return null;
    }
    $info = new cached_cm_info();
    $info->name = $instance->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('groupsignup', $instance, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionsignup'] = (int)$instance->completionsignup;
    }
    return $info;
}

/**
 * Text for the activity's completion rules on the course page.
 *
 * @param cm_info|stdClass $cm
 * @return array
 */
function mod_groupsignup_get_completion_active_rule_descriptions($cm) {
    if (empty($cm->customdata['customcompletionrules']) || $cm->completion != COMPLETION_TRACKING_AUTOMATIC) {
        return [];
    }
    $out = [];
    if (!empty($cm->customdata['customcompletionrules']['completionsignup'])) {
        $out[] = get_string('completionsignup_desc', 'groupsignup');
    }
    return $out;
}
