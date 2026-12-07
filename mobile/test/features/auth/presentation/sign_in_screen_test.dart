import 'package:careconnect/features/auth/data/api_auth_repository.dart';
import 'package:careconnect/features/auth/domain/auth_repository.dart';
import 'package:careconnect/features/auth/presentation/sign_in_screen.dart';
import 'package:careconnect/features/home/presentation/home_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

class _FakeAuthRepository implements AuthRepository {
  _FakeAuthRepository({this.fail = false});

  final bool fail;

  @override
  Future<void> signIn({required String email, required String password}) async {
    if (fail) throw const AuthException('Invalid email or password. Please try again.');
  }
}

Widget _app(AuthRepository repo) {
  final router = GoRouter(
    routes: [
      GoRoute(path: '/', builder: (context, state) => const SignInScreen()),
      GoRoute(path: '/home', builder: (context, state) => const HomeScreen()),
    ],
  );

  return ProviderScope(
    overrides: [authRepositoryProvider.overrideWithValue(repo)],
    child: MaterialApp.router(routerConfig: router),
  );
}

void main() {
  Future<void> pumpScreen(WidgetTester tester, AuthRepository repo) async {
    await tester.binding.setSurfaceSize(const Size(430, 1000));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(_app(repo));
  }

  Finder signInButton() => find.widgetWithText(FilledButton, 'Sign in');

  testWidgets('shows the heading, both fields and the button', (tester) async {
    await pumpScreen(tester, _FakeAuthRepository());

    expect(find.text('Sign in'), findsNWidgets(2)); // heading + button
    expect(find.byKey(const Key('email-field')), findsOneWidget);
    expect(find.byKey(const Key('password-field')), findsOneWidget);
    expect(find.textContaining('Adult patients 18+'), findsOneWidget);
  });

  testWidgets('an empty form shows validation messages', (tester) async {
    await pumpScreen(tester, _FakeAuthRepository());

    await tester.tap(signInButton());
    await tester.pump();

    expect(find.text('Enter your email address'), findsOneWidget);
    expect(find.text('Enter your password'), findsOneWidget);
  });

  testWidgets('wrong credentials show the error banner', (tester) async {
    await pumpScreen(tester, _FakeAuthRepository(fail: true));

    await tester.enterText(find.byKey(const Key('email-field')), 'maya@example.test');
    await tester.enterText(find.byKey(const Key('password-field')), 'wrong-password');
    await tester.tap(signInButton());
    await tester.pumpAndSettle();

    expect(find.text('Invalid email or password. Please try again.'), findsOneWidget);
    expect(find.text('You are signed in'), findsNothing);
  });

  testWidgets('a successful sign-in opens the home screen', (tester) async {
    await pumpScreen(tester, _FakeAuthRepository());

    await tester.enterText(find.byKey(const Key('email-field')), 'maya@example.test');
    await tester.enterText(find.byKey(const Key('password-field')), 'correct-horse-battery');
    await tester.tap(signInButton());
    await tester.pumpAndSettle();

    expect(find.text('You are signed in'), findsOneWidget);
  });
}