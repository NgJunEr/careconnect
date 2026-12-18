import 'dart:typed_data';

import 'package:careconnect/features/medications/data/api_dose_repository.dart';
import 'package:careconnect/features/medications/domain/dose_repository.dart';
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

ApiDoseRepository _repo(_FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiDoseRepository(dio);
}

const _administration = '{"resourceType":"MedicationAdministration","id":"9",'
    '"status":"completed","request":{"reference":"MedicationRequest/3"},'
    '"extension":[{"url":"scheduled-time","valueString":"08:00"}]}';

void main() {
  test("reads today's doses from a FHIR bundle", () async {
    final adapter = _FakeAdapter(
      200,
      '{"resourceType":"Bundle","entry":[{"resource":$_administration}]}',
    );

    final dose = (await _repo(adapter).today()).single;

    expect(dose.id, '9');
    expect(dose.medicationId, '3');
    expect(dose.time, '08:00');
  });

  test('marking a dose returns the recorded dose', () async {
    final dose = await _repo(_FakeAdapter(201, _administration))
        .markTaken(medicationId: '3', time: '08:00');

    expect(dose.id, '9');
    expect(dose.medicationId, '3');
  });

  test('a dose that is not due gives a friendly message', () async {
    final repo = _repo(_FakeAdapter(422, '{"message":"That dose is not due for this medication."}'));

    await expectLater(
      repo.markTaken(medicationId: '3', time: '09:00'),
      throwsA(isA<DoseException>().having((e) => e.message, 'message', contains("isn't due"))),
    );
  });
}