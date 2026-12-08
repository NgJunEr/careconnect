import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/api_appointment_repository.dart';
import '../domain/appointment.dart';
import '../domain/appointment_repository.dart';
import 'appointment_format.dart';
import 'appointment_providers.dart';

class RequestAppointmentScreen extends ConsumerStatefulWidget {
  const RequestAppointmentScreen({super.key});

  @override
  ConsumerState<RequestAppointmentScreen> createState() => _RequestAppointmentScreenState();
}

class _RequestAppointmentScreenState extends ConsumerState<RequestAppointmentScreen> {
  final _formKey = GlobalKey<FormState>();
  final _date = TextEditingController();
  final _reason = TextEditingController();

  DateTime? _selectedDate;
  TimeWindow _window = TimeWindow.morning;
  String? _practitionerId;
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _date.dispose();
    _reason.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    // From tomorrow, so every time window is in the future.
    final tomorrow = DateTime(now.year, now.month, now.day + 1);
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate ?? tomorrow,
      firstDate: tomorrow,
      lastDate: DateTime(now.year, now.month, now.day + 180),
    );
    if (picked == null || !mounted) return;

    setState(() {
      _selectedDate = picked;
      _date.text = formatDate(picked);
    });
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _sending = true;
      _error = null;
    });

    try {
      await ref.read(appointmentRepositoryProvider).request(
            start: _window.on(_selectedDate!),
            reason: _reason.text.trim(),
            practitionerId: _practitionerId,
          );
      if (!mounted) return;
      ref.invalidate(appointmentsProvider);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Request sent. The clinic will confirm the time.')),
      );
      context.pop();
    } on AppointmentException catch (e) {
      if (!mounted) return;
      setState(() {
        _sending = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    // If the list cannot load, the patient can still request without a clinician.
    final clinicians = ref.watch(practitionersProvider).value ?? const <Practitioner>[];

    return Scaffold(
      appBar: AppBar(title: const Text('Request appointment')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextFormField(
                key: const Key('date-field'),
                controller: _date,
                readOnly: true,
                onTap: _pickDate,
                validator: (_) => _selectedDate == null ? 'Choose a date' : null,
                decoration: const InputDecoration(
                  labelText: 'Preferred date',
                  suffixIcon: Icon(Icons.calendar_today),
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              DropdownButtonFormField<TimeWindow>(
                initialValue: _window,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Time window'),
                items: [
                  for (final window in TimeWindow.values)
                    DropdownMenuItem(value: window, child: Text(window.label)),
                ],
                onChanged: (value) => _window = value ?? _window,
              ),
              const SizedBox(height: AppSpacing.md),
              DropdownButtonFormField<String?>(
                initialValue: _practitionerId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Clinician (optional)'),
                items: [
                  const DropdownMenuItem<String?>(value: null, child: Text('No preference')),
                  for (final clinician in clinicians)
                    DropdownMenuItem<String?>(value: clinician.id, child: Text(clinician.name)),
                ],
                onChanged: (value) => _practitionerId = value,
              ),
              const SizedBox(height: AppSpacing.md),
              TextFormField(
                key: const Key('reason-field'),
                controller: _reason,
                maxLength: 500,
                maxLines: 3,
                validator: (value) =>
                    (value?.trim().isEmpty ?? true) ? 'Tell us the reason for your visit' : null,
                decoration: const InputDecoration(labelText: 'Reason for visit'),
              ),
              if (_error != null) ...[
                const SizedBox(height: AppSpacing.sm),
                Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
              ],
              const SizedBox(height: AppSpacing.md),
              FilledButton(
                onPressed: _sending ? null : _submit,
                child: const Text('Send request'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
