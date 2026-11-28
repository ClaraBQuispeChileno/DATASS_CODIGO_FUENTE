# SGMCR Campo para Android

Abrir esta carpeta en Android Studio. El proyecto usa Flutter y la API PHP existente.

Desde PowerShell:

```powershell
cd C:\wamp64\www\sistema\flutter_app
& C:\Users\DIEGO\develop\flutter\bin\flutter.bat run
```

Iniciar Apache y MySQL en WAMP. En un emulador Android usar la direccion predeterminada `http://10.0.2.2/sistema/api/index.php`. En telefono fisico usar la IP LAN del equipo, con ambos equipos en la misma red y Apache accesible. Las compilaciones de produccion requieren HTTPS.

Ingresar con una cuenta existente autorizada. Al iniciar sesion se descargan los catalogos. Los datos SQLite se separan por servidor y usuario; cerrar sesion conserva pendientes. El token se guarda en almacenamiento seguro del sistema. Volver a ingresar cuando el servidor reporte expiracion. La sesion offline usa la autorizacion local previamente guardada; su politica de vigencia debe acordarse antes de produccion.

Cada ficha exige cuatro valores de cloro entre 0 y 999.99 mg/L. GPS y fotografias son opcionales. Las fotos se comprimen y guardan junto al contenido en SQLite, sin depender de archivos temporales de la camara. Los reintentos conservan el UUID y contenido original. La sincronizacion se intenta al guardar, al volver a la app y cada 45 segundos mientras esta abierta; Android no garantiza trabajo con la app cerrada.

Prueba de campo: ingresar con conexion, activar modo avion, guardar una ficha con cuatro puntos y fotos, cerrar y abrir la app, comprobar que la ficha sigue pendiente, recuperar conexion y sincronizar. Verificar en web que existe una sola ficha. Probar tambien GPS desactivado, permiso denegado, credenciales vencidas y reinicio durante un envio.

Limitaciones actuales: sin guardado automatico de formularios sin finalizar, edicion de fichas pendientes, recuperacion de camara tras cierre forzado ni sincronizacion en segundo plano. Las fotos son evidencias generales de la ficha conforme al contrato API actual. Solicitudes de asistencia no estan incluidas en esta primera implementacion.
