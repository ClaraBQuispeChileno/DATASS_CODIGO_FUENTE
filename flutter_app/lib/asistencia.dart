import 'package:flutter/material.dart';

class Asistencia extends StatefulWidget {
  const Asistencia({
    super.key,
    required this.catalogs,
    required this.api,
    required this.readableError,
  });

  final Map<String, dynamic> catalogs;
  final Future<Map<String, dynamic>> Function(String, [Map<String, dynamic>?])
  api;
  final String Function(String) readableError;

  @override
  State<Asistencia> createState() => _AsistenciaState();
}

class _AsistenciaState extends State<Asistencia> {
  final form = GlobalKey<FormState>();
  final motivo = TextEditingController();
  final descripcion = TextEditingController();
  int? sistema;
  bool sending = false;
  bool loading = false;
  String? notice;
  String? historyError;
  List<dynamic> history = [];

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    if (loading) return;
    setState(() => loading = true);
    try {
      final result = await widget.api('/asistencias');
      if (mounted) {
        setState(() {
          history = result['data'] as List;
          historyError = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => historyError = widget.readableError('$e'));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> send() async {
    if (sending || !form.currentState!.validate()) return;
    setState(() {
      sending = true;
      notice = null;
    });
    try {
      final result = await widget.api('/asistencias', {
        'sistema_agua_id': sistema,
        'motivo': motivo.text.trim(),
        'descripcion': descripcion.text.trim(),
      });
      if (!mounted) return;
      motivo.clear();
      descripcion.clear();
      setState(
        () => notice =
            'Solicitud #${result['data']['id']} registrada. Pendiente de revisión.',
      );
      await load();
    } catch (e) {
      if (mounted) setState(() => notice = widget.readableError('$e'));
    } finally {
      if (mounted) setState(() => sending = false);
    }
  }

  @override
  void dispose() {
    motivo.dispose();
    descripcion.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final systems = widget.catalogs['sistemas'] as List? ?? [];
    final centers = {
      for (final c in widget.catalogs['centros'] as List? ?? [])
        '${c['id']}': '${c['nombre']}',
    };
    return Scaffold(
      appBar: AppBar(title: const Text('Asistencia técnica')),
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: load,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              if (systems.isEmpty)
                const Text(
                  'No hay sistemas de agua disponibles para tu cuenta. Actualiza los catálogos o consulta con el administrador.',
                )
              else
                Form(
                  key: form,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      DropdownButtonFormField<int>(
                        isExpanded: true,
                        decoration: const InputDecoration(
                          labelText: 'Sistema de agua',
                        ),
                        items: [
                          for (final s in systems)
                            DropdownMenuItem(
                              value: int.parse('${s['id']}'),
                              child: Text(
                                '${centers['${s['centro_poblado_id']}'] ?? ''} · ${s['nombre']}',
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                        ],
                        onChanged: sending ? null : (value) => sistema = value,
                        validator: (value) =>
                            value == null ? 'Selecciona un sistema' : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: motivo,
                        enabled: !sending,
                        decoration: const InputDecoration(labelText: 'Motivo'),
                        validator: (value) => (value ?? '').trim().isEmpty
                            ? 'Ingresa el motivo'
                            : null,
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: descripcion,
                        enabled: !sending,
                        minLines: 2,
                        maxLines: 4,
                        decoration: const InputDecoration(
                          labelText: 'Detalles (opcional)',
                        ),
                      ),
                      const SizedBox(height: 12),
                      FilledButton.icon(
                        onPressed: sending ? null : send,
                        icon: const Icon(Icons.send_outlined),
                        label: Text(sending ? 'Enviando…' : 'Enviar solicitud'),
                      ),
                    ],
                  ),
                ),
              if (notice != null)
                Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: Text(notice!),
                ),
              const SizedBox(height: 20),
              Row(
                children: [
                  const Expanded(child: Text('Mis solicitudes')),
                  IconButton(
                    tooltip: 'Actualizar solicitudes',
                    onPressed: loading || sending ? null : load,
                    icon: const Icon(Icons.refresh),
                  ),
                ],
              ),
              if (loading)
                const LinearProgressIndicator()
              else if (historyError != null)
                Text(historyError!)
              else if (history.isEmpty)
                const Text('Aún no tienes solicitudes.'),
              for (final item in history)
                ListTile(
                  title: Text('${item['motivo']}'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => showDialog<void>(
                    context: context,
                    builder: (dialog) => AlertDialog(
                      title: Text('Solicitud #${item['id'] ?? ''}'),
                      content: SingleChildScrollView(
                        child: Text(
                          [
                            '${item['motivo']}',
                            'Sistema: ${item['sistema'] ?? item['centro_poblado']}',
                            'Solicitud: ${item['estado']}',
                            if (item['estado_cita'] != null)
                              'Cita: ${item['estado_cita']} · ${item['fecha_programada']} · ${item['hora_programada']}',
                            if ('${item['motivo_rechazo'] ?? ''}'
                                .trim()
                                .isNotEmpty)
                              'Motivo del rechazo: ${item['motivo_rechazo']}',
                            if (item['fecha_atencion'] != null)
                              'Fecha de atención: ${item['fecha_atencion']}',
                          ].join('\n\n'),
                        ),
                      ),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.pop(dialog),
                          child: const Text('Cerrar'),
                        ),
                      ],
                    ),
                  ),
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${item['sistema'] ?? item['centro_poblado']} · ${item['fecha_solicitud']}',
                      ),
                      Text('Solicitud: ${item['estado']}'),
                      if (item['estado_cita'] != null) ...[
                        Text(
                          'Cita: ${item['estado_cita']}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        Text(
                          [
                            if (item['fecha_programada'] != null)
                              item['fecha_programada'],
                            if (item['hora_programada'] case final String hora)
                              hora.split(':').take(2).join(':'),
                          ].join(' · '),
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
