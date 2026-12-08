import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/api_appointment_repository.dart';
import '../domain/appointment.dart';
import '../domain/appointment_repository.dart';
import 'appointment_format.dart';
import 'appointment_providers.dart';

class AppointmentDetailScreen extends ConsumerWidget {
  const AppointmentDetailScreen({super.key, required this.id});

  final String id;

  Future<void> _cancel(BuildContext context, WidgetRef ref) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: const Text('Cancel this appointment?'),
        content: const Text('The clinic will be told that you cancelled.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialog).pop(false),
            child: const Text('Keep it'),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialog).pop(true),
            child: const Text('Yes, cancel'),
          ),
        ],
      ),
    );
    if (confirmed != true || !context.mounted) return;

    final messenger = ScaffoldMessenger.of(context);
    try {
      await ref.read(appointmentRepositoryProvider).cancel(id);
      messenger.showSnackBar(const SnackBar(content: Text('Appointment cancelled.')));
    } on AppointmentException catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    }
    if (context.mounted) ref.invalidate(appointmentsProvider);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final appointments = ref.watch(appointmentsProvider);
    Appointment? found;
    for (final item in appointments.value ?? const <Appointment>[]) {
      if (item.id == id) found = item;
    }

    return Scaffold(
      appBar: AppBar(title: const Text('Appointment')),
      body: found == null
          ? Center(
              child: appointments.isLoading
                  ? const CircularProgressIndicator()
                  : const Text('Appointment not available.'),
            )
          : ListView(
              padding: const EdgeInsets.all(AppSpacing.md),
              children: [
                _Row('Status', found.status.label),
                _Row(found.start == null ? 'Requested time' : 'Time', formatWhen(found.when)),
                _Row('Clinician', found.clinicianName ?? 'To be assigned'),
                _Row('Reason', found.reason ?? '-'),
                if (found.cancellationReason != null)
                  _Row('Cancellation reason', found.cancellationReason!),
                if (found.isUpcoming(DateTime.now())) ...[
                  const SizedBox(height: AppSpacing.lg),
                  FilledButton(
                    onPressed: () => _cancel(context, ref),
                    child: const Text('Cancel appointment'),
                  ),
                ],
              ],
            ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme;

    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: text.labelMedium),
          const SizedBox(height: AppSpacing.xs),
          Text(value, style: text.bodyLarge),
        ],
      ),
    );
  }
}
