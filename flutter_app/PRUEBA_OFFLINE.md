# Prueba offline de SGMCR Campo

Fecha: 16 de octubre de 2026.

Entorno: app Android debug instalada en Medium_Phone_API_37.0, emulador emulator-5554, API PHP y base central de WAMP.

## Registro de prueba

- Centro: 10 DE MAYO.
- Sistema: S230111002001.
- Observacion: PRUEBA OFFLINE SGMCR 2026-10-16.
- UUID: 2282d6e1-39dc-458e-b7cf-b34f37d2d1fd.
- ID central: 10.
- Lecturas: reservorio 0.80, primera vivienda 0.70, vivienda intermedia 0.60 y ultima vivienda 0.50 mg/L.
- Evidencia: una imagen sintetica rotulada PRUEBA OFFLINE SGMCR. No es una fotografia de campo.

## Ejecucion y resultados

1. Se desactivaron Wi-Fi y datos moviles del emulador. La seleccion de centro y sistema funciono usando los catalogos locales.
2. Se completo y guardo la ficha con cuatro mediciones y una imagen elegida desde la galeria.
3. El envio fallo por red no disponible. La app conservo el registro local y mostro un pendiente con estado Error.
4. Se forzo el cierre del proceso Android y se volvio a abrir la app sin conectividad. La ficha persistio en SQLite con las cuatro lecturas y la evidencia.
5. Se activaron Wi-Fi y datos moviles y se solicito sincronizar. La app mostro Sincronizada y cero pendientes, con server_id 10.
6. Se comparo el contenido SQLite previo y posterior: el UUID y el JSON completo permanecieron identicos.
7. Se consulto la base central: una cabecera, cuatro mediciones y un adjunto. Los valores coinciden con los ingresados.
8. Se comparo SHA-256 de la evidencia incluida en el JSON local con el archivo central y el hash almacenado: coinciden.
9. Se reenvio el mismo payload directamente al servicio PHP api_create_ficha, usado por la API. Devolvio duplicated=true e ID 10. Los conteos siguieron en una ficha, cuatro mediciones y un adjunto. Este reintento comprueba el servicio backend; no simula una perdida de confirmacion HTTP en la red.

Resultado: ciclo offline, persistencia tras cierre, sincronizacion y deduplicacion del servicio backend verificados. La ficha de prueba permanece en la base central, identificada por su observacion. La conectividad del emulador quedo restaurada.

## Observaciones

Durante el reinicio Android mostro un aviso temporal de app sin respuesta. Tras elegir esperar, la app recupero la respuesta y sincronizo. No se determino la causa ni se considera solucionado por esta prueba; conviene repetir el arranque en un telefono fisico y en compilacion release antes de uso en campo.

Esta prueba uso galeria y GPS no capturado. No valida captura con camara, permisos GPS, bateria, sincronizacion con la app cerrada, corte de red durante una subida ni el comportamiento en dispositivos fisicos.
