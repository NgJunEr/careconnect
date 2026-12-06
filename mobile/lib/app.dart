import 'package:material_ui/material_ui.dart';

import 'core/theme/app_theme.dart';

class CareConnectApp extends StatelessWidget {
  const CareConnectApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'CareConnect',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: ThemeMode.system,
      home: const _Placeholder(),
    );
  }
}

// Temporary home screen; replaced by the sign-in screen in the next step.
class _Placeholder extends StatelessWidget {
  const _Placeholder();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: Text('CareConnect', style: Theme.of(context).textTheme.displayMedium),
      ),
    );
  }
}