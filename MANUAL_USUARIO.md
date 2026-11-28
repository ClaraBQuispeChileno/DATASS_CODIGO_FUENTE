# Manual de Usuario - Sistema de Gestion de Cloro Residual

## 1. Presentacion

El Sistema de Gestion de Cloro Residual (SGMCR) es una aplicacion web para registrar, consultar y administrar informacion relacionada con centros poblados, municipalidades, JASS, sistemas de agua, fichas de control de cloro residual y solicitudes de asistencia tecnica.

El sistema esta orientado al seguimiento del abastecimiento de agua y saneamiento en el ambito rural mediante una interfaz tipo DATASS.

Revision: 19/10/2026. Este manual describe la web y el flujo de la PWA disponibles en el repositorio. La instalacion y migracion corresponden al README. El archivo Markdown es la version mantenida; la copia DOCX requiere regeneracion y revision antes de distribuirse.

## 2. Requisitos para usar el sistema

Para ingresar al sistema se necesita:

- Tener un usuario registrado y activo.
- Contar con correo electronico y contrasena.
- Usar un navegador web moderno.
- Tener acceso al servidor donde se encuentra instalado el sistema.

Direccion de acceso local:

```text
http://localhost/sistema/login.php
```

## 3. Roles del sistema

Los cuatro actores oficiales del SAD son:

| Rol | Descripcion | Accesos principales |
| --- | --- | --- |
| Administrador | Responsable de administrar el sistema. | Gestionar usuarios y datos maestros; evaluar, aprobar o rechazar solicitudes y programar visitas. |
| Técnico | Responsable del registro y la atencion en campo. | Registrar fichas, mediciones, GPS, evidencias y asistencia realizada; sincronizar registros pendientes dentro de su ambito. |
| Usuario externo | Usuario autorizado para registrar informacion y solicitar apoyo. | Registrar fichas y mediciones, solicitar asistencia y sincronizar pendientes dentro de su ambito. |
| Supervisor | Responsable del seguimiento. | Consultar alertas, historial, reportes, estadisticas, puntos criticos y ubicaciones segun autorizacion. |

Técnico y Usuario externo tambien pueden actualizar prestadores y sistemas de agua dentro de su ambito autorizado segun el SAD.

### Accesos de la version web actual

La web conserva los perfiles heredados Municipalidad y Gobierno Regional. Estos nombres no son actores oficiales del SAD ni equivalencias automaticas de los cuatro actores anteriores. Las indicaciones de disponibilidad de las secciones siguientes describen los accesos web actuales mientras se adapta el codigo.

Municipalidad requiere una municipalidad asignada y puede gestionar centros, JASS, sistemas, fichas y solicitudes de su ambito, ademas de consultar alertas, reportes y mapa. Gobierno Regional puede registrar fichas y gestionar citas, alertas, reportes y mapa. Supervisor accede a alertas, reportes y mapa. Administrador administra usuarios y datos y gestiona asistencias. Técnico y Usuario externo existen en las migraciones, pero aun no tienen todos los accesos web previstos en el SAD.

La evaluacion y programacion previstas en el SAD corresponden a Administrador y la atencion en campo a Técnico. La autorizacion actual de Gobierno Regional para gestionar citas es una diferencia pendiente de corregir en el sistema. Municipalidad sigue siendo una entidad territorial y JASS un prestador del servicio, independientemente de los nombres de los perfiles.

## 4. Ingreso al sistema

1. Abrir el navegador web.
2. Ingresar a:

   ```text
   http://localhost/sistema/login.php
   ```

3. Escribir el correo electronico.
4. Escribir la contrasena.
5. Presionar el boton **Iniciar**.

Si los datos son correctos, el sistema redirige al panel principal. Si los datos son incorrectos, se muestra un mensaje de error.

## 5. Cierre de sesion

Para salir del sistema:

1. Ir al menu lateral.
2. Presionar **Cerrar sesion**.
3. El sistema finaliza la sesion y vuelve a la pantalla de inicio.

## 6. Panel principal

El panel principal muestra un resumen operativo del sistema.

En esta pantalla se visualizan:

- Total de centros poblados.
- Total de municipalidades.
- Total de JASS.
- Total de sistemas de agua.
- Total de fichas de cloracion.
- Alertas de cloro residual cuando los valores estan fuera del rango recomendado.

Tambien incluye tres pestañas de consulta:

- **Modulo I - Centros Poblados**: lista de centros registrados.
- **Modulo II - JASS**: lista de JASS registradas.
- **Modulo III - Cloracion**: lista de fichas de control de cloro.

Desde el panel principal tambien se puede acceder al boton **+ Registrar ficha**.

## 7. Gestion de usuarios

Disponible para el rol **Administrador**.

Ruta:

```text
Crear Usuario
```

### Registrar usuario

1. Ingresar a **Crear Usuario**.
2. Completar nombre, correo, contrasena y rol.
3. Si el rol es **Municipalidad**, seleccionar la municipalidad correspondiente.
4. Presionar **Crear usuario**.

El sistema valida que el correo no este repetido y que la contrasena tenga al menos 6 caracteres.

### Editar usuario

1. En la tabla **Usuarios registrados**, ubicar el usuario.
2. Presionar **Editar**.
3. Modificar los datos necesarios.
4. Presionar **Guardar cambios**.

Si no se desea cambiar la contrasena, se puede dejar el campo de contrasena vacio.

### Activar o desactivar usuario

1. En la tabla de usuarios, ubicar el registro.
2. Presionar el boton de cambio de estado.
3. El sistema activa o desactiva el acceso del usuario.

El usuario actual no puede desactivarse a si mismo.

## 8. Mantenimiento de centros poblados

Disponible para **Administrador** y **Municipalidad**.

Ruta:

```text
Mantenimiento > Centros Poblados
```

### Registrar centro poblado

1. Ingresar a **Centros Poblados**.
2. Escribir el nombre del centro poblado.
3. Seleccionar el distrito o municipalidad.
4. Presionar **Registrar**.

El sistema completa la provincia y departamento segun la municipalidad seleccionada.

### Buscar centro poblado

1. Usar el campo de busqueda.
2. Opcionalmente seleccionar un distrito.
3. Presionar **Buscar**.

Para quitar los filtros, presionar **Limpiar**.

### Editar centro poblado

1. Ubicar el centro poblado en la tabla.
2. Presionar **Editar**.
3. Modificar los datos.
4. Presionar **Actualizar**.

### Eliminar centro poblado

1. Ubicar el centro poblado.
2. Presionar **Eliminar**.
3. Confirmar la accion.

Si el centro poblado tiene JASS, sistemas de agua, fichas o solicitudes vinculadas, el sistema puede impedir la eliminacion.

### Ver detalle

El boton **Ver detalle** muestra informacion relacionada al centro poblado:

- JASS asociadas.
- Sistemas de agua.
- Registros de cloracion.
- Acceso a archivos PDF o adjuntos si existen.

## 9. Cuestionario de centro poblado

Ruta:

```text
Mantenimiento > Centros Poblados > Cuestionario
```

El cuestionario permite registrar informacion complementaria del centro poblado, como:

- Ubicacion geografica.
- Georreferenciacion.
- Personas entrevistadas.
- Informacion de viviendas.
- Lenguas predominantes.
- Servicios disponibles.
- Vias de acceso.
- Abastecimiento de agua.
- Disposicion sanitaria de excretas.
- Conductas sanitarias.
- Asistencia tecnica.

Para guardar la informacion, completar los campos necesarios y presionar **Guardar cuestionario**.

## 10. Mantenimiento de municipalidades

Disponible para el rol **Administrador**.

Ruta:

```text
Mantenimiento > Municipalidades
```

Funciones disponibles:

- Registrar municipalidad.
- Buscar municipalidad.
- Editar municipalidad.
- Eliminar municipalidad.

Campos principales:

- Nombre.
- Distrito.
- Provincia.
- Departamento.

## 11. Mantenimiento de JASS

Disponible para **Administrador** y **Municipalidad**.

Ruta:

```text
Mantenimiento > JASS
```

Funciones disponibles:

- Registrar JASS.
- Buscar JASS.
- Editar JASS.
- Eliminar JASS.

Para registrar una JASS se debe indicar:

- Nombre de la JASS.
- Centro poblado asociado.

## 12. Mantenimiento de sistemas de agua

Disponible para **Administrador** y **Municipalidad**.

Ruta:

```text
Mantenimiento > Sistemas de Agua
```

Funciones disponibles:

- Registrar sistema de agua.
- Buscar sistema de agua.
- Editar sistema de agua.
- Eliminar sistema de agua.

Campos principales:

- Nombre del sistema.
- Tipo de sistema.
- Centro poblado.
- Municipalidad, cuando corresponda.

## 13. Ficha tecnica de cloracion

Disponible para **Administrador**, **Municipalidad** y **Gobierno Regional**.

Ruta:

```text
Mantenimiento > Ficha Cloracion
```

La ficha tecnica permite registrar el control de cloro residual del sistema de abastecimiento.

Secciones principales:

- Ubicacion.
- Sistema de abastecimiento de agua para consumo humano.
- Medicion del cloro residual.
- Reporte de puntos de muestreo.
- Evidencias fotograficas.
- Observaciones y responsables.
- Archivo PDF.

### Registrar ficha

1. Ingresar a **Ficha Cloracion**.
2. Seleccionar o completar la informacion del centro poblado.
3. Completar los datos del sistema de agua.
4. Registrar las mediciones de cloro residual.
5. Agregar observaciones y responsables.
6. Adjuntar PDF si corresponde.
7. Presionar **Guardar ficha tecnica**.

Los archivos PDF se almacenan en:

```text
uploads/fichas/
```

Los adjuntos o evidencias se almacenan en:

```text
uploads/fichas/adjuntos/
```

## 14. Alertas de cloro residual

El sistema muestra alertas cuando el valor de cloro residual esta fuera del rango recomendado:

- **Bajo**: menor a 0.50 mg/L.
- **Alto**: mayor a 1.50 mg/L.

Estas alertas aparecen en el panel principal para facilitar el seguimiento de casos que requieren atencion.

Los limites 0.50 y 1.50 mg/L se consideran normales; una medicion vacia figura como Sin dato. La clasificacion corresponde al rango configurado en el software.

Para consultar el seguimiento, abrir **Alertas** (`alertas.php`), seleccionar estado, severidad o centro y presionar **Filtrar**. El boton **Atendida** cambia el estado de la alerta seleccionada. Las alertas se registran por medicion y se conservan aunque se atiendan; atenderlas no cambia el valor medido. Administrador, Gobierno Regional, Municipalidad y Supervisor pueden usar esta pantalla, con restriccion municipal cuando corresponde.

## 15. Solicitud de asistencia tecnica

Disponible para **Administrador** y **Municipalidad**.

Ruta:

```text
Solicitar Asistencia
```

### Registrar solicitud

1. Ingresar a **Solicitar Asistencia**.
2. Seleccionar el centro poblado.
3. Escribir el motivo de la asistencia.
4. Agregar una descripcion adicional si es necesario.
5. Presionar **Enviar solicitud**.

La solicitud queda registrada con estado **Pendiente**.

### Consultar solicitudes

En la misma pantalla se muestra la seccion **Mis solicitudes**, donde se visualiza:

- ID.
- Fecha.
- Centro poblado.
- Motivo.
- Estado.
- Fecha de atencion.

## 16. Gestion de asistencia tecnica

Disponible para **Administrador** y **Gobierno Regional**.

Ruta:

```text
Gestionar Asistencia
```

### Programar asistencia

1. Ingresar a **Gestionar Asistencia**.
2. Revisar la lista **Solicitudes recibidas**.
3. Ubicar una solicitud con estado **Pendiente**.
4. Ingresar fecha programada.
5. Ingresar hora programada.
6. Escribir zona o localizacion.
7. Agregar observaciones.
8. Presionar **Aceptar y agendar**.

La solicitud cambia a estado **En Proceso**.

La fecha y hora deben ser futuras. La persona que programa queda asignada como tecnico; la fecha de atencion se completa al finalizar. Solo Administrador puede usar **Rechazar solicitud** sobre una solicitud pendiente y debe indicar el motivo; queda en estado **Rechazada**.

En **Programaciones**, **Confirmar cita** cambia una cita programada o reprogramada a **Confirmada**. Para cambiar la agenda, ingresar la nueva fecha y hora futuras y presionar **Guardar reprogramacion**; queda **Reprogramada** y requiere nueva confirmacion.

### Finalizar atencion

1. Ir a la seccion **Programaciones**.
2. Ubicar la cita programada.
3. Presionar **Gestionar cita**.
4. Confirmar la accion.

La programacion queda como **Finalizada** y la solicitud como **Atendida**.

## 17. Reportes

Disponible para Administrador, Gobierno Regional, Municipalidad y Supervisor. Permite visualizar las mediciones por punto de muestreo y usar la impresion del navegador. Municipalidad solo consulta su ambito.

Ruta disponible en el proyecto:

```text
Reportes.php
```

Accion principal:

- Presionar **Imprimir** para generar una impresion o guardar como PDF desde el navegador.

Antes de imprimir, seleccionar fecha inicial, fecha final y centro poblado y presionar **Consultar**. La fecha final debe ser igual o posterior a la inicial. Se usa la fecha de muestreo y, cuando falta, la fecha de registro de la ficha. El resumen indica total de registros, bajos, normales, altos y sin dato; no equivale al numero de fichas porque una ficha tiene varios puntos.

### Mapa y puntos criticos

Abrir `mapa_monitoreo.php` para consultar los puntos con coordenadas registradas y el ranking de puntos criticos. Admite los mismos perfiles que Reportes. La vista usa una grilla de coordenadas local, sin calles ni cartografia externa. Una medicion sin GPS no puede representarse como ubicacion capturada.

### Registro desde la PWA

1. Abrir `http://localhost/sistema/mobile/index.html` desde el equipo servidor; en celular usar la direccion del servidor accesible por red.
2. Iniciar sesion con conexion y pulsar **Actualizar catalogos**.
3. Registrar la ficha y las mediciones de reservorio, primera vivienda, vivienda intermedia y ultima vivienda. Capturar GPS por punto cuando este disponible y adjuntar evidencias si corresponde.
4. Guardar offline y comprobar que la ficha queda pendiente.
5. Al recuperar conexion, pulsar **Sincronizar** y verificar la confirmacion del servidor para cada ficha.

Si un envio falla, conservar el pendiente y reintentar. No borrar los datos del navegador ni desinstalar la PWA mientras haya pendientes. GPS y funcionamiento offline mediante service worker requieren un contexto seguro: localhost en el equipo o HTTPS; una IP local con HTTP puede impedirlos. Un estado pendiente no acredita recepcion en el servidor. La guia detallada esta en `mobile/README.md`; el cliente Flutter tiene instrucciones propias en `flutter_app/ARRANQUE.md`.

### Adjuntos de ficha

Las fotografias admiten JPG o PNG; el formato de monitoreo admite PDF, JPG o PNG, y el campo PDF admite PDF. El limite de la aplicacion es 10 MB por archivo. Los limites del servidor pueden ser menores. Si una carga falla, revisar el mensaje y corregir el archivo antes de repetir; comprobar luego que la evidencia aparece vinculada a la ficha.

## 18. Recomendaciones de uso

- Registrar primero municipalidades.
- Registrar luego centros poblados.
- Asociar JASS y sistemas de agua a cada centro poblado.
- Registrar fichas de cloracion periodicamente.
- Revisar las alertas del panel principal.
- Solicitar asistencia tecnica cuando exista una incidencia o necesidad de soporte.
- Gestionar y cerrar las asistencias para mantener actualizado el estado de atencion.

## 19. Problemas frecuentes

### No puedo iniciar sesion

Verificar que:

- El correo este registrado.
- La contrasena sea correcta.
- El usuario este activo.
- El usuario tenga un rol asignado.

### No aparece un centro poblado

Verificar que:

- El centro poblado este registrado.
- El filtro de busqueda no este limitando los resultados.
- El usuario Municipalidad pertenezca a la municipalidad correspondiente.

### No puedo eliminar un registro

Puede ocurrir cuando el registro tiene informacion relacionada, como JASS, sistemas de agua, fichas o solicitudes. En ese caso, primero se deben revisar las dependencias.

### No se sube un PDF

Verificar que:

- El archivo sea PDF.
- El archivo no supere el limite permitido.
- La carpeta de cargas tenga permisos de escritura.

### Se muestran caracteres extranos

Verificar que:

- La base de datos use codificacion UTF-8 o utf8mb4.
- Los archivos PHP esten guardados en UTF-8.
- El navegador este interpretando correctamente la pagina.

## 20. Flujo general recomendado

1. Ingresar al sistema.
2. Crear usuarios segun el rol que corresponda.
3. Registrar municipalidades.
4. Registrar centros poblados.
5. Registrar JASS.
6. Registrar sistemas de agua.
7. Completar cuestionarios.
8. Registrar fichas de cloracion.
9. Revisar alertas de cloro residual.
10. Solicitar asistencia tecnica si corresponde.
11. Programar y gestionar asistencias.
12. Cerrar sesion al finalizar.

## 21. Glosario

| Termino | Descripcion |
| --- | --- |
| SGMCR | Sistema de Gestion de Cloro Residual. |
| DATASS | Diagnostico sobre abastecimiento de agua y saneamiento en el ambito rural. |
| JASS | Junta Administradora de Servicios de Saneamiento. |
| Centro poblado | Localidad registrada dentro del sistema. |
| Cloro residual | Concentracion de cloro presente en el agua luego del proceso de desinfeccion. |
| Asistencia tecnica | Atencion programada para brindar soporte o seguimiento a un centro poblado. |

