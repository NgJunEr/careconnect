import 'package:careconnect/core/session/session_expired.dart';
import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:careconnect/features/auth/presentation/sign_in_controller.dart';
import 'package:careconnect/features/auth/presentation/sign_in_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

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

ProviderContainer _container({bool fail = false}) {
  final container = ProviderContainer(
    overrides: [authRepositoryProvider.overrideWithValue(_FakeAuthRepository(fail: fail))],
  );
  addTearDown(container.dispose);
  return container;
}

void main() {
  testWidgets('the sign-in screen tells the patient their session ended', (tester) async {
    await tester.binding.setSurfaceSize(const Size(430, 1000));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final container = _container();
    container.read(sessionExpiredProvider.notifier).expire();

    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: container,
        child: MaterialApp.router(
          routerConfig: GoRouter(
            routes: [GoRoute(path: '/', builder: (context, state) => const SignInScreen())],
          ),
        ),
      ),
    );

    expect(find.text('Your session ended. Please sign in again.'), findsOneWidget);
  });

  test('signing in again clears the notice', () async {
    final container = _container();
    container.read(sessionExpiredProvider.notifier).expire();

    await container.read(signInControllerProvider.notifier).signIn('maya@example.test', 'x');

    expect(container.read(sessionExpiredProvider), isFalse);
  });

  test('a failed sign-in keeps the notice', () async {
    final container = _container(fail: true);
    container.read(sessionExpiredProvider.notifier).expire();

    await container.read(signInControllerProvider.notifier).signIn('maya@example.test', 'x');

    expect(container.read(sessionExpiredProvider), isTrue);
  });
}