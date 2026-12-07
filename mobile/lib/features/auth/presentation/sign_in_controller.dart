import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/api_auth_repository.dart';

/// Holds the state of the sign-in action: idle, loading, success or error.
class SignInController extends Notifier<AsyncValue<void>> {
  @override
  AsyncValue<void> build() => const AsyncData(null); // idle: ready for input

  /// Returns true when sign-in succeeded.
  Future<bool> signIn(String email, String password) async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(
      () => ref.read(authRepositoryProvider).signIn(email: email, password: password),
    );
    return !state.hasError;
  }
}

final signInControllerProvider =
    NotifierProvider<SignInController, AsyncValue<void>>(SignInController.new);