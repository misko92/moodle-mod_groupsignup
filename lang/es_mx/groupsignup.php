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
 * Spanish (Mexico) strings.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowchange'] = 'Los estudiantes pueden cambiar sus respuestas';
$string['allowchange_help'] = 'Si está activado, los estudiantes pueden volver y cambiar sus respuestas en cualquier momento. Si está desactivado, sus primeras respuestas completas son definitivas; un profesor todavía puede cambiarlos de grupo en la página Grupos.';
$string['clearanswers'] = 'Borrar respuestas';
$string['clearconfirm'] = 'Sí, quitar a todos los estudiantes de estos grupos para que se inscriban de nuevo';
$string['cleared'] = 'Respuestas borradas ({$a} membresías de grupo eliminadas). Se pedirá a los estudiantes que se inscriban de nuevo.';
$string['clearinfo'] = 'Usa esto al inicio de un nuevo periodo. Los {$a} estudiantes de este curso se quitan de todos los grupos de las preguntas marcadas y deben inscribirse de nuevo. Los grupos se conservan.';
$string['clearnone'] = 'Marca al menos una pregunta para borrar.';
$string['completionsignup'] = 'El estudiante debe responder todas las preguntas';
$string['completionsignup_desc'] = 'Responder todas las preguntas';
$string['groupfull'] = '{$a} está completo. Elige otra opción.';
$string['groupfulllabel'] = '{$a} (completo)';
$string['groupingids'] = 'Preguntas (agrupamientos)';
$string['groupingids_help'] = 'Cada agrupamiento que elijas se convierte en una pregunta obligatoria. Las respuestas son los grupos de ese agrupamiento. Un estudiante que responde se agrega al grupo elegido y se quita de los demás grupos del agrupamiento. Las preguntas aparecen en el orden elegido aquí.';
$string['groupsignup:addinstance'] = 'Agregar una nueva inscripción a grupos';
$string['groupsignup:reset'] = 'Borrar las respuestas de inscripción a grupos de todos';
$string['groupsignup:signup'] = 'Inscribirse en grupos';
$string['groupsignup:view'] = 'Ver la inscripción a grupos';
$string['groupsignup:viewreport'] = 'Ver el resumen de la inscripción a grupos';
$string['instructions'] = 'Responde cada pregunta y luego guarda. Se te agregará a los grupos correspondientes.';
$string['invalidchoice'] = 'Responde cada pregunta con una de las opciones dadas.';
$string['lockedinfo'] = 'Tus respuestas son definitivas. Si algo está mal, pide a tu profesor que lo cambie.';
$string['maxpergroup'] = 'Máximo de estudiantes por grupo';
$string['maxpergroup_help'] = 'El número máximo de estudiantes que pueden inscribirse en cada grupo, por ejemplo 5 por mesa de laboratorio. Los grupos completos siguen en la lista, pero no se pueden elegir. Los profesores de un grupo no ocupan lugar. 0 significa sin límite.';
$string['maxpergroupinvalid'] = 'Escribe 0 (sin límite) o un número positivo.';
$string['modulename'] = 'Inscripción a grupos';
$string['modulename_help'] = 'La inscripción a grupos hace a los estudiantes una pregunta obligatoria por agrupamiento (por ejemplo Profesor, Hora y Clase) y los agrega a los grupos correspondientes en un solo paso. Los profesores ven cuántos estudiantes hay en cada grupo y quién todavía no se ha inscrito.';
$string['modulenameplural'] = 'Inscripciones a grupos';
$string['nogroupingschosen'] = 'No se eligió ningún agrupamiento';
$string['nogroupingsincourse'] = 'Este curso todavía no tiene agrupamientos. Primero crea los agrupamientos (cada uno con los grupos de una pregunta) en la página Grupos.';
$string['noinstances'] = 'No hay inscripciones a grupos en este curso.';
$string['nosets'] = 'Esta inscripción todavía no tiene preguntas: ninguno de sus agrupamientos existe o tiene grupos.';
$string['notanswered'] = 'Sin responder';
$string['notsignedup'] = 'Todavía no inscritos ({$a})';
$string['overview'] = 'Resumen';
$string['overviewinfo'] = '{$a} estudiantes en este curso.';
$string['placesleft'] = '{$a->name} (quedan {$a->left})';
$string['pluginadministration'] = 'Administración de la inscripción a grupos';
$string['pluginname'] = 'Inscripción a grupos';
$string['privacy:metadata'] = 'La inscripción a grupos no guarda datos personales por sí misma. Las respuestas se guardan como membresías normales de grupos del curso.';
$string['questions'] = 'Preguntas';
$string['save'] = 'Guardar';
$string['savedsignup'] = 'Tus respuestas se guardaron. Estás inscrito como: {$a}';
$string['studentsoflimit'] = 'Estudiantes (máximo {$a})';
$string['yoursignup'] = 'Estás inscrito como: {$a}';
