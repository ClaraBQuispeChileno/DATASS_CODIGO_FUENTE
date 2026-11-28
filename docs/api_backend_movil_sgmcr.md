# Diagnostico y diseno backend API movil SGMCR

## 1. Contexto revisado

Se reviso el SAD del sistema movil de monitoreo y trazabilidad de calidad de agua y la aplicacion PHP/MySQL existente en este repositorio. El SAD plantea una arquitectura web/movil con API REST, captura GPS por medicion, fotografias opcionales, almacenamiento local, sincronizacion posterior y control de duplicados. La aplicacion actual cubre la gestion web basica con sesiones PHP, formularios, MySQL y carga de adjuntos.

## 2. Brecha principal

La brecha no esta en registrar fichas, sino en separar el dominio para soportar clientes moviles offline:

- El registro de fichas vive en `mantenimiento_ficha.php` como formulario web y no como servicio reutilizable.
- Las mediciones se guardan en `ficha_red_distribucion`, pero no tienen latitud, longitud, precision, UUID movil, estado de sincronizacion ni relacion directa con un punto de muestreo configurado.
- `ficha_tecnica` duplica la primera medicion en columnas propias y al mismo tiempo guarda mediciones detalle en `ficha_red_distribucion`.
- Las alertas de cloro se calculan en el dashboard mediante consultas sobre `ficha_tecnica.cloro_residual_mgL`; no se persisten por medicion ni se deduplican.
- Los adjuntos existen en `ficha_adjuntos`, pero estan asociados a la ficha completa; falta asociarlos opcionalmente a una medicion y registrar UUID/estado de sincronizacion.
- No existe API REST versionada ni autenticacion token para app movil; se usa sesion PHP de navegador.
- No existe bitacora de sincronizacion ni control de idempotencia para reintentos moviles.

## 3. Modelo propuesto

Mantener las tablas actuales para compatibilidad web, pero agregar campos/tablas que permitan evolucionar sin romper pantallas existentes.

### 3.1 Cambios en ficha_tecnica

Agregar metadatos de origen movil y sincronizacion:

```sql
ALTER TABLE ficha_tecnica
  ADD COLUMN uuid_movil CHAR(36) NULL AFTER id,
  ADD COLUMN origen ENUM('web','movil') NOT NULL DEFAULT 'web' AFTER uuid_movil,
  ADD COLUMN estado_sync ENUM('pendiente','sincronizado','conflicto','error') NOT NULL DEFAULT 'sincronizado' AFTER origen,
  ADD COLUMN dispositivo_uuid CHAR(36) NULL AFTER estado_sync,
  ADD COLUMN creado_por INT NULL AFTER dispositivo_uuid,
  ADD COLUMN fecha_creacion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER creado_por,
  ADD COLUMN fecha_actualizacion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER fecha_creacion,
  ADD UNIQUE KEY uq_ficha_uuid_movil (uuid_movil),
  ADD KEY idx_ficha_sync (estado_sync, fecha_actualizacion),
  ADD KEY idx_ficha_creado_por (creado_por);
```

Notas:

- `uuid_movil` permite idempotencia cuando el movil reintenta enviar la misma ficha.
- `estado_sync` representa el estado central del registro recibido. En el dispositivo puede existir el mismo enum local.
- `creado_por` debe apuntar a `usuarios.id` cuando se quiera cerrar trazabilidad de autoria.

### 3.2 Cambios en ficha_red_distribucion

Convertir la medicion en la unidad real de trazabilidad:

```sql
ALTER TABLE ficha_red_distribucion
  ADD COLUMN uuid_movil CHAR(36) NULL AFTER id,
  ADD COLUMN punto_muestreo_id INT NULL AFTER ficha_id,
  ADD COLUMN latitud DECIMAL(10,8) NULL AFTER cloro_residual_mgL,
  ADD COLUMN longitud DECIMAL(11,8) NULL AFTER latitud,
  ADD COLUMN precision_m DECIMAL(8,2) NULL AFTER longitud,
  ADD COLUMN gps_capturado_en DATETIME NULL AFTER precision_m,
  ADD COLUMN estado_sync ENUM('pendiente','sincronizado','conflicto','error') NOT NULL DEFAULT 'sincronizado' AFTER gps_capturado_en,
  ADD COLUMN hash_contenido CHAR(64) NULL AFTER estado_sync,
  ADD COLUMN fecha_creacion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER hash_contenido,
  ADD UNIQUE KEY uq_medicion_uuid_movil (uuid_movil),
  ADD UNIQUE KEY uq_medicion_ficha_numero (ficha_id, numero),
  ADD KEY idx_medicion_punto (punto_muestreo_id),
  ADD KEY idx_medicion_gps (latitud, longitud),
  ADD KEY idx_medicion_cloro_fecha (cloro_residual_mgL, fecha_muestreo);
```

Validaciones recomendadas:

- `latitud` entre -90 y 90.
- `longitud` entre -180 y 180.
- `precision_m` positiva y razonable, por ejemplo hasta 9999.99.
- Cuatro mediciones esperadas por ficha, segun el SAD: reservorio, primera vivienda, vivienda intermedia y ultima vivienda.

### 3.3 Adjuntos/evidencias

Extender adjuntos para trazabilidad movil:

```sql
ALTER TABLE ficha_adjuntos
  ADD COLUMN uuid_movil CHAR(36) NULL AFTER id,
  ADD COLUMN medicion_id INT NULL AFTER ficha_id,
  ADD COLUMN tipo_evidencia ENUM('foto','formato','pdf','otro') NOT NULL DEFAULT 'otro' AFTER categoria,
  ADD COLUMN estado_sync ENUM('pendiente','sincronizado','error') NOT NULL DEFAULT 'sincronizado' AFTER tipo_evidencia,
  ADD COLUMN hash_archivo CHAR(64) NULL AFTER estado_sync,
  ADD UNIQUE KEY uq_adjunto_uuid_movil (uuid_movil),
  ADD KEY idx_adjunto_medicion (medicion_id),
  ADD KEY idx_adjunto_hash (hash_archivo);
```

Y agregar FK no destructiva:

```sql
ALTER TABLE ficha_adjuntos
  ADD CONSTRAINT fk_adjuntos_medicion
  FOREIGN KEY (medicion_id) REFERENCES ficha_red_distribucion(id)
  ON DELETE SET NULL ON UPDATE CASCADE;
```

### 3.4 Alertas persistidas

La tabla `alertas` debe apuntar formalmente a mediciones y deduplicar por regla:

```sql
ALTER TABLE alertas
  ADD COLUMN tipo ENUM('CLORO_BAJO','CLORO_ALTO','GPS_INVALIDO','SYNC_CONFLICTO') NOT NULL DEFAULT 'CLORO_BAJO' AFTER medicion_id,
  ADD COLUMN severidad ENUM('baja','media','alta') NOT NULL DEFAULT 'media' AFTER tipo,
  ADD COLUMN regla_codigo VARCHAR(50) NULL AFTER severidad,
  ADD COLUMN valor_detectado DECIMAL(8,2) NULL AFTER regla_codigo,
  ADD COLUMN umbral_min DECIMAL(8,2) NULL AFTER valor_detectado,
  ADD COLUMN umbral_max DECIMAL(8,2) NULL AFTER umbral_min,
  ADD COLUMN atendida_por INT NULL AFTER estado,
  ADD COLUMN fecha_atencion DATETIME NULL AFTER atendida_por,
  ADD UNIQUE KEY uq_alerta_medicion_regla (medicion_id, regla_codigo),
  ADD KEY idx_alertas_estado_fecha (estado, fecha_alerta),
  ADD KEY idx_alertas_tipo (tipo);

ALTER TABLE alertas
  ADD CONSTRAINT fk_alertas_medicion
  FOREIGN KEY (medicion_id) REFERENCES ficha_red_distribucion(id)
  ON DELETE CASCADE ON UPDATE CASCADE;
```

Regla inicial:

- Bajo: `cloro_residual_mgL < 0.50`.
- Alto: `cloro_residual_mgL > 1.50`.
- Dedupe: una alerta por `medicion_id + regla_codigo`.

### 3.5 Dispositivos y sincronizacion

Agregar tablas nuevas:

```sql
CREATE TABLE dispositivos_moviles (
  id INT NOT NULL AUTO_INCREMENT,
  uuid CHAR(36) NOT NULL,
  usuario_id INT NOT NULL,
  nombre VARCHAR(100) NULL,
  plataforma ENUM('android','ios','otro') NOT NULL DEFAULT 'android',
  app_version VARCHAR(30) NULL,
  ultimo_sync DATETIME NULL,
  estado ENUM('activo','bloqueado') NOT NULL DEFAULT 'activo',
  fecha_creacion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dispositivo_uuid (uuid),
  KEY idx_dispositivo_usuario (usuario_id),
  CONSTRAINT fk_dispositivo_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE sync_lotes (
  id INT NOT NULL AUTO_INCREMENT,
  uuid_lote CHAR(36) NOT NULL,
  dispositivo_id INT NOT NULL,
  usuario_id INT NOT NULL,
  estado ENUM('recibido','procesado','parcial','error') NOT NULL DEFAULT 'recibido',
  total_registros INT NOT NULL DEFAULT 0,
  procesados INT NOT NULL DEFAULT 0,
  errores INT NOT NULL DEFAULT 0,
  error_json JSON NULL,
  recibido_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  procesado_en DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sync_lote_uuid (uuid_lote),
  KEY idx_sync_lotes_dispositivo (dispositivo_id, recibido_en),
  CONSTRAINT fk_sync_lotes_dispositivo
    FOREIGN KEY (dispositivo_id) REFERENCES dispositivos_moviles(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_sync_lotes_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
);
```

## 4. API REST propuesta

Base: `/api/v1`.

### 4.1 Autenticacion

- `POST /auth/login`
  - Entrada: correo, contrasena, dispositivo_uuid, app_version.
  - Salida: access_token, refresh_token, usuario, roles, permisos, centros habilitados.
- `POST /auth/refresh`
- `POST /auth/logout`

Usar token Bearer para movil y mantener sesiones PHP para web durante la transicion.

### 4.2 Catalogos para offline

- `GET /catalogos/bootstrap`
  - centros poblados, municipalidades, JASS, sistemas de agua, puntos de muestreo, reglas de alerta, version de catalogo.
- `GET /catalogos/cambios?since=...`
  - sincronizacion incremental.

### 4.3 Fichas y mediciones

- `GET /fichas?centro_id=&desde=&hasta=&page=&per_page=`
- `GET /fichas/{id}`
- `POST /fichas`
  - Crea ficha web/movil con `uuid_movil`.
  - Incluye array `mediciones`.
  - Debe ser idempotente por `uuid_movil`.
- `POST /fichas/{id}/mediciones`
  - Para cargas parciales o reparacion.
- `PUT /mediciones/{id}`
  - Solo si las reglas de negocio permiten correccion auditada.

Ejemplo abreviado:

```json
{
  "uuid_movil": "9f62b700-9e6e-4e88-9492-3872d7c5f441",
  "centro_poblado_id": 2,
  "sistema_agua_id": 5,
  "fecha_registro": "2026-10-13",
  "observacion_1": "Registro en campo",
  "mediciones": [
    {
      "uuid_movil": "b225a693-fdd0-42b7-80da-c88cb40eeccb",
      "numero": 1,
      "tipo_punto": "Reservorio",
      "fecha_muestreo": "2026-10-13",
      "hora_muestreo": "10:15:00",
      "cloro_residual_mgL": 0.42,
      "latitud": -18.01324567,
      "longitud": -70.25345678,
      "precision_m": 8.50,
      "gps_capturado_en": "2026-10-13T10:15:20-05:00"
    }
  ]
}
```

### 4.4 Evidencias

- `POST /fichas/{id}/evidencias`
  - Multipart para web o movil conectado.
- `POST /sync/evidencias`
  - Multipart con `uuid_movil`, `ficha_uuid_movil`, `medicion_uuid_movil` opcional y `hash_archivo`.

### 4.5 Alertas

- `GET /alertas?estado=&tipo=&centro_id=&desde=&hasta=&page=`
- `GET /alertas/{id}`
- `PATCH /alertas/{id}`
  - Cambiar a atendida, registrar observacion y usuario.

Las alertas deben generarse en el backend al guardar o sincronizar mediciones, no solo al consultar dashboard.

### 4.6 Sincronizacion offline

- `POST /sync/push`
  - Recibe lote con fichas, mediciones, solicitudes y metadatos.
  - Responde por item con `uuid_movil`, `server_id`, `estado`, `errores`.
- `GET /sync/pull?since=...`
  - Cambios de catalogos, estados de solicitudes, alertas y fichas del ambito autorizado.
- `GET /sync/lotes/{uuid_lote}`
  - Diagnostico de procesamiento.

Reglas:

- Toda escritura movil debe traer `uuid_movil`.
- Si el UUID ya existe, responder 200/409 semantico con el registro del servidor, no duplicar.
- Si existe mismo `hash_contenido` para la misma ficha y numero, marcar duplicado funcional.
- Procesar el lote en transaccion por ficha; si falla una evidencia, permitir estado parcial.

## 5. Diseno PHP recomendado

Para una evolucion ordenada dentro del proyecto actual:

```text
api/
  v1/
    index.php
    auth.php
    fichas.php
    sync.php
    alertas.php
includes/
  db.php
  auth_api.php
  response.php
  repositories/
    FichaRepository.php
    MedicionRepository.php
    AlertaRepository.php
  services/
    FichaService.php
    AlertaService.php
    SyncService.php
```

Responsabilidades:

- `auth_api.php`: validar Bearer token y rol/ambito.
- `response.php`: respuestas JSON uniformes.
- `FichaService`: validar ficha, guardar cabecera y mediciones.
- `AlertaService`: evaluar reglas y persistir alertas idempotentes.
- `SyncService`: procesar lotes offline y resolver duplicados.
- Repositorios: consultas preparadas, sin HTML.

## 6. Prioridad de implementacion

1. Crear migracion no destructiva con UUID, GPS, estados sync, FK de alertas y tablas de dispositivos/lotes.
2. Extraer logica de `mantenimiento_ficha.php` a servicio reutilizable.
3. Implementar `POST /api/v1/auth/login` y middleware Bearer.
4. Implementar `POST /api/v1/fichas` con mediciones y generacion de alertas.
5. Implementar `POST /api/v1/sync/push` idempotente.
6. Migrar dashboard para leer `alertas` persistidas y no calcular solo desde `ficha_tecnica`.
7. Agregar pruebas manuales/automatizadas: reintento del mismo UUID, cuatro mediciones con GPS, alerta bajo/alto, evidencia duplicada por hash, usuario fuera de municipalidad.

## 7. Riesgos y decisiones pendientes

- Definir si el rango de cloro oficial sera 0.50 a 1.50 mg/L, porque `Generar_Alertas.php` usa minimo 0.2 y el dashboard usa 0.50.
- Definir si `puntos_muestreo` sera catalogo obligatorio por sistema de agua o si se seguira usando texto libre por ficha.
- Definir estrategia de tokens: tabla `api_tokens` simple o JWT firmado. Para PHP monolitico academico, tabla de tokens revocables es mas facil de auditar.
- Definir almacenamiento de fotos: filesystem local actual o carpeta separada por fecha/ficha con hash de archivo.
- Revisar datos semilla antes de aplicar FKs nuevas, especialmente `alertas.medicion_id`, porque hoy no tiene FK real.

