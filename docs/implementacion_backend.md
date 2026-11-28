# Implementacion del backend movil

Se completo la base PHP existente sin reemplazar la PWA ni las paginas web.

## Disponible

- API Bearer con login, logout, catalogos y fichas.
- Rutas originales y alias versionado `/api/v1`.
- `GET /api/v1/catalogos/bootstrap` con centros, sistemas, JASS y limites configurados.
- Cuatro mediciones por ficha con GPS opcional y validacion numerica.
- UUID de ficha obligatorio, reintentos idempotentes y respuesta 409 si cambia el contenido.
- `POST /api/v1/sync/push` o `/api/sync/fichas`, con resultados independientes por ficha.
- Evidencias PDF/PNG/JPEG con MIME comprobado, limite de 10 MB, hash y limpieza ante rollback.
- Alertas persistidas por medicion, con indice unico que evita repetirlas.
- `GET /api/v1/alertas` con estado, centro_id, page y per_page.
- `PATCH /api/v1/alertas/{id}` con estado Pendiente o Atendida para administrador/supervisor.
- Usuarios externos y tecnicos limitados a centros asignados en usuario_centros_poblados.

Los limites 0.50 y 1.50 son la configuracion actual del proyecto, no una validacion normativa.
La cola local de la PWA conserva pendientes y sincronizados; el servidor confirma Procesada
o devuelve error/conflicto sin borrar la cola local.

## Aplicacion en WAMP

Con MySQL iniciado, ejecutar desde la raiz:

```powershell
& C:\wamp64\bin\php\php8.3.28\php.exe tools/migrate_mobile.php
```

La migracion conserva tablas y registros. Cambia el indice de alertas de ficha a medicion;
las alertas historicas quedan conservadas con medicion_id nulo y origen Sistema.
El backend tambien verifica el esquema al recibir peticiones, por compatibilidad con las
paginas actuales. En despliegues posteriores conviene ejecutar migraciones exclusivamente por CLI.

## Verificacion

`tools/test_mobile_api.php` crea una base aleatoria en una instancia de pruebas MySQL
en el puerto 3307 (configurable con SGMCR_TEST_PORT), importa el dump alli, prueba el
flujo y elimina unicamente esa base temporal. Nunca usa conexion.php.

```powershell
& C:\wamp64\bin\php\php8.3.28\php.exe tools/test_mobile_api.php
```

## Pendiente de una siguiente etapa

Refresh tokens, descargas incrementales con cursor y bajas, GPS obligatorio segun politica,
vinculo formal ficha-sistema-punto, bitacora de cambios de alertas y almacenamiento de fotos
fuera de la carpeta publica. La migracion sobre la base operativa requiere MySQL disponible.
