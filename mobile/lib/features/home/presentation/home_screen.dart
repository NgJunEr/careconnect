import 'package:material_ui/material_ui.dart';

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme;

    return Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text('You are signed in', style: text.headlineMedium),
            const SizedBox(height: 8),
            Text('Your appointments will appear here.', style: text.bodyMedium),
          ],
        ),
      ),
    );
  }
}