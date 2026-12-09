import 'dart:typed_data';

import 'package:careconnect/features/health_summary/data/api_health_repository.dart';
import 'package:careconnect/features/health_summary/domain/health_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

/// Answers each path with its own body.
class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.status, this.bodies);

  final int status;
  final Map<String, String> bodies;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    return ResponseBody.fromString(
      bodies[options.path] ?? '{}',
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

ApiHealthRepository _repo(_FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiHealthRepository(dio);
}

String _bundle(String resources) => '{"resourceType":"Bundle","entry":[$resources]}';

void main() {
  test('builds the summary from three FHIR bundles', () async {
    final adapter = _FakeAdapter(200, {
      '/AllergyIntolerance': _bundle(
        '{"resource":{"id":"1","clinicalStatus":{"coding":[{"code":"active"}]},'
        '"criticality":"high","code":{"text":"Penicillin"},'
        '"reaction":[{"manifestation":[{"text":"Skin rash"}]}]}},'
        '{"resource":{"id":"2","clinicalStatus":{"coding":[{"code":"inactive"}]},'
        '"criticality":"low","code":{"text":"Peanut"}}}',
      ),
      '/Condition': _bundle(
        '{"resource":{"id":"1","clinicalStatus":{"coding":[{"code":"active"}]},'
        '"code":{"text":"Hypertension"},"onsetDateTime":"2024-03-01"}},'
        '{"resource":{"id":"2","clinicalStatus":{"coding":[{"code":"resolved"}]},'
        '"code":{"text":"Asthma"}}}',
      ),
      '/Observation': _bundle(
        '{"resource":{"id":"9","code":{"text":"Blood pressure"},'
        '"effectiveDateTime":"2026-12-02T02:00:00+00:00","component":['
        '{"valueQuantity":{"value":120.0,"unit":"mm[Hg]"}},'
        '{"valueQuantity":{"value":80.0,"unit":"mm[Hg]"}}]}},'
        '{"resource":{"id":"8","code":{"text":"Blood pressure"},'
        '"effectiveDateTime":"2026-12-01T02:00:00+00:00","component":['
        '{"valueQuantity":{"value":130.0,"unit":"mm[Hg]"}},'
        '{"valueQuantity":{"value":85.0,"unit":"mm[Hg]"}}]}},'
        '{"resource":{"id":"7","code":{"text":"Heart rate"},'
        '"effectiveDateTime":"2026-12-01T02:00:00+00:00",'
        '"valueQuantity":{"value":72.0,"unit":"/min"}}}',
      ),
    });

    final summary = await _repo(adapter).load();

    expect(summary.allergies.single.substance, 'Penicillin');
    expect(summary.allergies.single.reaction, 'Skin rash');
    expect(summary.allergies.single.isHighRisk, isTrue);
    expect(summary.conditions.single.name, 'Hypertension');
    // Only the newest reading of each type.
    expect(summary.vitals.map((v) => v.label), ['Blood pressure', 'Heart rate']);
    expect(summary.vitals.first.value, '120/80 mmHg');
    expect(summary.vitals.last.value, '72 /min');
  });

  test('an ended session gives a friendly message', () async {
    final repo = _repo(_FakeAdapter(401, {}));

    await expectLater(
      repo.load(),
      throwsA(isA<HealthException>().having((e) => e.message, 'message', contains('session'))),
    );
  });
}