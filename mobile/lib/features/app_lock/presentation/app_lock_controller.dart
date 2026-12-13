import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/session/session_expired.dart';
import '../../../core/storage/token_storage.dart';
import '../../auth/data/api_auth_repository.dart';
import '../data/secure_pin_storage.dart';
import '../domain/app_lock.dart';

/// How long the app can be in the background before it asks for the PIN.
const lockTimeout = Duration(minutes: 1);

/// Overridden in tests so time can be moved forward.
final lockClockProvider = Provider<DateTime Function()>((ref) => DateTime.now);

/// [hasPin] is false when nobody is signed in, so the lock never shows on sign-in.
class LockState {
  const LockState({this.hasPin = false, this.locked = false});

  final bool hasPin;
  final bool locked;
}

class AppLockController extends Notifier<LockState> {
  DateTime? _backgroundedAt;
  String? _owner;

  AppLock get _lock => ref.read(appLockProvider);

  @override
  LockState build() {
    // The server ended the session: the patient is back at sign-in, so no lock.
    ref.listen(sessionExpiredProvider, (previous, expired) {
      if (expired) deactivate();
    });
    return const LockState();
  }

  /// Call after every successful sign-in.
  Future<void> start(String email) async {
    _owner = email;
    await _lock.forgetUnlessOwnedBy(email);
    state = LockState(hasPin: await _lock.hasPin());
  }

  /// Call once when the app opens. If it opens straight onto a signed-in screen
  /// (a restored web page, later a notification) and a PIN exists, start locked.
  Future<void> restore(String location) async {
    if (location.startsWith('/sign-in') || location.startsWith('/register')) return;

    final signedIn = await ref.read(tokenStorageProvider).read() != null;
    final owner = await _lock.owner();
    if (!signedIn || owner == null) return;
    // The session may have ended while we were reading storage.
    if (ref.read(sessionExpiredProvider)) return;

    _owner = owner;
    state = const LockState(hasPin: true, locked: true);
  }

  Future<void> enable(String pin) async {
    final owner = _owner;
    if (owner == null) throw StateError('Sign in before setting a PIN.');

    await _lock.setPin(pin, owner: owner);
    state = const LockState(hasPin: true);
  }

  Future<void> disable() async {
    await _lock.clear();
    state = const LockState();
  }

  /// Signed out on purpose: the PIN belongs to this sign-in only.
  Future<void> forget() async {
    await _lock.clear();
    deactivate();
  }

  /// Switches the lock off without deleting the PIN (session ended or signed out).
  void deactivate() {
    _backgroundedAt = null;
    _owner = null;
    state = const LockState();
  }

  void appPaused() => _backgroundedAt ??= ref.read(lockClockProvider)();

  void appResumed() {
    final since = _backgroundedAt;
    _backgroundedAt = null;
    if (since == null || !state.hasPin) return;

    if (ref.read(lockClockProvider)().difference(since) >= lockTimeout) {
      state = const LockState(hasPin: true, locked: true);
    }
  }

  Future<PinResult> unlock(String pin) async {
    final result = await _lock.verify(pin);

    switch (result) {
      case PinResult.correct:
        state = const LockState(hasPin: true);
      case PinResult.wrong:
        break;
      case PinResult.lockedOut:
        // Too many wrong PINs: the PIN is already removed, now end the session.
        await ref.read(authRepositoryProvider).signOut();
        _endSession();
    }
    return result;
  }

  /// Used by the lock screen: signs out, forgets the PIN and shows the sign-in screen.
  Future<void> signOut() async {
    await ref.read(authRepositoryProvider).signOut();
    await _lock.clear();
    _endSession();
  }

  // Also sends the app back to sign-in, because the router listens to this.
  void _endSession() {
    deactivate();
    ref.read(sessionExpiredProvider.notifier).expire();
  }
}

final appLockControllerProvider =
    NotifierProvider<AppLockController, LockState>(AppLockController.new);