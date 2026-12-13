import 'package:material_ui/material_ui.dart';

import '../domain/app_lock.dart';
import 'package:flutter/services.dart';

/// Asks for a new PIN twice. Pops with the PIN, or with null when cancelled.
class SetPinDialog extends StatefulWidget {
  const SetPinDialog({super.key});

  @override
  State<SetPinDialog> createState() => _SetPinDialogState();
}

class _SetPinDialogState extends State<SetPinDialog> {
  final _pin = TextEditingController();
  final _confirm = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _pin.dispose();
    _confirm.dispose();
    super.dispose();
  }

  void _save() {
    final pin = _pin.text;

    if (!RegExp('^[0-9]{${AppLock.pinLength}}\$').hasMatch(pin)) {
      setState(() => _error = 'Enter ${AppLock.pinLength} digits.');
    } else if (pin != _confirm.text) {
      setState(() => _error = 'The PINs do not match.');
    } else {
      Navigator.of(context).pop(pin);
    }
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return AlertDialog(
      title: const Text('Set a PIN'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _field(const Key('pin-field'), _pin, 'New PIN (${AppLock.pinLength} digits)'),
          const SizedBox(height: 12),
          _field(const Key('confirm-pin-field'), _confirm, 'Confirm PIN'),
          if (_error != null) ...[
            const SizedBox(height: 12),
            Semantics(
              liveRegion: true,
              child: Text(_error!, style: TextStyle(color: scheme.error)),
            ),
          ],
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.of(context).pop(), child: const Text('Cancel')),
        FilledButton(onPressed: _save, child: const Text('Save')),
      ],
    );
  }

  Widget _field(Key key, TextEditingController controller, String label) {
    return TextField(
      key: key,
      controller: controller,
      obscureText: true,
      keyboardType: TextInputType.number,
      maxLength: AppLock.pinLength,
      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
      decoration: InputDecoration(labelText: label, counterText: ''),
    );
  }
}