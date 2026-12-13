import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'core/router/app_router.dart';
import 'core/theme/app_theme.dart';
import 'features/app_lock/presentation/app_lock_controller.dart';
import 'features/app_lock/presentation/lock_screen.dart';

class CareConnectApp extends ConsumerStatefulWidget {
  const CareConnectApp({super.key});

  @override
  ConsumerState<CareConnectApp> createState() => _CareConnectAppState();
}

class _CareConnectAppState extends ConsumerState<CareConnectApp> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);

    // Once, at launch: if the app opened on a signed-in screen, it starts locked.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final location = ref.read(appRouterProvider).routeInformationProvider.value.uri.path;
      ref.read(appLockControllerProvider.notifier).restore(location);
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final lock = ref.read(appLockControllerProvider.notifier);
    switch (state) {
      case AppLifecycleState.hidden:
      case AppLifecycleState.paused:
        lock.appPaused();
      case AppLifecycleState.resumed:
        lock.appResumed();
      case AppLifecycleState.inactive:
      case AppLifecycleState.detached:
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'CareConnect',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: ThemeMode.system,
      routerConfig: ref.watch(appRouterProvider),
      // The lock covers every screen, so no screen needs to know about it.
      builder: (context, child) => Consumer(
        builder: (context, ref, _) {
          final locked = ref.watch(appLockControllerProvider.select((s) => s.locked));
          return Stack(
            children: [
              Positioned.fill(
                child: ExcludeFocus(
                  excluding: locked,
                  child: ExcludeSemantics(
                    excluding: locked,
                    child: child ?? const SizedBox.shrink(),
                  ),
                ),
              ),
              if (locked) const Positioned.fill(child: LockScreen()),
            ],
          );
        },
      ),
    );
  }
}