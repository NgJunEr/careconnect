import 'package:intl/intl.dart';

String formatWhen(DateTime? time) =>
    time == null ? 'Time to be confirmed' : DateFormat('EEE, d MMM yyyy · h:mm a').format(time);

String formatDate(DateTime date) => DateFormat('EEE, d MMM yyyy').format(date);
