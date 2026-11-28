const http = require('node:http');

const pages = new Set([
    'login.php', 'logout.php', 'dashboard.php', 'crear_usuario.php', 'detalle_centro.php',
    'cuestionario_centro.php', 'mantenimiento_centros.php', 'mantenimiento_municipalidades.php',
    'mantenimiento_jass.php', 'mantenimiento_sistemas_agua.php', 'mantenimiento_ficha.php',
    'solicitar_asistencia.php', 'gestionar_asistencia.php', 'Reportes.php', 'alertas.php',
    'mapa_monitoreo.php', 'evidencia.php', 'dashboard.css', 'login.css', 'registro.css',
    'Reportes.css', 'asistencia.css', 'access_denied.css', 'assets/utm.js', 'assets/proj4/proj4.js',
    'mobile/index.html', 'mobile/app.js', 'mobile/app.css', 'mobile/sw.js',
    'mobile/manifest.webmanifest', 'mobile/icon.svg', 'api/index.php',
]);

http.createServer((request, response) => {
    const rawPath = request.url.split('?')[0];
    if (rawPath === '/' || rawPath === '/sistema' || rawPath === '/sistema/') {
        response.writeHead(302, { Location: '/sistema/login.php', 'Cache-Control': 'no-store' });
        return response.end();
    }
    if (!rawPath.startsWith('/sistema/') || !pages.has(rawPath.slice('/sistema/'.length))) {
        response.writeHead(404);
        return response.end();
    }
    const headers = { ...request.headers, host: 'localhost', 'x-forwarded-proto': 'https' };
    delete headers['cf-access-jwt-assertion'];
    const upstream = http.request({ hostname: '127.0.0.1', port: 80, path: request.url,
        method: request.method, headers }, (result) => {
        const outgoing = { ...result.headers, 'cache-control': 'no-store' };
        if (outgoing['set-cookie']) {
            outgoing['set-cookie'] = outgoing['set-cookie'].map(cookie =>
                /;\s*secure\b/i.test(cookie) ? cookie : cookie + '; Secure');
        }
        response.writeHead(result.statusCode, outgoing);
        result.pipe(response);
    });
    upstream.on('error', () => {
        if (!response.headersSent) response.writeHead(502);
        response.end();
    });
    request.pipe(upstream);
}).listen(8186, '127.0.0.1');
