# Fase 5 Monitoreo y Reportes

Esta fase agrega monitoreo operativo sobre los datos de fichas, alertas y ubicaciones sincronizadas desde la PWA.

## Pantallas

- `alertas.php`: consulta, filtra y marca alertas como atendidas.
- `mapa_monitoreo.php`: muestra puntos GPS sincronizados y ranking de puntos criticos.
- `Reportes.php`: reporte consolidado de mediciones de cloro residual.

## API

Rutas nuevas:

```text
GET /api/index.php?route=/puntos-criticos
GET /api/index.php?route=/mapa/puntos
```

Ambas requieren token Bearer y roles:

- Administrador
- Gobierno Regional
- Municipalidad
- Supervisor

## Criterios de validacion

1. Registrar o sincronizar una ficha con cloro menor a `0.50` o mayor a `1.50`.
2. Abrir `alertas.php` y confirmar que la alerta aparece como pendiente.
3. Marcar la alerta como atendida y verificar que cambia de estado.
4. Sincronizar una ficha desde la PWA con latitud y longitud.
5. Abrir `mapa_monitoreo.php` y verificar que el punto aparece en el mapa operativo.
6. Abrir `Reportes.php` y confirmar que el resumen clasifica la medicion como bajo, normal o alto.

## Prueba rapida de endpoints

Despues de iniciar sesion en `/auth/login`, usar el token:

```powershell
$headers = @{ Authorization = "Bearer TOKEN" }
Invoke-RestMethod "http://localhost/sistema/api/index.php?route=/puntos-criticos" -Headers $headers
Invoke-RestMethod "http://localhost/sistema/api/index.php?route=/mapa/puntos" -Headers $headers
```

## Nota

El mapa no depende de servicios externos. Representa las coordenadas capturadas en una grilla local para evitar dependencias de internet o llaves de mapas.
