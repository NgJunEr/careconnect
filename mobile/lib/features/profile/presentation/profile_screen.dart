import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../../app_lock/presentation/app_lock_controller.dart';
import '../../app_lock/presentation/set_pin_dialog.dart';
import '../../auth/data/api_auth_repository.dart';
import '../data/api_profile_repository.dart';
import '../domain/patient_profile.dart';

// autoDispose: patient data is dropped once the screen is closed.
final profileProvider = FutureProvider.autoDispose<PatientProfile>(
  (ref) => ref.watch(profileRepositoryProvider).me(),
  retry: (_, _) => null,
);

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  Future<void> _signOut(BuildContext context, WidgetRef ref) async {
    // Read before awaiting: the screen may be gone by the time the calls finish.
    final auth = ref.read(authRepositoryProvider);
    final lock = ref.read(appLockControllerProvider.notifier);

    await auth.signOut();
    await lock.forget();
    if (context.mounted) context.go('/sign-in');
  }

  Future<void> _toggleLock(BuildContext context, WidgetRef ref, bool on) async {
    final lock = ref.read(appLockControllerProvider.notifier);

    if (!on) {
      await lock.disable();
      return;
    }

    final pin = await showDialog<String>(
      context: context,
      builder: (_) => const SetPinDialog(),
    );
    if (pin != null) await lock.enable(pin);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profile = ref.watch(profileProvider);
    final lockOn = ref.watch(appLockControllerProvider.select((s) => s.hasPin));

    return Scaffold(
      appBar: AppBar(title: const Text('Profile')),
      body: ListView(
        padding: const EdgeInsets.all(AppSpacing.md),
        children: [
          ...profile.when(
            loading: () => [const Center(child: CircularProgressIndicator())],
            error: (error, _) => [
              Text('$error', textAlign: TextAlign.center),
              TextButton(
                onPressed: () => ref.invalidate(profileProvider),
                child: const Text('Try again'),
              ),
            ],
            data: (patient) => [
              Text(patient.name, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: AppSpacing.md),
              Card(
                child: Column(
                  children: [
                    _row('Date of birth', DateFormat('d MMM yyyy').format(patient.birthDate)),
                    _row('Email', patient.email),
                    _row('Phone', patient.phone),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              const Text('To change these details, please contact the clinic.'),
            ],
          ),
          const SizedBox(height: AppSpacing.lg),
          Card(
            child: SwitchListTile(
              key: const Key('app-lock-switch'),
              secondary: const Icon(Icons.lock_outline),
              title: const Text('App lock'),
              subtitle: const Text(
                'Ask for a PIN when you come back after a minute away.',
              ),
              value: lockOn,
              onChanged: (on) => _toggleLock(context, ref, on),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          // Outside the data state so a patient can always sign out.
          OutlinedButton.icon(
            onPressed: () => _signOut(context, ref),
            icon: const Icon(Icons.logout),
            label: const Text('Sign out'),
          ),
        ],
      ),
    );
  }

  Widget _row(String label, String? value) {
    return ListTile(title: Text(label), subtitle: Text(value ?? 'Not provided'));
  }
}