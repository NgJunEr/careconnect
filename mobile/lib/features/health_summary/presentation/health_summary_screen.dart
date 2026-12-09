import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/api_health_repository.dart';
import '../domain/health_summary.dart';

// autoDispose: patient data is dropped once the screen is closed.
final healthSummaryProvider = FutureProvider.autoDispose<HealthSummary>(
  (ref) => ref.watch(healthRepositoryProvider).load(),
  retry: (_, _) => null,
);

class HealthSummaryScreen extends ConsumerWidget {
  const HealthSummaryScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final summary = ref.watch(healthSummaryProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Health summary')),
      body: summary.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text('$error', textAlign: TextAlign.center),
              TextButton(
                onPressed: () => ref.invalidate(healthSummaryProvider),
                child: const Text('Try again'),
              ),
            ],
          ),
        ),
        data: (data) => _content(context, data),
      ),
    );
  }

  Widget _content(BuildContext context, HealthSummary data) {
    return ListView(
      padding: const EdgeInsets.all(AppSpacing.md),
      children: [
        ..._section(context, 'Allergies', [
          for (final allergy in data.allergies)
            ListTile(
              title: Text(allergy.substance),
              subtitle: allergy.reaction == null ? null : Text(allergy.reaction!),
              trailing: allergy.isHighRisk ? const Text('High risk') : null,
            ),
        ]),
        ..._section(context, 'Conditions', [
          for (final condition in data.conditions)
            ListTile(
              title: Text(condition.name),
              subtitle: condition.onset == null
                  ? null
                  : Text('Since ${DateFormat('MMM yyyy').format(condition.onset!)}'),
            ),
        ]),
        ..._section(context, 'Latest vitals', [
          for (final vital in data.vitals)
            ListTile(
              title: Text(vital.label),
              subtitle: Text(DateFormat('d MMM yyyy').format(vital.measuredAt)),
              trailing: Text(vital.value),
            ),
        ]),
      ],
    );
  }

  List<Widget> _section(BuildContext context, String title, List<Widget> tiles) {
    return [
      Text(title, style: Theme.of(context).textTheme.titleLarge),
      const SizedBox(height: AppSpacing.sm),
      if (tiles.isEmpty) const Text('None recorded.'),
      for (final tile in tiles) Card(child: tile),
      const SizedBox(height: AppSpacing.lg),
    ];
  }
}