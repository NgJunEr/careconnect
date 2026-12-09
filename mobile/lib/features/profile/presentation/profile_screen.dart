import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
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
    await ref.read(authRepositoryProvider).signOut();
    if (context.mounted) context.go('/sign-in');
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profile = ref.watch(profileProvider);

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