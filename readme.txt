=== Academia Idiomas Manager ===
Contributors: academia-idiomas
Tags: academy, languages, courses, education, crm
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gestión integral de una academia de idiomas: idiomas, niveles, cursos escolares, profesores, aulas, grupos, horarios, alumnos y matrículas.

== Description ==

Academia Idiomas Manager añade tablas propias en la base de datos de WordPress (con el prefijo configurado) y un área de administración dedicada.

Características principales:

* CRUD completo para todas las entidades del modelo académico.
* Asignación de varios idiomas por profesor y varios horarios por grupo.
* Ocupación de grupos (matrículas activas / plazas totales).
* Filtros en listados de grupos y matrículas.
* Buscador global de alumnos.
* Datos privados de alumnos (documento, dirección, médicos) restringidos por capacidad dedicada.
* Rol personalizado «Gestor Academia» con permisos mínimos.
* Compatible con multisitio (activación en red o por sitio).

== Installation ==

1. Sube la carpeta `academia-idiomas-manager` a `/wp-content/plugins/`.
2. Activa el plugin desde el menú «Plugins».
3. Accede a «Academia Idiomas» en el escritorio.

== Frequently Asked Questions ==

= ¿Se borran los datos al desactivar? =

No. Los datos permanecen en la base de datos.

= ¿Se borran los datos al desinstalar? =

Sí. Al eliminar el plugin desde WordPress se ejecuta `uninstall.php`, que elimina las tablas `wp_*aim_*`, opciones y el rol/capacidades añadidos por el plugin.

== Changelog ==

= 1.0.0 =
* Versión inicial.
