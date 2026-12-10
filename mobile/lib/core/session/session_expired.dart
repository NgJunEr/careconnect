import 'package:flutter_riverpod/flutter_riverpod.dart';

/// True when the server ended the session (an expired or revoked token),
/// so the sign-in screen can explain why the patient is back there.
class SessionExpired extends Notifier<bool> {
  @override
  bool build() => false;

  void expire() => state = true;

  void clear() => state = false;
}

final sessionExpiredProvider = NotifierProvider<SessionExpired, bool>(SessionExpired.new);