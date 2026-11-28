import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sgmcr_campo/asistencia.dart';

void main() {
  testWidgets(
    'Actualizar distingue la cita confirmada de la solicitud en proceso',
    (tester) async {
      var estadoCita = 'Programada';
      await tester.pumpWidget(
        MaterialApp(
          home: Asistencia(
            catalogs: const {},
            readableError: (error) => error,
            api: (route, [body]) async => {
              'data': [
                {
                  'motivo': 'Cloro bajo',
                  'sistema': 'Sistema de prueba',
                  'fecha_solicitud': '2026-11-13',
                  'estado': 'En Proceso',
                  'estado_cita': estadoCita,
                  'fecha_programada': '2026-11-16',
                  'hora_programada': '09:30:00',
                },
              ],
            },
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Cita: Programada'), findsOneWidget);
      estadoCita = 'Confirmada';
      await tester.tap(find.byTooltip('Actualizar solicitudes'));
      await tester.pumpAndSettle();
      expect(find.text('Cita: Confirmada'), findsOneWidget);
      expect(find.text('Solicitud: En Proceso'), findsOneWidget);
      expect(find.text('2026-11-16 · 09:30'), findsOneWidget);
    },
  );
}
