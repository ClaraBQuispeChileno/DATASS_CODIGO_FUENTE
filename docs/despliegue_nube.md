# Despliegue DATASS en un VPS

## Acceso temporal desde otra red con ngrok

Con DATASS Docker escuchando en `127.0.0.1:8185`, instala e inicia sesion
en el agente ngrok en la PC servidor. Configura el token en la PC y mantenlo
fuera del repositorio y del chat. Desde la raiz del proyecto:

```powershell
ngrok http http://127.0.0.1:8185 --traffic-policy-file deployment/ngrok-policy.yml
```

Usa el dominio HTTPS asignado por ngrok. En el navegador abre `/login.php`:
primero Google con el correo autorizado, luego la cuenta habitual de DATASS.
En la APK abre **Servidor API** y escribe la URL HTTPS completa terminada
en `/api/index.php`. La excepcion de Google es solo para esa ruta exacta;
el login, los tokens y los permisos de la API siguen a cargo de DATASS.

Antes de depender de este enlace, prueba desde datos moviles el dashboard,
el inicio de sesion de la APK, la descarga de catalogos y una sincronizacion
de prueba autorizada. Verifica tambien que otra cuenta de Google no pueda
abrir la web y que una peticion a `/api/index.php?route=/me` sin token
devuelva 401. La PC, Docker y ngrok deben seguir activos.

## Preparacion local

1. Crea `.env` a partir de `.env.example` y define dos contrasenas distintas y
   fuertes. Para evitar interpolacion en Compose, puedes usar claves aleatorias
   hexadecimales. No subas `.env` a Git. WAMP no lee este archivo y sigue usando
   sus valores locales si no configuras variables de entorno.
2. Con Docker iniciado, ejecuta `docker compose config --quiet` y luego
   `docker compose up -d --build`. La web escucha en
   `http://127.0.0.1:8080/login.php`; MySQL no publica un puerto.
3. La base inicial esta vacia. Desde Bash, importa un esquema probado y datos
   ficticios o un respaldo autorizado. El dump con datos locales no se incluye
   en la imagen y no se debe usar para una demo publica.

   ```sh
   docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"' < /ruta/privada/base.sql
   docker compose exec -T web php tools/migrate_web.php
   ```

   El SQL inicial debe contener el esquema base completo. Cualquier SQL con
   `DROP TABLE` se importa solo en una base nueva. Configura una cuenta de
   Administrador con contrasena propia y verifica login, roles, GPS, API y
   sincronizacion antes de publicar. En el contenedor la aplicacion se sirve
   en la raiz del dominio, sin el prefijo `/sistema`.

## Publicacion con HTTPS

Instala Caddy en el VPS, apunta el DNS del dominio a su IP y habilita los puertos
80 y 443 para Caddy. Usa `deployment/Caddyfile.example` como base, cambiando el
dominio y ajustando el puerto interno si no es 8080. Caddy obtiene el certificado
y redirige HTTP a HTTPS cuando el dominio y los puertos son accesibles.
Mantener el puerto Docker en loopback permite que solo Caddy reciba trafico externo.

La imagen deja fuera documentos, volcados, respaldos y adjuntos locales.
Apache bloquea el acceso directo a `uploads/`, `includes/`, `tools/` y a la
configuracion PHP; las evidencias se descargan por las rutas autorizadas.

## Copias de seguridad

Ejecuta `sh deployment/backup.sh` desde el VPS. Guarda un SQL y un archivo
`evidence.tar.gz`. Para una copia coherente, hazlo en una ventana sin
cargas, sincronizaciones ni cambios administrativos. Conserva una copia cifrada
fuera del VPS y prueba la restauracion en una instancia separada.

Para restaurar, importa el SQL en una base nueva con el comando anterior y
extrae las evidencias en el volumen nuevo, con el servicio sin trafico:

```sh
docker compose exec -T --user www-data web tar -xzf - -C /var/www/html/uploads/fichas < /ruta/privada/evidence.tar.gz
```

Los volumenes `database` y `evidence` conservan los datos entre despliegues.
No uses `docker compose down -v` sobre una instalacion con datos.
