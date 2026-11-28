import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sgmcr_campo/campo.dart';

void main() {
  testWidgets('Restaura el borrador y avisa de cloro bajo antes de guardar', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(800, 2600));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    Map<String, dynamic>? draft;
    final catalogs = <String, dynamic>{
      'centros': [
        {'id': 2, 'nombre': 'Centro de prueba'},
      ],
      'sistemas': [
        {'id': 12, 'centro_poblado_id': 2, 'nombre': 'Captación'},
      ],
      'reglas': {'min_mgL': 0.5},
    };
    const visit = {'centro_poblado_id': 2, 'sistema_agua_id': 12};
    await tester.pumpWidget(
      MaterialApp(
        home: Ficha(
          catalogs: catalogs,
          visit: visit,
          saveDraft: (value) async => draft = value,
        ),
      ),
    );
    final fields = find.byType(TextFormField);
    for (var i = 0; i < 4; i++) {
      await tester.enterText(fields.at(i), i == 0 ? '0.30' : '0.70');
    }
    expect(draft?['cloro'][0], '0.30');
    await tester.pumpWidget(const SizedBox());
    await tester.pumpWidget(
      MaterialApp(
        home: Ficha(catalogs: catalogs, visit: visit, draft: draft),
      ),
    );
    expect(find.text('0.30'), findsOneWidget);
    await tester.tap(find.text('Guardar en dispositivo'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Fuera del rango configurado'), findsOneWidget);
    expect(find.text('Confirmar guardado'), findsOneWidget);
  });

  test('Recupera el sistema de una ficha antigua sin cambiar su UUID', () {
    final legacy = {
      'client_uuid': 'ficha-antigua',
      'centro_poblado_id': 2,
      'nombre_fuente_captacion': 'Captacion',
      'mediciones': [0.8, 0.7, 0.6, 0.5],
      'evidencias': ['foto'],
    };
    final system = {
      'id': '12',
      'centro_poblado_id': '2',
      'nombre': 'Captacion',
    };
    final other = {...system, 'id': 13, 'centro_poblado_id': 3};
    expect(recoverLegacyFicha(legacy, [other, system]), {
      ...legacy,
      'sistema_agua_id': 12,
    });
    expect(legacy.containsKey('sistema_agua_id'), isFalse);
    expect(recoverLegacyFicha(legacy, [other]), isNull);
    expect(
      recoverLegacyFicha(legacy, [
        system,
        {...system, 'id': 14},
      ]),
      isNull,
    );
  });

  testWidgets('Impide guardar fichas incompletas', (tester) async {
    await tester.binding.setSurfaceSize(const Size(800, 3000));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(const MaterialApp(home: Ficha(catalogs: {})));
    await tester.ensureVisible(find.text('Guardar en dispositivo'));
    await tester.tap(find.text('Guardar en dispositivo'));
    await tester.pump();
    expect(find.byType(Ficha), findsOneWidget);
    expect(find.text('Ingresa un valor entre 0 y 999.99'), findsWidgets);
  });

  testWidgets(
    'Mantiene visible Guardar al recorrer una ficha en un móvil estrecho',
    (tester) async {
      await tester.binding.setSurfaceSize(const Size(320, 640));
      addTearDown(() => tester.binding.setSurfaceSize(null));
      await tester.pumpWidget(const MaterialApp(home: Ficha(catalogs: {})));
      final save = find.text('Guardar en dispositivo');
      expect(save.hitTestable(), findsOneWidget);
      await tester.ensureVisible(find.text('Evidencias y notas'));
      await tester.pumpAndSettle();
      expect(find.text('Evidencias y notas').hitTestable(), findsOneWidget);
      expect(save.hitTestable(), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
