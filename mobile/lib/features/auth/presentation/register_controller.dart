import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/api_registration_repository.dart';

/// Holds the state of the register action: idle, loading, success or error.
class RegisterController extends Notifier<AsyncValue<void>> {
  @override
  AsyncValue<void> build() => const AsyncData(null);

  /// Returns true when the account was created.
  Future<bool> register({
    required String name,
    required String email,
    String? phone,
    required DateTime dateOfBirth,
    required String password,
  }) async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(
      () => ref.read(registrationRepositoryProvider).register(
            name: name,
            email: email,
            phone: phone,
            dateOfBirth: dateOfBirth,
            password: password,
          ),
    );
    return !state.hasError;
  }
}

final registerControllerProvider =
    NotifierProvider<RegisterController, AsyncValue<void>>(RegisterController.new);