import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_spacing.dart';
import '../data/secure_pin_storage.dart';
import '../domain/app_lock.dart';
import 'app_lock_controller.dart';

/// Covers the whole app while it is locked. It sits above the navigator,
/// so it uses a keypad (no text field, no tooltips: both need an Overlay).
class LockScreen extends ConsumerStatefulWidget {
  const LockScreen({super.key});

  @override
  ConsumerState<LockScreen> createState() => _LockScreenState();
}

class _LockScreenState extends ConsumerState<LockScreen> {
  String _pin = '';
  String? _message;
  bool _busy = false;

  Future<void> _press(String digit) async {
    if (_busy || _pin.length >= AppLock.pinLength) return;

    setState(() {
      _pin += digit;
      _message = null;
    });
    if (_pin.length == AppLock.pinLength) await _submit();
  }

  void _backspace() {
    if (_busy || _pin.isEmpty) return;
    setState(() => _pin = _pin.substring(0, _pin.length - 1));
  }

  Future<void> _submit() async {
    setState(() => _busy = true);
    final controller = ref.read(appLockControllerProvider.notifier);
    final lock = ref.read(appLockProvider);

    final result = await controller.unlock(_pin);
    // Unlocked or locked out: this screen is already gone.
    if (!mounted || result != PinResult.wrong) return;

    final left = await lock.attemptsLeft();
    if (!mounted) return;
    setState(() {
      _pin = '';
      _busy = false;
      _message = 'Incorrect PIN. $left ${left == 1 ? 'attempt' : 'attempts'} left.';
    });
  }

  Future<void> _signOut() => ref.read(appLockControllerProvider.notifier).signOut();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final text = theme.textTheme;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.lock_outline, size: 40, color: scheme.primary),
                const SizedBox(height: AppSpacing.md),
                Text('Enter your PIN', style: text.headlineSmall),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  'CareConnect is locked to protect your health information.',
                  textAlign: TextAlign.center,
                  style: text.bodyMedium?.copyWith(color: scheme.onSurfaceVariant),
                ),
                const SizedBox(height: AppSpacing.lg),
                Semantics(
                  liveRegion: true,
                  label: '${_pin.length} of ${AppLock.pinLength} digits entered',
                  child: ExcludeSemantics(
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        for (var i = 0; i < AppLock.pinLength; i++)
                          Container(
                            margin: const EdgeInsets.symmetric(horizontal: 6),
                            width: 16,
                            height: 16,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: i < _pin.length ? scheme.primary : null,
                              border: Border.all(color: scheme.primary, width: 2),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: AppSpacing.md),
                SizedBox(
                  height: 24,
                  child: _message == null
                      ? null
                      : Semantics(
                          liveRegion: true,
                          child: Text(_message!, style: text.bodyMedium?.copyWith(color: scheme.error)),
                        ),
                ),
                const SizedBox(height: AppSpacing.md),
                for (final row in const [
                  ['1', '2', '3'],
                  ['4', '5', '6'],
                  ['7', '8', '9'],
                ])
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [for (final digit in row) _key(digit)],
                  ),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const SizedBox(width: 84, height: 84),
                    _key('0'),
                    SizedBox(
                      width: 84,
                      height: 84,
                      child: IconButton(
                        key: const Key('key-backspace'),
                        onPressed: _busy ? null : _backspace,
                        icon: const Icon(Icons.backspace_outlined, semanticLabel: 'Delete'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.md),
                TextButton(onPressed: _signOut, child: const Text('Sign out')),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _key(String digit) {
    return Padding(
      padding: const EdgeInsets.all(6),
      child: SizedBox(
        width: 72,
        height: 72,
        child: FilledButton.tonal(
          key: Key('key-$digit'),
          style: FilledButton.styleFrom(shape: const CircleBorder(), padding: EdgeInsets.zero),
          onPressed: _busy ? null : () => _press(digit),
          child: Text(digit, style: Theme.of(context).textTheme.headlineSmall),
        ),
      ),
    );
  }
}