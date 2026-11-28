import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';
import 'package:uuid/uuid.dart';

import 'asistencia.dart';

const points = [
  'Reservorio',
  'Primera Vivienda',
  'Vivienda Intermedia',
  'Ultima Vivienda',
];

Map<String, dynamic>? recoverLegacyFicha(
  Map<String, dynamic> payload,
  List<dynamic> systems,
) {
  if (payload.containsKey('sistema_agua_id')) return null;
  final matches = systems.where(
    (system) =>
        '${system['centro_poblado_id']}' == '${payload['centro_poblado_id']}' &&
        system['nombre'] == payload['nombre_fuente_captacion'],
  );
  if (matches.length != 1) return null;
  final id = int.tryParse('${matches.single['id']}');
  return id == null || id <= 0 ? null : {...payload, 'sistema_agua_id': id};
}

class Campo extends StatefulWidget {
  const Campo({super.key});
  @override
  State<Campo> createState() => _CampoState();
}

class _CampoState extends State<Campo> with WidgetsBindingObserver {
  final secure = const FlutterSecureStorage();
  final server = TextEditingController(
    text: 'http://10.0.2.2/sistema/api/index.php',
  );
  final email = TextEditingController(), password = TextEditingController();
  Database? db;
  Map<String, dynamic>? session;
  Map<String, dynamic> catalogs = {};
  List<Map<String, Object?>> rows = [];
  Timer? timer;
  bool busy = false;
  bool showPassword = false;
  bool showServer = false;
  bool onlyPending = false;
  String message = '';
  String get owner => '${server.text}|${session!['user']['id']}';
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    initialize();
  }

  Future<void> initialize() async {
    try {
      db = await openDatabase(
        p.join(await getDatabasesPath(), 'campo.db'),
        version: 2,
        onUpgrade: (d, oldVersion, _) async {
          if (oldVersion < 2) {
            await d.execute(
              'CREATE TABLE draft (id TEXT PRIMARY KEY, payload TEXT NOT NULL)',
            );
            await d.execute('ALTER TABLE queue ADD COLUMN synced_at TEXT');
          }
        },
        onCreate: (d, _) async {
          await d.execute(
            'CREATE TABLE catalog (owner TEXT PRIMARY KEY, payload TEXT)',
          );
          await d.execute(
            'CREATE TABLE queue (uuid TEXT PRIMARY KEY, owner TEXT, payload TEXT, state TEXT, error TEXT, server_id INTEGER, synced_at TEXT)',
          );
          await d.execute(
            'CREATE TABLE draft (id TEXT PRIMARY KEY, payload TEXT NOT NULL)',
          );
        },
      );
      final stored = await secure.read(key: 'session');
      if (stored != null) {
        session = jsonDecode(stored);
        server.text = session!['server'];
        await load();
      }
      timer = Timer.periodic(const Duration(seconds: 45), (_) => sync());
      if (mounted) setState(() {});
    } catch (e) {
      tell('Error de almacenamiento: $e');
    }
  }

  void tell(String value) {
    if (mounted) setState(() => message = value);
  }

  String readableError(String value) {
    if (value.contains('SocketException') ||
        value.contains('TimeoutException')) {
      return 'No se pudo conectar. Puedes volver a intentar cuando haya red.';
    }
    return value.replaceFirst(RegExp(r'^Exception: '), '');
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) sync();
  }

  Future<Map<String, dynamic>> api(
    String route, [
    Map<String, dynamic>? body,
  ]) async {
    final uri = Uri.parse(server.text.trim())
        .replace(queryParameters: {'route': route});
    if (uri.scheme != 'https' &&
        !(uri.scheme == 'http' &&
            (uri.host == 'localhost' ||
                uri.host.startsWith('10.') ||
                uri.host.startsWith('192.168.')))) {
      throw Exception('Configura HTTPS para servidores remotos.');
    }
    final headers = {
      'Content-Type': 'application/json',
      if (session != null)
        'Authorization': 'Bearer ${session!['access_token']}',
    };
    final response =
        await (body == null
                ? http.get(uri, headers: headers)
                : http.post(uri, headers: headers, body: jsonEncode(body)))
            .timeout(const Duration(seconds: 40));
    final result = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 400 || result['ok'] != true) {
      throw Exception(
        response.statusCode == 401
            ? 'Sesion vencida. Vuelve a ingresar; los pendientes se conservan.'
            : '${result['error'] ?? 'Error del servidor'}',
      );
    }
    return result;
  }

  Future<void> load() async {
    final data = await db!.query(
      'catalog',
      where: 'owner = ?',
      whereArgs: [owner],
    );
    catalogs = data.isEmpty ? {} : jsonDecode(data.first['payload'] as String);
    rows = await db!.query(
      'queue',
      where: 'owner = ?',
      whereArgs: [owner],
      orderBy: 'rowid DESC',
    );
    if (mounted) setState(() {});
  }

  Future<void> refresh() async {
    final response = await api('/catalogos/bootstrap');
    await db!.insert('catalog', {
      'owner': owner,
      'payload': jsonEncode(response['data']),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
    await load();
  }

  Future<void> login() async {
    setState(() => busy = true);
    try {
      final result = await api('/auth/login', {
        'correo': email.text.trim(),
        'contrasena': password.text,
        'dispositivo': 'Flutter Android',
      });
      session = {...result, 'server': server.text.trim()};
      server.text = server.text.trim();
      await secure.write(key: 'session', value: jsonEncode(session));
      password.clear();
      await load();
      await refresh();
      tell('Catalogos disponibles para trabajo en campo.');
    } catch (e) {
      tell('$e');
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> sync({String? uuid}) async {
    if (busy || session == null || db == null) return;
    setState(() => busy = true);
    try {
      final pending = await db!.query(
        'queue',
        where: 'owner = ? AND state != ?${uuid == null ? '' : ' AND uuid = ?'}',
        whereArgs: [owner, 'Sincronizada', ?uuid],
      );
      for (final row in pending) {
        try {
          var payload =
              jsonDecode(row['payload'] as String) as Map<String, dynamic>;
          var response = await api('/sync/fichas', {
            'items': [payload],
          });
          final first = (response['data']['results'] as List).single;
          if (first['ok'] != true &&
              first['status'] == 422 &&
              first['error'] ==
                  'Selecciona un sistema de agua del centro poblado.' &&
              !payload.containsKey('sistema_agua_id')) {
            final recovered = recoverLegacyFicha(
              payload,
              catalogs['sistemas'] as List? ?? [],
            );
            if (recovered == null) {
              throw Exception(
                'No se pudo identificar el sistema de agua de esta ficha antigua. Actualiza los catalogos y reintenta.',
              );
            }
            payload = recovered;
            await db!.update(
              'queue',
              {'payload': jsonEncode(payload)},
              where: 'uuid = ? AND owner = ?',
              whereArgs: [row['uuid'], owner],
            );
            response = await api('/sync/fichas', {
              'items': [payload],
            });
          }
          final item = (response['data']['results'] as List).single;
          if (item['ok'] != true) throw Exception('${item['error']}');
          if (item['data']['id'] == null ||
              item['data']['client_uuid'] != row['uuid']) {
            throw Exception('Confirmacion incompleta.');
          }
          await db!.update(
            'queue',
            {
              'state': 'Sincronizada',
              'error': null,
              'server_id': item['data']['id'],
              'synced_at': DateTime.now().toIso8601String(),
            },
            where: 'uuid = ?',
            whereArgs: [row['uuid']],
          );
        } catch (e) {
          await db!.update(
            'queue',
            {
              'state': e is TimeoutException || e is http.ClientException
                  ? 'Sin conexión'
                  : 'Requiere revisión',
              'error': '$e',
            },
            where: 'uuid = ?',
            whereArgs: [row['uuid']],
          );
        }
      }
      await load();
    } catch (e) {
      tell('$e');
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> create({Map<String, dynamic>? visit}) async {
    if (db == null || session == null) return;
    final account = owner;
    final draftId = '$account|${visit?['id'] ?? 'general'}';
    try {
      final drafts = await db!.query(
        'draft',
        where: 'id = ?',
        whereArgs: [draftId],
      );
      final draft = drafts.isEmpty
          ? null
          : jsonDecode(drafts.single['payload'] as String)
                as Map<String, dynamic>;
      if (!mounted || session == null || owner != account) return;
      final saved = await Navigator.push<bool>(
        context,
        MaterialPageRoute(
          builder: (_) => Ficha(
            catalogs: catalogs,
            draft: draft,
            visit: visit,
            saveDraft: (value) async {
              await db!.insert('draft', {
                'id': draftId,
                'payload': jsonEncode(value),
              }, conflictAlgorithm: ConflictAlgorithm.replace);
            },
            enqueue: (payload) => db!.transaction((tx) async {
              await tx.insert('queue', {
                'uuid': payload['client_uuid'],
                'owner': account,
                'payload': jsonEncode(payload),
                'state': 'Pendiente',
              });
              await tx.delete('draft', where: 'id = ?', whereArgs: [draftId]);
            }),
          ),
        ),
      );
      if (saved != true || !mounted) return;
      await load();
      tell('Ficha guardada en el dispositivo.');
      await sync();
    } catch (e) {
      tell('No se pudo guardar: $e');
    }
  }

  Future<void> visits() async {
    setState(() => busy = true);
    try {
      final response = await api('/visitas');
      if (!mounted) return;
      final list = response['data'] as List;
      final selected = await Navigator.push<Map<String, dynamic>>(
        context,
        MaterialPageRoute(
          builder: (page) => Scaffold(
            appBar: AppBar(title: const Text('Mis visitas')),
            body: list.isEmpty
                ? const Center(child: Text('No tienes visitas asignadas'))
                : ListView(
                    children: [
                      for (final visit in list)
                        ListTile(
                          title: Text('${visit['sistema'] ?? visit['centro']}'),
                          subtitle: Text(
                            '${visit['centro']} · ${visit['estado']}\n${visit['fecha_programada']} · ${visit['hora_programada']}',
                          ),
                          trailing: const Icon(Icons.chevron_right),
                          onTap:
                              visit['sistema_agua_id'] == null ||
                                  !(catalogs['sistemas'] as List? ?? []).any(
                                    (system) =>
                                        '${system['id']}' ==
                                        '${visit['sistema_agua_id']}',
                                  )
                              ? null
                              : () => Navigator.pop(
                                  page,
                                  Map<String, dynamic>.from(visit),
                                ),
                        ),
                    ],
                  ),
          ),
        ),
      );
      if (selected != null && mounted) {
        setState(() => busy = false);
        await create(visit: selected);
      }
    } catch (e) {
      tell(readableError('$e'));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  void dispose() {
    timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    server.dispose();
    email.dispose();
    password.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('SGMCR Campo'),
      actions: [
        if (session != null)
          IconButton(
            tooltip: 'Cerrar sesion',
            onPressed: busy
                ? null
                : () async {
                    await secure.delete(key: 'session');
                    setState(() {
                      session = null;
                      rows = [];
                      catalogs = {};
                      message = '';
                    });
                  },
            icon: const Icon(Icons.logout),
          ),
      ],
    ),
    body: SafeArea(
      child: session == null
          ? Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(24),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 440),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Align(
                        alignment: Alignment.centerLeft,
                        child: CircleAvatar(
                          radius: 27,
                          child: Icon(Icons.water_drop_outlined, size: 30),
                        ),
                      ),
                      const SizedBox(height: 20),
                      const Text(
                        'Monitoreo de cloración',
                        style: TextStyle(
                          fontSize: 26,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 24),
                      TextField(
                        controller: email,
                        decoration: const InputDecoration(
                          labelText: 'Correo',
                          prefixIcon: Icon(Icons.mail_outline),
                        ),
                        keyboardType: TextInputType.emailAddress,
                        autofillHints: const [AutofillHints.username],
                        textInputAction: TextInputAction.next,
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: password,
                        decoration: InputDecoration(
                          labelText: 'Contraseña',
                          prefixIcon: const Icon(Icons.lock_outline),
                          suffixIcon: IconButton(
                            tooltip: showPassword
                                ? 'Ocultar contraseña'
                                : 'Mostrar contraseña',
                            onPressed: () =>
                                setState(() => showPassword = !showPassword),
                            icon: Icon(
                              showPassword
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                            ),
                          ),
                        ),
                        obscureText: !showPassword,
                        autofillHints: const [AutofillHints.password],
                        onSubmitted: (_) {
                          if (!busy && db != null) login();
                        },
                      ),
                      const SizedBox(height: 20),
                      FilledButton(
                        onPressed: busy || db == null ? null : login,
                        child: Text(busy ? 'Ingresando…' : 'Iniciar sesión'),
                      ),
                      if (message.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 12),
                          child: Text(readableError(message)),
                        ),
                      Align(
                        alignment: Alignment.centerLeft,
                        child: TextButton.icon(
                          onPressed: busy
                              ? null
                              : () => setState(() => showServer = !showServer),
                          icon: const Icon(Icons.settings_outlined),
                          label: const Text('Configuración del servidor'),
                        ),
                      ),
                      if (showServer)
                        TextField(
                          controller: server,
                          enabled: !busy,
                          decoration: const InputDecoration(
                            labelText: 'Servidor API',
                          ),
                          keyboardType: TextInputType.url,
                        ),
                    ],
                  ),
                ),
              ),
            )
          : Column(
              children: [
                if (busy) const LinearProgressIndicator(),
                ListTile(
                  title: Text('${session!['user']['nombre']}'),
                  subtitle: Text(
                    '${rows.where((r) => r['state'] != 'Sincronizada').length} pendientes de envío',
                  ),
                  trailing: Wrap(
                    children: [
                      IconButton(
                        tooltip: 'Sincronizar fichas',
                        onPressed: busy ? null : sync,
                        icon: const Icon(Icons.sync),
                      ),
                      IconButton(
                        tooltip: 'Actualizar catálogos',
                        onPressed: busy
                            ? null
                            : () async {
                                try {
                                  await refresh();
                                } catch (e) {
                                  tell('$e');
                                }
                              },
                        icon: const Icon(Icons.refresh),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 8,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      FilledButton.icon(
                        onPressed: busy || catalogs.isEmpty ? null : create,
                        icon: const Icon(Icons.post_add),
                        label: const Text('Registrar ficha de cloración'),
                      ),
                      if (session!['user']['rol'] == 'Usuario externo') ...[
                        const SizedBox(height: 8),
                        OutlinedButton.icon(
                          onPressed: busy
                              ? null
                              : () async {
                                  if (catalogs.isEmpty) {
                                    try {
                                      await refresh();
                                    } catch (e) {
                                      tell('$e');
                                    }
                                  }
                                  if (!context.mounted || session == null) {
                                    return;
                                  }
                                  await Navigator.of(context).push<void>(
                                    MaterialPageRoute(
                                      builder: (_) => Asistencia(
                                        catalogs: catalogs,
                                        api: api,
                                        readableError: readableError,
                                      ),
                                    ),
                                  );
                                },
                          icon: const Icon(Icons.support_agent),
                          label: const Text('Solicitar asistencia'),
                        ),
                      ],
                      if (session!['user']['rol'] == 'Técnico')
                        OutlinedButton.icon(
                          onPressed: busy ? null : visits,
                          icon: const Icon(Icons.event_note_outlined),
                          label: const Text('Mis visitas'),
                        ),
                    ],
                  ),
                ),
                if (message.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.all(12),
                    child: Text(readableError(message)),
                  ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                  child: SegmentedButton<bool>(
                    segments: const [
                      ButtonSegment(value: false, label: Text('Todas')),
                      ButtonSegment(value: true, label: Text('Pendientes')),
                    ],
                    selected: {onlyPending},
                    onSelectionChanged: (values) =>
                        setState(() => onlyPending = values.single),
                  ),
                ),
                Expanded(
                  child: visibleRows.isEmpty
                      ? Center(
                          child: Text(
                            onlyPending
                                ? 'No hay fichas pendientes'
                                : 'Aún no hay fichas guardadas',
                          ),
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                          itemCount: visibleRows.length,
                          itemBuilder: (_, i) {
                            final row = visibleRows[i];
                            final data = jsonDecode(row['payload'] as String);
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 8),
                              child: Card(
                                child: ListTile(
                                  leading: Icon(
                                    row['state'] == 'Sincronizada'
                                        ? Icons.cloud_done_outlined
                                        : Icons.cloud_upload_outlined,
                                  ),
                                  title: Text('${data['centro_nombre']}'),
                                  subtitle: Text(
                                    '${data['fecha_registro']} · ${row['state'] == 'Error' ? 'Sin enviar' : row['state']}',
                                  ),
                                  trailing: const Icon(Icons.chevron_right),
                                  onTap: () => showDialog<void>(
                                    context: context,
                                    builder: (_) => AlertDialog(
                                      title: Text('${data['centro_nombre']}'),
                                      content: SingleChildScrollView(
                                        child: Text(
                                          [
                                            (data['mediciones'] as List)
                                                .map(
                                                  (m) =>
                                                      '${m['punto']}: ${m['cloro_residual_mgL']} mg/L',
                                                )
                                                .join('\n'),
                                            if (row['error'] != null)
                                              readableError('${row['error']}'),
                                            if (row['synced_at']
                                                case final String stamp)
                                              'Confirmada por el servidor: ${stamp.substring(0, 16).replaceFirst('T', ' ')}',
                                          ].join('\n\n'),
                                        ),
                                      ),
                                      actions: [
                                        if (row['state'] != 'Sincronizada')
                                          TextButton(
                                            onPressed: busy
                                                ? null
                                                : () {
                                                    Navigator.pop(context);
                                                    sync(
                                                      uuid:
                                                          row['uuid'] as String,
                                                    );
                                                  },
                                            child: const Text(
                                              'Reintentar envío',
                                            ),
                                          ),
                                        TextButton(
                                          onPressed: () =>
                                              Navigator.pop(context),
                                          child: const Text('Cerrar'),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                ),
              ],
            ),
    ),
  );

  List<Map<String, Object?>> get visibleRows => onlyPending
      ? rows.where((row) => row['state'] != 'Sincronizada').toList()
      : rows;
}

class Ficha extends StatefulWidget {
  final Map<String, dynamic> catalogs;
  final Map<String, dynamic>? draft, visit;
  final Future<void> Function(Map<String, dynamic>)? saveDraft, enqueue;
  const Ficha({
    super.key,
    required this.catalogs,
    this.draft,
    this.visit,
    this.saveDraft,
    this.enqueue,
  });
  @override
  State<Ficha> createState() => _FichaState();
}

class _FichaState extends State<Ficha> {
  final form = GlobalKey<FormState>();
  final observation = TextEditingController();
  final chlorine = List.generate(4, (_) => TextEditingController());
  final people = List.generate(4, (_) => TextEditingController());
  final measurements = List.generate(4, (i) {
    final now = DateTime.now().toIso8601String();
    return <String, dynamic>{
      'client_uuid': const Uuid().v4(),
      'punto': points[i],
      'fecha_muestreo': now.substring(0, 10),
      'hora_muestreo': now.substring(11, 19),
      'gps_estado': 'No capturado',
    };
  });
  final List<Map<String, dynamic>> photos = [];
  String? centro, sistema, jass;
  bool busy = false;
  bool submitted = false;
  late final String uuid;
  late final String fecha;
  String message = '';
  @override
  void initState() {
    super.initState();
    final draft = widget.draft;
    uuid = draft?['uuid'] as String? ?? const Uuid().v4();
    fecha =
        draft?['fecha'] as String? ??
        DateTime.now().toIso8601String().substring(0, 10);
    centro = draft?['centro'] ?? widget.visit?['centro_poblado_id']?.toString();
    if (!items('centros').any((c) => '${c['id']}' == centro)) centro = null;
    sistema = draft?['sistema'] ?? widget.visit?['sistema_agua_id']?.toString();
    if (!items('sistemas').any(
      (s) => '${s['id']}' == sistema && '${s['centro_poblado_id']}' == centro,
    )) {
      sistema = null;
    }
    jass = draft?['jass'];
    if (!items('jass').any(
      (j) => '${j['id']}' == jass && '${j['centro_poblado_id']}' == centro,
    )) {
      jass = null;
    }
    if (draft != null) {
      observation.text = draft['observacion'];
      for (var i = 0; i < 4; i++) {
        chlorine[i].text = draft['cloro'][i];
        people[i].text = draft['personas'][i];
        measurements[i].addAll(
          Map<String, dynamic>.from(draft['mediciones'][i]),
        );
      }
      photos.addAll(
        (draft['fotos'] as List).map(
          (photo) => Map<String, dynamic>.from(photo),
        ),
      );
    }
    for (final field in [observation, ...chlorine, ...people]) {
      field.addListener(persistDraft);
    }
  }

  Future<void> persistDraft() async {
    if (submitted || widget.saveDraft == null) return;
    try {
      await widget.saveDraft!({
        'uuid': uuid,
        'fecha': fecha,
        'centro': centro,
        'sistema': sistema,
        'jass': jass,
        'observacion': observation.text,
        'cloro': chlorine.map((c) => c.text).toList(),
        'personas': people.map((c) => c.text).toList(),
        'mediciones': measurements,
        'fotos': photos,
      });
    } catch (_) {
      if (mounted) {
        setState(
          () => message = 'No se pudo guardar el borrador en el dispositivo.',
        );
      }
    }
  }

  List<Map<String, dynamic>> items(String name) =>
      (widget.catalogs[name] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
  Future<void> gps(int i) async {
    setState(() => busy = true);
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        throw Exception('Activa la ubicacion del dispositivo.');
      }
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        throw Exception('Permiso GPS denegado.');
      }
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 25),
        ),
      );
      measurements[i].addAll({
        'latitud': position.latitude,
        'longitud': position.longitude,
        'precision_gps': position.accuracy,
        'gps_estado': 'Disponible',
      });
      message = 'GPS capturado.';
    } catch (e) {
      if (measurements[i]['latitud'] == null) {
        measurements[i]['gps_estado'] = 'No disponible';
      }
      message = '$e';
    } finally {
      await persistDraft();
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> photo(ImageSource source) async {
    setState(() => busy = true);
    try {
      final image = await ImagePicker().pickImage(
        source: source,
        maxWidth: 1600,
        imageQuality: 75,
      );
      if (image != null) {
        final bytes = await image.readAsBytes();
        if (bytes.length > 10485760) throw Exception('La foto supera 10 MB.');
        photos.add({
          'client_uuid': const Uuid().v4(),
          'nombre_original': image.name,
          'tipo_mime': image.name.toLowerCase().endsWith('.png')
              ? 'image/png'
              : 'image/jpeg',
          'categoria': 'Evidencia fotografica',
          'contenido_base64': base64Encode(bytes),
        });
      }
    } catch (e) {
      message = '$e';
    } finally {
      await persistDraft();
      if (mounted) setState(() => busy = false);
    }
  }

  Widget select(
    String label,
    String? value,
    List<Map<String, dynamic>> values,
    ValueChanged<String?> change, {
    bool required = true,
    bool locked = false,
  }) => DropdownButtonFormField<String>(
    initialValue: value,
    isExpanded: true,
    decoration: InputDecoration(labelText: label),
    items: values
        .map(
          (e) => DropdownMenuItem(
            value: '${e['id']}',
            child: Text('${e['nombre']}', overflow: TextOverflow.ellipsis),
          ),
        )
        .toList(),
    onChanged: busy || locked ? null : change,
    validator: (v) => required && v == null ? 'Selecciona $label' : null,
  );
  Future<void> save() async {
    if (!form.currentState!.validate()) return;
    final system = items('sistemas').firstWhere((e) => '${e['id']}' == sistema);
    final rules = widget.catalogs['reglas'] as Map?;
    final min = double.tryParse('${rules?['min_mgL']}');
    final max = double.tryParse('${rules?['max_mgL']}');
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: const Text('Revisar ficha'),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text('${system['nombre']}'),
              for (var i = 0; i < 4; i++)
                Builder(
                  builder: (context) {
                    final n = double.parse(
                      chlorine[i].text.replaceAll(',', '.'),
                    );
                    final outside =
                        (min != null && n < min) || (max != null && n > max);
                    return Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(
                        '${points[i]}: $n mg/L\nGPS: ${measurements[i]['gps_estado']}${outside ? ' · Fuera del rango configurado' : ''}',
                        style: outside
                            ? TextStyle(
                                color: Theme.of(context).colorScheme.error,
                              )
                            : null,
                      ),
                    );
                  },
                ),
              Text('Evidencias: ${photos.length}'),
              for (final photo in photos) Text('${photo['nombre_original']}'),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialog, false),
            child: const Text('Volver a editar'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialog, true),
            child: const Text('Confirmar guardado'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    for (var i = 0; i < 4; i++) {
      measurements[i]['cloro_residual_mgL'] = chlorine[i].text.replaceAll(
        ',',
        '.',
      );
      measurements[i]['usuario_nombre'] = people[i].text.trim();
    }
    final payload = <String, dynamic>{
      'client_uuid': uuid,
      'centro_poblado_id': int.parse(centro!),
      'centro_nombre': items('centros')
          .firstWhere((e) => '${e['id']}' == centro)['nombre'],
      'nombre_fuente_captacion': system['nombre'],
      'sistema_agua_id': int.parse(sistema!),
      'tipo_sistema_agua': system['tipo_sistema'],
      'jass': jass == null
          ? null
          : items('jass').firstWhere((e) => '${e['id']}' == jass)['nombre'],
      'fecha_registro': fecha,
      'observacion_1': observation.text.trim(),
      'mediciones': measurements,
      'evidencias': photos,
      'dispositivo': 'Flutter Android',
    };
    setState(() {
      submitted = true;
      busy = true;
    });
    try {
      await widget.enqueue?.call(payload);
      if (mounted) Navigator.pop(context, true);
    } catch (_) {
      if (mounted) {
        setState(() {
          submitted = false;
          busy = false;
          message =
              'No se pudo guardar la ficha. El borrador sigue disponible.';
        });
      }
    }
  }

  @override
  void dispose() {
    observation.dispose();
    for (final c in [...chlorine, ...people]) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Registrar ficha de cloración')),
    bottomNavigationBar: SafeArea(
      minimum: const EdgeInsets.fromLTRB(16, 8, 16, 12),
      child: FilledButton.icon(
        onPressed: busy ? null : save,
        icon: const Icon(Icons.save_outlined),
        label: const Text('Guardar en dispositivo'),
      ),
    ),
    body: Form(
      key: form,
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Lugar de monitoreo',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: 12),
            select('Centro poblado', centro, items('centros'), (v) {
              setState(() {
                centro = v;
                sistema = null;
                jass = null;
              });
              persistDraft();
            }, locked: widget.visit != null),
            const SizedBox(height: 12),
            KeyedSubtree(
              key: ValueKey(centro),
              child: Column(
                children: [
                  select(
                    'Sistema de agua',
                    sistema,
                    items('sistemas')
                        .where((e) => '${e['centro_poblado_id']}' == centro)
                        .toList(),
                    (v) {
                      setState(() => sistema = v);
                      persistDraft();
                    },
                    locked: widget.visit != null,
                  ),
                  const SizedBox(height: 12),
                  select(
                    'JASS',
                    jass,
                    items('jass')
                        .where((e) => '${e['centro_poblado_id']}' == centro)
                        .toList(),
                    (v) {
                      setState(() => jass = v);
                      persistDraft();
                    },
                    required: false,
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),
            Text('Mediciones', style: Theme.of(context).textTheme.titleLarge),
            for (var i = 0; i < 4; i++) ...[
              const SizedBox(height: 12),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: CircleAvatar(child: Text('${i + 1}')),
                        title: Text(
                          i == 3 ? 'Última vivienda' : points[i],
                          style: Theme.of(context).textTheme.titleMedium,
                        ),
                      ),
                      TextFormField(
                        controller: chlorine[i],
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        decoration: const InputDecoration(
                          labelText: 'Cloro residual (mg/L)',
                        ),
                        validator: (v) {
                          final n = double.tryParse(
                            (v ?? '').replaceAll(',', '.'),
                          );
                          return n == null || !n.isFinite || n < 0 || n > 999.99
                              ? 'Ingresa un valor entre 0 y 999.99'
                              : null;
                        },
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: people[i],
                        decoration: const InputDecoration(
                          labelText: 'Persona que atendió (opcional)',
                        ),
                      ),
                      Row(
                        children: [
                          IconButton(
                            tooltip: 'Capturar coordenadas',
                            onPressed: busy ? null : () => gps(i),
                            icon: const Icon(Icons.my_location),
                          ),
                          Expanded(
                            child: Text(
                              'GPS: ${measurements[i]['gps_estado']}${measurements[i]['precision_gps'] == null ? '' : ' · ±${(measurements[i]['precision_gps'] as num).round()} m'}',
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ],
            const SizedBox(height: 24),
            Text(
              'Evidencias y notas',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: 12),
            TextField(
              controller: observation,
              decoration: const InputDecoration(
                labelText: 'Observaciones generales',
              ),
              maxLines: 3,
            ),
            Row(
              children: [
                IconButton(
                  tooltip: 'Tomar foto',
                  onPressed: busy ? null : () => photo(ImageSource.camera),
                  icon: const Icon(Icons.camera_alt_outlined),
                ),
                IconButton(
                  tooltip: 'Elegir foto',
                  onPressed: busy ? null : () => photo(ImageSource.gallery),
                  icon: const Icon(Icons.photo_library_outlined),
                ),
                Text('${photos.length} fotos'),
              ],
            ),
            for (final image in photos.toList())
              ListTile(
                title: Text('${image['nombre_original']}'),
                trailing: IconButton(
                  tooltip: 'Quitar foto',
                  onPressed: () {
                    setState(() => photos.remove(image));
                    persistDraft();
                  },
                  icon: const Icon(Icons.delete_outline),
                ),
              ),
            if (message.isNotEmpty) Text(message),
          ],
        ),
      ),
    ),
  );
}
