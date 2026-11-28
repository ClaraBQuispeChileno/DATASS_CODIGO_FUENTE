# API Fase 2 y 3 SGMCR

La API queda disponible desde:

- `http://localhost/sistema/api/index.php?route=/auth/login`
- `http://localhost/sistema/api/auth/login` si Apache aplica el `.htaccess` del directorio `api`.

Todas las respuestas usan JSON UTF-8. Las rutas protegidas requieren:

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

## Autenticacion

### POST `/auth/login`

```json
{
  "correo": "admin@example.com",
  "contrasena": "admin123",
  "dispositivo": "telefono-campo-01"
}
```

Devuelve `access_token`, `token_type`, `expires_at` y datos del usuario.

### POST `/auth/logout`

Revoca el token actual.

### GET `/me`

Devuelve el usuario autenticado.

## Catalogos

### GET `/centros`

Lista centros poblados. Si el usuario es Municipalidad, solo devuelve su ambito.

### GET `/sistemas?centro_poblado_id=ID`

Lista sistemas de agua, opcionalmente filtrados por centro poblado.

### GET `/jass?centro_poblado_id=ID`

Lista JASS, opcionalmente filtradas por centro poblado.

## Fichas

### GET `/fichas`

Lista las ultimas fichas visibles para el usuario.

### POST `/fichas`

Registra una ficha basica desde JSON.

```json
{
  "client_uuid": "telefono-01-0001",
  "centro_poblado_id": 2,
  "fecha_registro": "2026-10-13",
  "establecimiento_salud": "Puesto de salud",
  "tipo_sistema_agua": "Gravedad simple",
  "nombre_fuente_captacion": "S230107006101",
  "observacion_1": "Registro desde API",
  "mediciones": [
    {
      "punto": "Reservorio",
      "fecha_muestreo": "2026-10-13",
      "hora_muestreo": "10:00",
      "cloro_residual_mgL": "0.30"
    },
    {
      "punto": "Primera Vivienda",
      "fecha_muestreo": "2026-10-13",
      "hora_muestreo": "10:20",
      "cloro_residual_mgL": "0.40",
      "usuario_nombre": "Persona atendio",
      "usuario_dni": "00000000"
    }
  ]
}
```

`client_uuid` evita duplicados si el cliente reintenta el envio.

Desde Fase 3, cada medicion puede incluir GPS:

```json
{
  "punto": "Reservorio",
  "fecha_muestreo": "2026-10-13",
  "hora_muestreo": "10:00",
  "cloro_residual_mgL": "0.30",
  "latitud": "-17.9942500",
  "longitud": "-70.2468100",
  "precision_gps": "8.50",
  "gps_estado": "Disponible"
}
```

Tambien puede incluir evidencias codificadas en base64:

```json
{
  "client_uuid": "foto-telefono-01-0001",
  "nombre_original": "reservorio.png",
  "tipo_mime": "image/png",
  "categoria": "Evidencia fotografica",
  "contenido_base64": "iVBORw0KGgo..."
}
```

Formatos permitidos: PDF, JPG y PNG. Tamano maximo por evidencia: 10 MB.

## Sincronizacion offline

### POST `/sync/fichas`

Recibe un lote de fichas pendientes desde la aplicacion movil. Cada item se procesa de forma independiente para que un error no bloquee todo el lote.

```json
{
  "items": [
    {
      "client_uuid": "telefono-01-ficha-0001",
      "dispositivo": "telefono-campo-01",
      "centro_poblado_id": 2,
      "fecha_registro": "2026-10-13",
      "observacion_1": "Registro offline",
      "mediciones": [
        {
          "client_uuid": "telefono-01-med-0001",
          "punto": "Reservorio",
          "fecha_muestreo": "2026-10-13",
          "hora_muestreo": "10:00",
          "cloro_residual_mgL": "0.30",
          "latitud": "-17.9942500",
          "longitud": "-70.2468100",
          "precision_gps": "8.50"
        }
      ],
      "evidencias": []
    }
  ]
}
```

Respuesta:

```json
{
  "ok": true,
  "data": {
    "results": [
      {
        "index": 0,
        "ok": true,
        "data": {
          "id": 10,
          "client_uuid": "telefono-01-ficha-0001",
          "duplicated": false,
          "sync_estado": "Procesada"
        }
      }
    ]
  }
}
```

Si se reenvia el mismo `client_uuid`, el servidor responde `duplicated: true` y devuelve el `id` ya creado.

## Monitoreo

### GET `/alertas`

Devuelve alertas de cloro residual persistidas.

### GET `/reportes/cloro`

Devuelve resumen y detalle de mediciones de cloro residual.
