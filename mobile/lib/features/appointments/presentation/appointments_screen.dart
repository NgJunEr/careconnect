import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../domain/appointment.dart';
import 'appointment_format.dart';
import 'appointment_providers.dart';

class AppointmentsScreen extends ConsumerWidget {
  const AppointmentsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final appointments = ref.watch(appointmentsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Appointments'),
        actions: [
          IconButton(
            tooltip: 'Health summary',
            icon: const Icon(Icons.favorite_outline),
            onPressed: () => context.go('/home/health'),
          ),
          IconButton(
            tooltip: 'Medications',
            icon: const Icon(Icons.medication_outlined),
            onPressed: () => context.go('/home/medications'),
          ),
          IconButton(
            tooltip: 'Profile',
            icon: const Icon(Icons.person_outline),
            onPressed: () => context.go('/home/profile'),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.go('/home/new'),
        icon: const Icon(Icons.add),
        label: const Text('Request'),
      ),
      body: appointments.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('$error', textAlign: TextAlign.center),
                const SizedBox(height: AppSpacing.md),
                TextButton(
                  onPressed: () => ref.invalidate(appointmentsProvider),
                  child: const Text('Try again'),
                ),
              ],
            ),
          ),
        ),
        data: (all) {
          final now = DateTime.now();
          final upcoming = all.where((a) => a.isUpcoming(now)).toList();
          // Newest first for history.
          final past = all
              .where((a) => !a.isUpcoming(now))
              .toList()
              .reversed
              .toList();

          return RefreshIndicator(
            onRefresh: () => ref.refresh(appointmentsProvider.future),
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              // Bottom space keeps the last card clear of the button.
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.md,
                AppSpacing.md,
                AppSpacing.md,
                96,
              ),
              children: [
                ..._section(
                  context,
                  'Upcoming',
                  upcoming,
                  'No upcoming appointments.',
                ),
                const SizedBox(height: AppSpacing.lg),
                ..._section(context, 'Past', past, 'No past appointments.'),
              ],
            ),
          );
        },
      ),
    );
  }

  List<Widget> _section(
    BuildContext context,
    String title,
    List<Appointment> items,
    String emptyText,
  ) {
    return [
      Text(title, style: Theme.of(context).textTheme.titleLarge),
      const SizedBox(height: AppSpacing.sm),
      if (items.isEmpty) Text(emptyText),
      for (final item in items)
        Padding(
          padding: const EdgeInsets.only(bottom: AppSpacing.sm),
          child: Card(
            child: ListTile(
              title: Text(item.reason ?? 'Appointment'),
              subtitle: Text(formatWhen(item.when)),
              trailing: Text(item.status.label),
              onTap: () => context.go('/home/appointments/${item.id}'),
            ),
          ),
        ),
    ];
  }
}
