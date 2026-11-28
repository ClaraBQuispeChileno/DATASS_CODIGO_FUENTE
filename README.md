# Sistema de Gestion de Cloro Residual

La organizacion interna y los comandos de verificacion estan documentados en
[Estructura del codigo](docs/estructura_codigo.md).

Para instalar fuera de WAMP, consulta [Despliegue en la nube](docs/despliegue_nube.md).

Los informes, versiones de documentos y renders estan en
[Archivo documental](archivo_documental/README.md), con un registro de sus rutas originales.

Aplicacion web en PHP y MySQL para registrar, consultar y administrar informacion de centros poblados, JASS, municipalidades, sistemas de agua, fichas de control de cloro residual y solicitudes de asistencia tecnica.

El sistema esta orientado al seguimiento del abastecimiento de agua y saneamiento en el ambito rural, usando una interfaz tipo DATASS con autenticacion por roles.

## Tabla de contenido

- [Caracteristicas principales](#caracteristicas-principales)
- [Tecnologias utilizadas](#tecnologias-utilizadas)
- [Requisitos](#requisitos)
- [Instalacion y ejecucion local](#instalacion-y-ejecucion-local)
- [Configuracion de base de datos](#configuracion-de-base-de-datos)
- [Acceso al sistema](#acceso-al-sistema)
- [Roles y permisos](#roles-y-permisos)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Modulos del sistema](#modulos-del-sistema)
- [Flujo de trabajo recomendado](#flujo-de-trabajo-recomendado)
- [Seguridad aplicada](#seguridad-aplicada)
- [Solucion de problemas](#solucion-de-problemas)

## Caracteristicas principales

- Inicio de sesion con verificacion de credenciales.
- Actores oficiales del SAD: Administrador, Técnico, Usuario externo y Supervisor. La web conserva perfiles heredados cuya alineacion esta pendiente.
- Dashboard con resumen de centros poblados, municipalidades, JASS, sistemas de agua y fichas de cloracion.
- Mantenimiento de centros poblados con busqueda, registro, edicion, eliminacion, detalle y cuestionario.
- Mantenimiento de municipalidades, JASS y sistemas de agua.
- Registro de fichas tecnicas de control de cloro residual.
- Carga opcional de archivos PDF para fichas tecnicas.
- Solicitud y gestion de asistencias tecnicas.
- Proteccion CSRF en formularios principales.
- Escapado de salida HTML mediante helper `e()`.
- Uso de consultas preparadas con `mysqli`.

## Tecnologias utilizadas

- PHP 8.x
- MySQL / MariaDB
- HTML5
- CSS3
- JavaScript
- WAMP Server
- phpMyAdmin

## Requisitos

Para ejecutar el proyecto localmente se recomienda:

- WAMP Server, XAMPP o entorno equivalente.
- PHP 8.0 o superior.
- MySQL 8.x o MariaDB compatible.
- Navegador web moderno.
- Git, opcional para clonar el repositorio.

## Instalacion y ejecucion local

1. Clonar el repositorio o copiar el proyecto dentro del directorio web de WAMP:

   ```bash
   git clone https://github.com/diegochara2019065026/SistemaGestionCloroResidual.git sistema
   ```

2. Ubicar la carpeta del proyecto en:

   ```text
   C:\wamp64\www\sistema
   ```

3. Iniciar los servicios de WAMP:

   - Apache
   - MySQL

4. Crear e importar la base de datos desde phpMyAdmin.

5. Abrir el sistema en el navegador:

   ```text
   http://localhost/sistema/login.php
   ```

## Configuracion de base de datos

El archivo de conexion principal es:

```text
conexion.php
```

La configuracion actual usa los valores por defecto de WAMP:

```php
$host = "localhost";
$usuario = "root";
$password = "";
$base_de_datos = "sgmcr";
```

Si tu MySQL tiene contrasena, modifica `$password` en `conexion.php`.

### Importar la base de datos

1. Abrir phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

2. Crear una base de datos llamada:

   ```text
   sgmcr
   ```

3. Seleccionar la base de datos `sgmcr`.

4. Ir a la pestana **Importar**.

5. Seleccionar el archivo:

   ```text
   sgmcr (2).sql
   ```

6. Ejecutar la importacion.

7. Ejecutar la migracion web y movil desde la terminal con el PHP de WAMP que tenga mysqli habilitado:

   ```powershell
   & C:\wamp64\bin\php\php8.3.28\php.exe tools/migrate_web.php
   ```

Las solicitudes y fichas nuevas requieren un sistema de agua del centro. El tecnico asignado registra la atencion desde **Mis visitas** y selecciona una ficha propia sincronizada de ese mismo sistema. Los registros historicos sin sistema conservan su historial y no pueden usarse para cerrar una visita hasta que se revise su vinculo. Actualiza la PWA antes de registrar fichas nuevas.

En instalaciones existentes, ejecutar solo esta migracion. El dump SQL contiene DROP TABLE y se reserva para bases nuevas. Las pantallas y la API requieren el esquema migrado; no modifican tablas durante las solicitudes.

El rango compartido de cloro se define en `includes/phase1.php`: 0.50 a 1.50 mg/L, ambos limites incluidos. Las alertas se generan por medicion y conservan su estado de atencion. Reportes muestra cada punto de muestreo y permite filtrar por fecha de muestreo y centro poblado.

La gestion de asistencia permite programar, confirmar, reprogramar y finalizar citas. La fecha de atencion se completa al finalizar. Las rutas antiguas `Gestionar_Usuario.php`, `Gestionar_Roles.php` y `Generar_Alertas.php` conducen a los modulos actuales protegidos.

## Acceso al sistema

El sistema inicia en:

```text
http://localhost/sistema/login.php
```

La autenticacion usa `password_verify()`, por lo que las contrasenas guardadas deben estar cifradas con `password_hash()`.

Si necesitas crear un usuario administrador inicial, puedes generar un hash desde la terminal:

```bash
php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
```

Luego inserta el usuario en la tabla `usuarios`, usando el hash generado:

```sql
INSERT INTO usuarios (nombre, correo, contrasena, rol_id, estado)
VALUES ('Administrador', 'admin@example.com', 'PEGA_AQUI_EL_HASH_GENERADO', 1, 1);
```

Despues podras iniciar sesion con:

- Correo: `admin@example.com`
- Contrasena: `admin123`

> Recomendacion: cambia estos datos despues del primer ingreso.

## Roles y permisos

El SAD define exactamente cuatro actores oficiales:

| Rol | Descripcion | Accesos principales |
| --- | --- | --- |
| Administrador | Administracion y evaluacion | Gestionar usuarios y roles, centros poblados, prestadores y sistemas; configurar puntos; evaluar, aprobar o rechazar solicitudes y programar visitas |
| Técnico | Registro y atencion en campo | Actualizar prestadores y sistemas dentro de su ambito; registrar fichas, mediciones, GPS y evidencias; registrar la asistencia realizada y sincronizar pendientes |
| Usuario externo | Registro y solicitud de apoyo | Actualizar prestadores y sistemas dentro de su ambito; registrar fichas y mediciones, solicitar asistencia y sincronizar pendientes |
| Supervisor | Seguimiento y consulta | Consultar alertas, historial, reportes, estadisticas, puntos criticos y ubicaciones segun autorizacion |

Esta tabla describe las responsabilidades oficiales del SAD. Municipalidad y Gobierno Regional son nombres de perfiles heredados del codigo, no actores adicionales del SAD. No se establece una equivalencia automatica con Usuario externo, Técnico o Supervisor. Municipalidad tambien identifica una entidad territorial y JASS representa un prestador del servicio; ambas entidades permanecen en el modelo de datos.

### Permisos implementados y alineacion pendiente

La web todavia autoriza Municipalidad para centros, JASS, sistemas, fichas y solicitudes dentro de su municipalidad; Gobierno Regional para fichas y gestion de citas; y ambos perfiles, junto con Administrador y Supervisor, para alertas, reportes y mapa. Técnico y Usuario externo existen en las migraciones, pero sus accesos web no sustituyen automaticamente esos perfiles heredados. Cada ruta aplica sus controles de servidor.

Queda pendiente adaptar permisos, formularios y cuentas a los cuatro actores oficiales. En particular, la evaluacion y programacion corresponden a Administrador en el SAD; Gobierno Regional aun puede programar en la web. Las menciones a perfiles heredados en los modulos siguientes describen el funcionamiento comprobado del codigo, no la lista oficial de actores. Esta revision documental no migra cuentas ni modifica autorizaciones.

Los permisos se controlan desde `includes/helpers.php` con funciones como:

- `require_login()`
- `require_admin()`
- `require_any_role()`
- `has_role()`
- `has_any_role()`

## Estructura del proyecto

```text
sistema/
|-- conexion.php
|-- login.php
|-- logout.php
|-- dashboard.php
|-- crear_usuario.php
|-- mantenimiento_centros.php
|-- cuestionario_centro.php
|-- detalle_centro.php
|-- mantenimiento_municipalidades.php
|-- mantenimiento_jass.php
|-- mantenimiento_sistemas_agua.php
|-- mantenimiento_ficha.php
|-- solicitar_asistencia.php
|-- gestionar_asistencia.php
|-- dashboard.css
|-- login.css
|-- registro.css
|-- includes/
|   `-- helpers.php
|-- data/
|   `-- migracion_centros_municipalidad.sql
`-- uploads/
    `-- fichas/
```

## Modulos del sistema

### Login

Archivo principal:

```text
login.php
```

Permite autenticar usuarios mediante correo y contrasena. Si las credenciales son correctas, crea la sesion y redirige al dashboard.

### Dashboard

Archivo principal:

```text
dashboard.php
```

Muestra indicadores generales del sistema:

- Total de centros poblados.
- Total de municipalidades.
- Total de JASS.
- Total de sistemas de agua.
- Total de fichas de cloracion.

Tambien muestra listados organizados por modulos:

- Modulo I: Centros poblados.
- Modulo II: JASS.
- Modulo III: Cloracion.

### Gestion de usuarios

Archivo principal:

```text
crear_usuario.php
```

Disponible para el rol Administrador. Permite registrar usuarios nuevos, asignar roles y visualizar usuarios registrados.

### Centros poblados

Archivos principales:

```text
mantenimiento_centros.php
detalle_centro.php
cuestionario_centro.php
```

Permite registrar, buscar, editar, eliminar y consultar centros poblados. Tambien incluye un cuestionario asociado al centro poblado.

### Municipalidades

Archivo principal:

```text
mantenimiento_municipalidades.php
```

Permite administrar municipalidades y su relacion con la informacion territorial del sistema.

### JASS

Archivo principal:

```text
mantenimiento_jass.php
```

Permite registrar y administrar Juntas Administradoras de Servicios de Saneamiento vinculadas a centros poblados.

### Sistemas de agua

Archivo principal:

```text
mantenimiento_sistemas_agua.php
```

Permite registrar sistemas de agua y asociarlos a un centro poblado.

### Ficha tecnica de cloracion

Archivo principal:

```text
mantenimiento_ficha.php
```

Permite registrar informacion de control de cloro residual:

- Ubicacion.
- Sistema de abastecimiento.
- Medicion en reservorio.
- Medicion en red de distribucion.
- Observaciones.
- Responsables.
- PDF escaneado opcional.

Los archivos PDF se almacenan en:

```text
uploads/fichas/
```

### Solicitud de asistencia tecnica

Archivo principal:

```text
solicitar_asistencia.php
```

Disponible para Administrador y Municipalidad. Permite registrar solicitudes de asistencia tecnica para un centro poblado y consultar el estado de solicitudes realizadas.

### Gestion de asistencia tecnica

Archivo principal:

```text
gestionar_asistencia.php
```

Disponible para Administrador y Gobierno Regional. Permite revisar solicitudes, aceptarlas y programarlas con fecha, hora, tecnico asignado, zona y observaciones.

El usuario que programa queda asignado como tecnico. Se exige fecha y hora futuras. Las citas pueden confirmarse, reprogramarse y finalizarse. Solo Administrador puede rechazar solicitudes pendientes indicando el motivo.

### Alertas reportes y mapa

- `alertas.php`: filtra por estado, severidad y centro; permite marcar una alerta como Atendida. Las alertas se conservan en la base por medicion.
- `Reportes.php`: consulta `ficha_tecnica` y `ficha_red_distribucion`, filtra por fechas de muestreo y centro y resume valores bajos, normales, altos y sin dato. Permite imprimir desde el navegador.
- `mapa_monitoreo.php`: representa coordenadas GPS y puntos criticos en una grilla local; no es un mapa con cartografia o calles.

Estos tres modulos admiten Administrador, Gobierno Regional, Municipalidad y Supervisor. Municipalidad conserva su restriccion territorial. El rango del software es 0.50 a 1.50 mg/L inclusive; un valor ausente no se interpreta como cero. Este rango describe la configuracion del proyecto y no acredita por si mismo cumplimiento normativo.

### Canal movil y API

La PWA se abre en `http://localhost/sistema/mobile/index.html`. Permite descargar catalogos, guardar fichas en IndexedDB, capturar GPS cuando el navegador lo autoriza y sincronizar pendientes. El primer acceso y la descarga de catalogos requieren conexion. En un celular, `localhost` apunta al propio telefono: usar el servidor accesible por red y HTTPS para GPS y service worker.

La API se encuentra en `api/index.php?route=...`, usa JSON y tokens Bearer. Los reintentos de fichas usan `client_uuid` para evitar duplicados. Consultar [API](API_FASE2.md), [PWA](mobile/README.md) y [backend movil](docs/api_backend_movil_sgmcr.md). Existe ademas un cliente Flutter en `flutter_app/`; su arranque y prueba offline se describen en [Arranque Flutter](flutter_app/ARRANQUE.md) y [Prueba offline](flutter_app/PRUEBA_OFFLINE.md).

La presencia de estos componentes no demuestra que se hayan aprobado las metas del SAD. Quedan por acreditar mediante pruebas la conservacion total ante fallos, los cuatro puntos completos por ficha, los permisos por actor, la disponibilidad y los objetivos de carga. Las cifras de rendimiento del SAD son metas, no resultados medidos.

## Flujo de trabajo recomendado

1. Iniciar sesion como Administrador.
2. Registrar usuarios segun el rol que corresponda.
3. Registrar municipalidades y luego centros poblados.
4. Registrar JASS y sistemas de agua asociados a los centros.
5. Completar cuestionarios y fichas tecnicas de cloracion.
6. Segun el SAD, Usuario externo solicita asistencia; el acceso web actual usa Municipalidad o Administrador hasta completar la alineacion.
7. Segun el SAD, Administrador evalua y programa, y Técnico registra la atencion. Revisar los permisos implementados antes de operar la web.

## Seguridad aplicada

El proyecto incluye varias medidas basicas de seguridad:

- Sesiones PHP para controlar el acceso.
- Regeneracion del ID de sesion despues del login.
- Hash de contrasenas con `password_hash()`.
- Verificacion de contrasenas con `password_verify()`.
- Validacion de correos con `filter_var()`.
- Consultas preparadas para reducir riesgo de inyeccion SQL.
- Escape de salida HTML con `htmlspecialchars()`.
- Token CSRF en formularios de registro, edicion y gestion.
- Validacion de archivos PDF subidos.

## Solucion de problemas

### Error de conexion a la base de datos

Verifica que:

- MySQL este iniciado.
- La base de datos `sgmcr` exista.
- El usuario y contrasena de `conexion.php` coincidan con tu entorno local.
- El archivo SQL haya sido importado correctamente.

### No puedo iniciar sesion

Revisa que:

- El correo exista en la tabla `usuarios`.
- La contrasena este almacenada como hash compatible con `password_verify()`.
- El usuario tenga un rol valido en la tabla `roles`.

### No se sube el PDF de la ficha tecnica

Revisa que:

- El archivo sea PDF.
- El archivo no supere 10 MB.
- La carpeta `uploads/fichas/` exista o tenga permisos de escritura.

### Los textos aparecen con caracteres extranos

Verifica que:

- La base de datos este en `utf8mb4`.
- Las tablas usen una colacion compatible, por ejemplo `utf8mb4_unicode_ci`.
- Los archivos PHP esten guardados en UTF-8.

## Estado del proyecto

Proyecto academico en desarrollo con web PHP, API, PWA y cliente Flutter. Revision documental: 19/10/2026. El manual operativo mantenido en este repositorio es [MANUAL_USUARIO.md](MANUAL_USUARIO.md); la copia DOCX debe regenerarse y revisarse antes de distribuirse como equivalente.

### Verificacion y compatibilidad

Las pruebas de integracion existentes son `tools/test_web.php` y `tools/test_mobile_api.php`. Crean bases temporales y usan el puerto de `SGMCR_TEST_PORT` (3307 por defecto); requieren un servidor MySQL de pruebas y permisos para crear y eliminar bases. No confundir su ejecucion con la migracion de la instalacion.

| Entorno | Comprobacion requerida | Estado documental |
| --- | --- | --- |
| Chrome, Edge y Firefox | Login, ficha, adjuntos, alertas, filtros e impresion | Versiones y resultados pendientes de registrar |
| PWA en celular | HTTPS, GPS autorizado/denegado, guardado sin red y reintento | Pendiente matriz de dispositivos y resultados |
| Flutter Android | Registro, reinicio offline y sincronizacion | Consultar guias del cliente; pendiente acta de aceptacion |

Para un ensayo reproducible, crear cuentas de prueba por rol y dos municipalidades con centros distintos; usar datos ficticios, cuatro mediciones (0.49, 0.50, 1.50 y 1.51 mg/L), una evidencia valida y otra rechazada. Registrar version, navegador/dispositivo, pasos, resultado y evidencia. No usar las cuentas incluidas en el dump como credenciales de prueba conocidas.

La estructura principal incluye tambien `api/`, `mobile/`, `flutter_app/`, `docs/`, `includes/phase1.php`, `includes/api.php`, `includes/asistencia.php`, `tools/migrate_web.php`, `alertas.php`, `Reportes.php` y `mapa_monitoreo.php`. El dump de instalacion nueva es `sgmcr (2).sql` en la raiz; `data/sgmcr (1).sql` es una copia anterior y no es la base de instalacion documentada.

## Autor

Diego Chara 

Jhon Franklin Mamani Peñasco

Soledad Maltrain Yañez

Universidad Privada de Tacna - FAING EPIS
