# Estructura del codigo

## Puntos de entrada

Las paginas PHP de la raiz mantienen sus URL actuales. Cada una autentica al
usuario y usa los servicios compartidos de `includes/`. `api/index.php` es el
enrutador HTTP de la API; `mobile/` contiene la PWA y `flutter_app/` el cliente
Flutter.

Los archivos `Gestionar_Usuario.php`, `Gestionar_Roles.php` y
`Generar_Alertas.php` son entradas de compatibilidad. `Conexion2.php` carga la
conexion principal de `conexion.php`, sin duplicar su configuracion.

## Servicios compartidos

| Archivo | Responsabilidad |
| --- | --- |
| `includes/helpers.php` | Carga compatible de utilidades web y permisos |
| `includes/html.php` | Escapado HTML |
| `includes/auth.php` | Sesion, cuenta activa y roles |
| `includes/permissions.php` | Ambito territorial y propiedad de fichas |
| `includes/csrf.php` | Tokens de formularios |
| `includes/alerts.php` | Origen y cierre autorizado de alertas |
| `includes/evidence.php` | Autorizacion y descarga de evidencias |
| `includes/chlorine.php` | Limites de cloro y generacion de alertas |
| `includes/asistencia.php` | Programacion y atencion de visitas |
| `includes/selector_tecnico.php` | Fragmento de vista para asignar tecnicos |
| `includes/schema.php` | Funciones de migracion del esquema |

`includes/phase1.php` conserva la entrada historica de las reglas de cloro y
las migraciones. Incluirlo define funciones; no ejecuta una migracion.

## API

`includes/api.php` carga las dependencias y los siguientes modulos:

| Modulo | Responsabilidad |
| --- | --- |
| `includes/api/http.php` | Respuestas, entrada, rutas y validadores compartidos |
| `includes/api/auth.php` | Bearer token, identidad y comprobaciones de acceso |
| `includes/api/catalogs.php` | Centros poblados, sistemas de agua y JASS |
| `includes/api/monitoring.php` | Alertas, reportes, indicadores y mapa |
| `includes/api/sync.php` | Registro de fichas, evidencias y sincronizacion |

Las paginas y herramientas deben cargar los puntos de entrada compartidos con
`require_once` cuando puedan incluirse mas de una vez. Los modulos internos se
cargan desde esos puntos de entrada para mantener un orden de dependencias unico.

## Migraciones y verificacion

Desde la raiz del proyecto:

```powershell
& C:\wamp64\bin\php\php8.3.28\php.exe tools/migrate_web.php
powershell -NoProfile -ExecutionPolicy Bypass -File tools/check.ps1
```

El primer comando actualiza el esquema existente. El segundo revisa la sintaxis
PHP y ejecuta las pruebas web y API en bases temporales. Requiere MySQL y un
usuario local con permiso para crear y eliminar esas bases; las pruebas usan
el puerto 3307 por defecto, configurable mediante `SGMCR_TEST_PORT`.

El verificador no sustituye la revision visual de las pantallas ni las pruebas
del cliente Flutter o de los flujos sin conexion de la PWA.

## Documentacion y archivos de trabajo

`docs/matriz_permisos_datass.md` es el contrato de autorizacion.
`tools/` contiene utilidades de mantenimiento y pruebas. Los informes,
versiones documentales, capturas y renders se conservan en
`archivo_documental/`, junto con los scripts historicos de edicion documental.
Su registro `movimientos_*.csv` relaciona las rutas originales con las nuevas.
El manual vigente permanece en la raiz. El archivo documental no se sirve por
HTTP; se consulta desde el sistema de archivos.
