import 'dart:typed_data';

import 'package:careconnect/features/medications/data/api_medication_repository.dart';
import 'package:careconnect/features/medications/domain/medication_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.status, this.body);

  final int status;
  final String body;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    return ResponseBody.fromString(
      body,
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

ApiMedicationRepository _repo(_FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiMedicationRepository(dio);
}

void main() {
  test('reads medications from a FHIR bundle', () async {
    final adapter = _FakeAdapter(
      200,
      '{"resourceType":"Bundle","entry":[{"resource":{"resourceType":"MedicationRequest",'
      '"id":"3","status":"active","intent":"order",'
      '"medicationCodeableConcept":{"text":"Lisinopril 10 mg"},'
      '"requester":{"reference":"Practitioner/2","display":"Dr. Chen"},'
      '"authoredOn":"2026-01-15",'
      '"dosageInstruction":[{"text":"Take 1 tablet.",'
      '"timing":{"repeat":{"timeOfDay":["08:00:00"]}}}]}}]}',
    );

    final medication = (await _repo(adapter).list()).single;

    expect(medication.name, 'Lisinopril 10 mg');
    expect(medication.directions, 'Take 1 tablet.');
    expect(medication.doseTimes, ['08:00']);
    expect(medication.startDate, DateTime(2026, 1, 15));
    expect(medication.prescriberName, 'Dr. Chen');
    expect(medication.isActive, isTrue);
  });

  test('an ended session gives a friendly message', () async {
    final repo = _repo(_FakeAdapter(401, '{}'));

    await expectLater(
      repo.list(),
      throwsA(isA<MedicationException>().having((e) => e.message, 'message', contains('session'))),
    );
  });
}