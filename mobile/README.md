# PWA Movil SGMCR

La Fase 4 implementa una aplicacion movil web instalable, sin Android Studio.

## Abrir en local

```text
http://localhost/sistema/mobile/index.html
```

Tambien se puede abrir desde el dashboard con el boton **Abrir PWA**.

## Uso basico

1. Iniciar sesion con un usuario existente del sistema.
2. Pulsar **Actualizar catalogos** cuando exista conexion.
3. Registrar una ficha, capturando GPS por punto si el navegador lo permite.
4. Guardar offline.
5. Pulsar **Sincronizar** cuando vuelva la conexion.

## Instalacion en celular

Abrir la URL desde Chrome o Edge y usar la opcion **Agregar a pantalla principal**.

Para probar desde un celular fisico, el equipo con WAMP y el celular deben estar en la misma red. Usar la IP del equipo:

```text
http://IP_DEL_EQUIPO/sistema/mobile/index.html
```

Nota: la geolocalizacion funciona de forma confiable en `localhost` o bajo HTTPS. Algunos navegadores bloquean GPS cuando se accede por una IP local sin HTTPS.

## Datos offline

La PWA guarda en IndexedDB:

- Catalogos descargados.
- Fichas pendientes.
- Fichas sincronizadas.

La sincronizacion usa:

```text
POST /sistema/api/index.php?route=/sync/fichas
```
