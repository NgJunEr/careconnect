import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/api_medication_repository.dart';
import '../domain/medication.dart';

// autoDispose: patient data is dropped once the screen is closed.
final medicationsProvider = FutureProvider.autoDispose<List<Medication>>(
  (ref) => ref.watch(medicationRepositoryProvider).list(),
  retry: (_, _) => null,
);

class MedicationsScreen extends ConsumerWidget {
  const MedicationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final medications = ref.watch(medicationsProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Medications')),
      body: medications.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text('$error', textAlign: TextAlign.center),
              TextButton(
                onPressed: () => ref.invalidate(medicationsProvider),
                child: const Text('Try again'),
              ),
            ],
          ),
        ),
        data: (all) => all.isEmpty
            ? const Center(child: Text('No medications yet.'))
            : _content(context, all),
      ),
    );
  }

  Widget _content(BuildContext context, List<Medication> all) {
    final heading = Theme.of(context).textTheme.titleLarge;
    final schedule = dailySchedule(all, DateTime.now());

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.md),
      children: [
        Text("Today's schedule", style: heading),
        const SizedBox(height: AppSpacing.sm),
        if (schedule.isEmpty) const Text('Nothing due today.'),
        for (final slot in schedule.entries) ...[
          Text(_time(slot.key), style: Theme.of(context).textTheme.titleMedium),
          for (final medication in slot.value)
            Card(
              child: ListTile(
                title: Text(medication.name),
                subtitle: Text(medication.directions),
              ),
            ),
          const SizedBox(height: AppSpacing.sm),
        ],
        const SizedBox(height: AppSpacing.lg),
        Text('All medications', style: heading),
        const SizedBox(height: AppSpacing.sm),
        for (final medication in all)
          Card(
            child: ListTile(
              title: Text(medication.name),
              subtitle: Text(
                '${medication.directions}\n'
                'From ${DateFormat('d MMM yyyy').format(medication.startDate)}'
                '${medication.prescriberName == null ? '' : ' · ${medication.prescriberName}'}',
              ),
              trailing: Text(medication.isActive ? 'Active' : 'Stopped'),
            ),
          ),
      ],
    );
  }

  /// "20:00" becomes "8:00 PM".
  String _time(String value) {
    final parts = value.split(':');
    return DateFormat('h:mm a')
        .format(DateTime(2000, 1, 1, int.parse(parts[0]), int.parse(parts[1])));
  }
}