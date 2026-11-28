# Matriz de permisos DATASS

Contrato para Backend, Web/PWA y QA. Referencias: FD03 SRS corregido (reglas de negocio y anexo de narrativas CU 01–09) y FD04 SAD corregido (roles, canales y RNF-03). Esta matriz define el comportamiento objetivo; no certifica que el código actual lo aplique.

## Operaciones

**A** Administrador · **T** Técnico · **E** Usuario externo · **S** Supervisor.
**Global**: alcance administrativo. **Ámbito**: centros asignados explícitamente. **Propias**: registros del usuario autenticado y dentro de su ámbito. **Asignadas**: visitas asignadas al técnico y dentro de su ámbito. **—**: denegar.

La columna Canal indica dónde se ofrece el flujo. Flutter es también un cliente de campo para Técnico y Usuario externo y aplica las mismas reglas de ficha y sincronización que la PWA. Cuando exista una ruta API para una operación, debe aplicar exactamente la misma regla, aunque no aparezca en un menú. La tabla no presupone que ya existan todas las rutas.

| Operación | Canal | A | T | E | S |
|---|---|---|---|---|---|
| Iniciar/cerrar sesión; consultar el perfil propio | Web, API; PWA de campo para T/E | Propio | Propio | Propio | Propio |
| Consultar, crear, editar, activar/desactivar cuentas; asignar roles y centros | Web administrativa | Global | — | — | — |
| Consultar centros, prestadores y sistemas de agua | Web; API para catálogos PWA | Global | Ámbito | Ámbito | Ámbito, lectura |
| Crear o editar centros poblados | Web administrativa | Global | — | — | — |
| Crear prestadores/JASS | Web administrativa | Global | — | — | — |
| Actualizar prestadores/JASS sin cambiar su centro ni vínculos de acceso | Web | Global | — | Ámbito | — |
| Crear sistemas de agua | Web administrativa | Global | — | — | — |
| Actualizar datos técnicos del sistema de agua sin cambiar su centro | Web | Global | Ámbito | Ámbito | — |
| Consultar fichas, mediciones, historial y sus evidencias | Web y API; PWA para fichas propias | Global | Propias | Propias | Ámbito |
| Crear ficha, registrar cuatro mediciones y adjuntar evidencias opcionales | PWA → API | — | Ámbito | Ámbito | — |
| Editar borrador o reintentar sincronización de ficha pendiente | PWA local y API de sincronización | — | Propias | Propias | — |
| Editar o borrar ficha confirmada | Todos | — | — | — | — |
| Crear solicitud de asistencia | Web y Flutter en línea | — | — | Ámbito | — |
| Consultar solicitudes y visitas | Web; API si se expone | Global | Asignadas | Propias | Solo seguimiento mediante reportes de su ámbito |
| Aprobar, rechazar con motivo, programar, reprogramar y asignar un técnico activo autorizado | Web administrativa; API si se expone | Global | — | — | — |
| Registrar atención de visita y vincular ficha del mismo sistema de agua | Flujo técnico; API si se expone | — | Asignadas | — | — |
| Confirmar una visita programada o reprogramada | Web administrativa | Global | — | — | — |
| Consultar alertas y el detalle de su origen | Web y API | — | — | — | Ámbito |
| Marcar alerta pendiente como atendida | Web; API si se expone | — | — | — | Ámbito |
| Consultar indicadores de puntos críticos | Web y API | — | — | — | Ámbito |
| Consultar reportes, estadísticas y mapa | Web y API | Global | — | — | Ámbito |
| Consultar tablero general | Web; API si se expone | Global | — | — | — |

Reglas de lectura: el Administrador puede ver cifras de alertas en tablero/reportes; el módulo de atención corresponde al Supervisor. Cada rol puede buscar y filtrar solo lo que ya puede consultar. Municipalidad es un catálogo administrativo vinculado, no un perfil. No se habilitan borrados por defecto. Los cuatro puntos forman parte de la ficha; no se habilita un permiso independiente para administrarlos.

Decisión sobre CU-04: el cuadro general incluye al Técnico para actualizar prestadores, pero la narrativa corregida del anexo solo identifica al Administrador y al Usuario externo autorizado. Se aplica la regla más restrictiva del anexo; ampliar el permiso requiere armonizar el SRS. La lectura de fichas propias para T/E y el alcance explícito del Supervisor son decisiones de diseño de mínimo privilegio. No se habilita asistencia sin conexión.

## Ámbito por centro poblado

1. **Identidad:** tomar el identificador y rol de la sesión PHP o del token Bearer validado; comprobar que la cuenta siga activa. Roles válidos en este orden: Administrador, Técnico, Usuario externo y Supervisor.
2. **Fuente de autorización:** usar `usuario_centros_poblados(usuario_id, centro_poblado_id)` como lista efectiva para T/E/S. El Administrador asigna y retira centros. Sin filas asignadas, no hay acceso a registros territoriales. Para Supervisor, extender la pantalla de asignación para que pueda guardar sus centros, sin concederle ámbito regional por defecto.
3. **Municipalidad y JASS:** al guardar una cuenta de Usuario externo con afiliación municipal, asignar todos los centros registrados de esa municipalidad por `centros_poblados.municipalidad_id`. El acceso requiere tanto la asignación explícita como la pertenencia actual a la municipalidad. Los centros agregados después se incorporan al volver a guardar la cuenta. Si el representante está vinculado a una JASS, validar el centro de esa JASS al asignarlo. No conceder acceso por nombre de entidad.
4. **Recursos:** resolver el centro real desde el registro persistido: sistema/JASS → centro; medición/evidencia → ficha → centro; alerta → ficha o medición de origen; visita → solicitud → centro. Al crear una ficha, validar que el sistema exista y pertenezca al centro. La ficha y la visita vinculada deben corresponder al mismo sistema mediante identificadores; si falta el vínculo en el esquema, Backend debe incorporarlo antes de habilitar esa operación.
5. **Propiedad y asignación:** identificar al solicitante por `solicitudes_asistencia.usuario_id` y al técnico por `programacion_asistencia.tecnico_asignado`. Para las fichas propias usar un ID de autor verificado por el servidor; si falta en el esquema, incorporarlo. No inferir autor por nombre ni dar acceso a fichas históricas sin autor verificable. El cierre de una alerta y los cambios de estado de asistencia deben validar rol, ámbito y estado previo antes de escribir.
6. **Consultas y sincronización:** aplicar el ámbito antes de filtrar, contar, paginar o agregar. Proteger también los archivos de evidencia. En cada elemento sincronizado comprobar identidad y centro; reconocer reintentos solo del propietario autorizado y nunca devolver el ID de una ficha ajena. La PWA conserva la cola por cuenta y no confirma ni elimina pendientes sin una respuesta exitosa por ficha.
7. **Denegación:** sin sesión/token válido, API 401; operación de rol no permitida, 403; para un registro ajeno, responder sin revelar si existe (por ejemplo, 404). Registrar los intentos denegados con actor si se conoce, fecha y operación, sin contraseñas, tokens ni contenido de fichas. Ocultar controles en la interfaz no sustituye estas comprobaciones.

## Cuentas antiguas

1. Inventariar por ID, rol, estado, entidad, centros asignados y visitas vigentes. Respaldar la base y preparar un listado de reasignaciones para revisión administrativa; no incluir credenciales.
2. **Municipalidad:** candidata a Usuario externo cuando se confirme que representa a la entidad. Mantener ID, estado, afiliación e historial. Revisar los centros individualmente y conservar solo los autorizados.
3. **Gobierno Regional:** no tiene equivalencia automática. Asignar Técnico para trabajo de campo o Supervisor para monitoreo según responsabilidad confirmada. Administrador solo por autorización expresa. Las cuentas sin función confirmada quedan sin acceso en el corte.
4. En el corte, aplicar las reasignaciones revisadas y revocar sesiones/tokens afectados. Denegar a cualquier rol fuera de los cuatro vigentes; no tratarlo como un alias. Conservar registros e IDs históricos y mantener un listado reversible del cambio de roles y ámbitos. La migración y la desactivación no se ejecutan como parte de esta matriz.

## Casos mínimos para QA

| Caso | Resultado esperado |
|---|---|
| Alta/edición con rol antiguo enviado por POST | Rechazo; la cuenta no cambia. |
| T/E/S sin centros asignados; T/E con un centro distinto | Sin registros ajenos en listados, conteos o descargas; no se permite escribir fuera del ámbito. |
| E envía una solicitud e intenta aprobarla por petición directa | Puede crearla y consultar la propia; la aprobación se rechaza y el estado no cambia. |
| T intenta atender la visita asignada a otro técnico o vincular ficha de otro sistema | Rechazo sin cambios. Su propia visita con ficha del sistema correcto sí se puede atender. |
| A y S consultan reportes/mapa; A intenta cerrar una alerta | A consulta alcance global, S solo sus centros. Solo S puede atender una alerta pendiente de su ámbito. |
| T/E reenvía su ficha o presenta el UUID de otra cuenta | El reintento propio conserva el mismo ID; la otra cuenta no recibe información. Ante un fallo, la PWA conserva el pendiente. |
| Dos cuentas T/E comparten centro y navegador | Solo el autor puede listar, descargar o reenviar su ficha. Cambiar de cuenta no muestra ni envía los pendientes de la anterior. |
| S intenta cerrar una alerta fuera de ámbito o volver a cerrar una atendida | Fuera de ámbito se responde 404; si ya fue atendida dentro de su ámbito se responde 409. El estado no cambia. |
| Una alerta referencia una ficha y una medición de otra ficha, incluso si ambas están en el mismo centro | Se excluye de la consulta Web/API y se devuelve 404 al intentar cerrarla por API. Si solo existe un vínculo válido, se usa ese origen; si se indica una medición inexistente, se deniega. |
| Cuenta desactivada o con rol antiguo tras el corte | No puede iniciar sesión ni reutilizar un token o sesión anterior. |

Los pendientes de la PWA creados antes de separar el almacenamiento por cuenta quedan conservados en la base local anterior. No se muestran ni se envían desde otra cuenta; su recuperación requiere verificar el origen. El autor de fichas históricas tampoco se deduce por nombre.
