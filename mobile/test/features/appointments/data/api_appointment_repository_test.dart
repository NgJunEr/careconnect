import 'dart:typed_data';

import 'package:careconnect/features/appointments/data/api_appointment_repository.dart';
import 'package:careconnect/features/appointments/domain/appointment.dart';
import 'package:careconnect/features/appointments/domain/appointment_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

/// Answers every request with a fixed status and body, and remembers the request.
class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.status, this.body);

  final int status;
  final String body;
  RequestOptions? last;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    last = options;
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

ApiAppointmentRepository _repo(_FakeAdapter adapter) {
  final dio = Dio(BaseOptions(baseUrl: 'http://test.local/api/v1'))..httpClientAdapter = adapter;
  return ApiAppointmentRepository(dio);
}

void main() {
  test('reads appointments from a FHIR bundle', () async {
    final adapter = _FakeAdapter(
      200,
      '{"resourceType":"Bundle","entry":[{"resource":{"resourceType":"Appointment",'
      '"id":"7","status":"booked","start":"2027-01-05T06:00:00+00:00",'
      '"reasonCode":[{"text":"Blood pressure review"}],'
      '"participant":[{"actor":{"reference":"Patient/1"}},'
      '{"actor":{"reference":"Practitioner/2","display":"Dr. Chen"}}]}}]}',
    );

    final result = await _repo(adapter).list();

    expect(result.single.status, AppointmentStatus.booked);
    expect(result.single.reason, 'Blood pressure review');
    expect(result.single.clinicianName, 'Dr. Chen');
    expect(result.single.start!.toUtc(), DateTime.utc(2027, 1, 5, 6));
  });

  test('sends the requested time in UTC', () async {
    final adapter = _FakeAdapter(201, '{}');
    final local = DateTime(2027, 1, 5, 14);

    await _repo(adapter).request(start: local, reason: 'Check-up', practitionerId: '2');

    final data = adapter.last!.data as Map;
    expect(data['requested_start'], local.toUtc().toIso8601String());
    expect(data['requested_start'], endsWith('Z'));
    expect(data['practitioner_id'], 2);
  });

  test('a conflict on cancel gives a friendly message', () async {
    final repo = _repo(_FakeAdapter(409, '{}'));

    await expectLater(
      repo.cancel('7'),
      throwsA(
        isA<AppointmentException>().having((e) => e.message, 'message', contains('no longer')),
      ),
    );
  });
}
