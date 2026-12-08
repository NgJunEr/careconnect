import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:careconnect/features/auth/presentation/sign_in_controller.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeAuthRepository implements AuthRepository {
  _FakeAuthRepository({this.fail = false});

  final bool fail;

  @override
  Future<void> signOut() async {}

  @override
  Future<void> signIn({required String email, required String password}) async {
    if (fail) throw const AuthException('Invalid email or password. Please try again.');
  }
}

ProviderContainer _container(AuthRepository repo) {
  final container = ProviderContainer(
    overrides: [authRepositoryProvider.overrideWithValue(repo)],
  );
  addTearDown(container.dispose);
  return container;
}

void main() {
  test('returns true and has no error when sign-in succeeds', () async {
    final container = _container(_FakeAuthRepository());

    final ok = await container
        .read(signInControllerProvider.notifier)
        .signIn('maya@example.test', 'correct-horse-battery');

    expect(ok, isTrue);
    expect(container.read(signInControllerProvider).hasError, isFalse);
  });

  test('returns false and exposes the message when sign-in fails', () async {
    final container = _container(_FakeAuthRepository(fail: true));

    final ok = await container
        .read(signInControllerProvider.notifier)
        .signIn('maya@example.test', 'wrong');

    expect(ok, isFalse);
    expect(
      container.read(signInControllerProvider).error,
      isA<AuthException>(),
    );
  });
}