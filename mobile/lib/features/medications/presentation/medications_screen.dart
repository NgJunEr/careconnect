import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/api_dose_repository.dart';
import '../data/api_medication_repository.dart';
import '../domain/dose.dart';
import '../domain/dose_repository.dart';
import '../domain/medication.dart';

// autoDispose: patient data is dropped once the screen is closed.
final medicationsProvider = FutureProvider.autoDispose<List<Medication>>(
  (ref) => ref.watch(medicationRepositoryProvider).list(),
  retry: (_, _) => null,
);

/// The doses marked as taken today.
final dosesProvider = FutureProvider.autoDispose<List<TakenDose>>(
  (ref) => ref.watch(doseRepositoryProvider).today(),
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
            : _content(context, ref, all),
      ),
    );
  }

  /// Runs a dose action, then reloads today's doses. A failure shows a message.
  Future<void> _run(BuildContext context, WidgetRef ref, Future<void> Function() action) async {
    final messenger = ScaffoldMessenger.of(context);
    try {
      await action();
      if (context.mounted) ref.invalidate(dosesProvider);
    } on DoseException catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  Widget _content(BuildContext context, WidgetRef ref, List<Medication> all) {
    final heading = Theme.of(context).textTheme.titleLarge;
    final schedule = dailySchedule(all, DateTime.now());
    // Null until today's doses have loaded: the buttons wait for it.
    final taken = ref.watch(dosesProvider).value;

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.md),
      children: [
        Text("Today's schedule", style: heading),
        const SizedBox(height: AppSpacing.sm),
        if (schedule.isEmpty) const Text('Nothing due today.'),
        for (final slot in schedule.entries) ...[
          Text(_time(slot.key), style: Theme.of(context).textTheme.titleMedium),
          for (final medication in slot.value)
            _doseCard(context, ref, medication, slot.key, taken),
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

  Widget _doseCard(
    BuildContext context,
    WidgetRef ref,
    Medication medication,
    String time,
    List<TakenDose>? taken,
  ) {
    final dose = taken
        ?.where((d) => d.medicationId == medication.id && d.time == time)
        .firstOrNull;
    final repository = ref.read(doseRepositoryProvider);

    Widget? action;
    if (taken != null) {
      action = dose == null
          ? SizedBox(
              width: 130,
              child: FilledButton.tonal(
                key: Key('take-${medication.id}-$time'),
                onPressed: () => _run(
                  context,
                  ref,
                  () => repository.markTaken(medicationId: medication.id, time: time),
                ),
                child: const Text('Mark taken'),
              ),
            )
          : TextButton.icon(
              key: Key('undo-${medication.id}-$time'),
              onPressed: () => _run(context, ref, () => repository.undo(dose.id)),
              icon: const Icon(Icons.undo),
              label: const Text('Undo'),
            );
    }

    return Card(
      child: ListTile(
        title: Text(medication.name),
        subtitle: Text(
          dose == null ? medication.directions : '${medication.directions}\nMarked as taken',
        ),
        trailing: action,
      ),
    );
  }

  /// "20:00" becomes "8:00 PM".
  String _time(String value) {
    final parts = value.split(':');
    return DateFormat('h:mm a')
        .format(DateTime(2000, 1, 1, int.parse(parts[0]), int.parse(parts[1])));
  }
}