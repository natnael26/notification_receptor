import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:http/http.dart' as http;
import 'package:notification_demo/l10n/app_localizations.dart';
import 'dart:convert';

import 'package:notification_demo/screens/splash_screen.dart';
import 'package:notification_demo/utils/constants.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:provider/provider.dart';
import 'package:notification_demo/l10n/locale_provider.dart';

void main() {
  runApp(
    ChangeNotifierProvider(
      create: (_) => LocaleProvider(),
      child: const MyApp(),
    ),
  );
}

class MyApp extends StatefulWidget {
  const MyApp({super.key});

  @override
  // ignore: library_private_types_in_public_api
  _MyAppState createState() => _MyAppState();
}

final notificationStreamController = StreamController<bool>.broadcast();
final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

class _MyAppState extends State<MyApp> {
  final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
      FlutterLocalNotificationsPlugin();

  @override
  void initState() {
    super.initState();
    _initNotifications();
    Timer.periodic(const Duration(seconds: 10), (timer) {
      _fetchNotification();
    });
  }

  Future<void> _initNotifications() async {
    const AndroidInitializationSettings initializationSettingsAndroid =
        AndroidInitializationSettings('@mipmap/ic_launcher');

    final InitializationSettings initializationSettings =
        const InitializationSettings(android: initializationSettingsAndroid);

    await flutterLocalNotificationsPlugin.initialize(
      initializationSettings,
      onDidReceiveNotificationResponse: (NotificationResponse response) {
        _handleNotificationTap(response.payload);
      },
    );
    final details =
        await flutterLocalNotificationsPlugin.getNotificationAppLaunchDetails();
    if (details?.didNotificationLaunchApp ?? false) {
      final payload = details!.notificationResponse?.payload;
      print("App launched from notification with payload: $payload");
      _handleNotificationTap(payload);
    }
  }

  void _handleNotificationTap(String? payload) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final context = navigatorKey.currentContext;
      if (context == null) {
        print("Navigator context is null. Cannot show dialog.");
        return;
      }

      print("Notification tapped. Showing dialog.");

      String title = 'Notification Clicked';
      String body = 'This is your notification detail!';

      if (payload != null) {
        try {
          final data = jsonDecode(payload);
          title = data['title'] ?? title;
          body = data['body'] ?? body;
        } catch (e) {
          print('Error decoding payload: $e');
        }
      }

      showDialog(
        context: context,
        builder: (_) => AlertDialog(
          title: Text(title),
          content: Text(body),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.of(context).pop();
                notificationStreamController.add(true);
              },
              child: const Text('OK'),
            ),
          ],
        ),
      );
    });
  }

  Future<void> _showNotification(String title, String body) async {
    const AndroidNotificationDetails androidPlatformChannelSpecifics =
        AndroidNotificationDetails('channel_id', 'channel_name',
            importance: Importance.max, priority: Priority.high);
    const NotificationDetails platformChannelSpecifics =
        NotificationDetails(android: androidPlatformChannelSpecifics);
    await flutterLocalNotificationsPlugin.show(
      0,
      title,
      body,
      platformChannelSpecifics,
      payload: jsonEncode({'title': title, 'body': body}),
    );
  }

  Future<void> _fetchNotification() async {
    try {
      final response = await http.get(Uri.parse('$baseUrl/get-notification'));

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);

        List<dynamic> notifications;

        if (decoded is List) {
          notifications = decoded;
        } else if (decoded is Map<String, dynamic>) {
          notifications = decoded['all_notifications'] ?? [];
        } else {
          notifications = [];
        }

        if (notifications.isEmpty) return;

        final prefs = await SharedPreferences.getInstance();
        final now = DateTime.now();
        Map<String, String> lastShownTimestamps = Map<String, String>.from(
            jsonDecode(prefs.getString('notif_timestamps') ?? '{}'));

        for (var notif in notifications) {
          final String id = notif['id'];
          final String title = notif['title'];

          DateTime? lastShown = lastShownTimestamps.containsKey(id)
              ? DateTime.tryParse(lastShownTimestamps[id]!)
              : null;

          final shouldNotify = lastShown == null ||
              now.difference(lastShown).inMinutes >=
                  30; // or change to 60 for 1 hr

          if (shouldNotify) {
            await _showNotification("New Notification", title);
            lastShownTimestamps[id] = now.toIso8601String();
          }
        }

        // Save updated timestamps
        prefs.setString('notif_timestamps', jsonEncode(lastShownTimestamps));
      }
    } catch (e) {
      print("Error fetching notification: $e");
    }
  }

  @override
  Widget build(BuildContext context) {
    final provider = Provider.of<LocaleProvider>(context);

    return MaterialApp(
      navigatorKey: navigatorKey,
      locale: provider.locale,
      supportedLocales: L10n.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      debugShowCheckedModeBanner: false,
      title: 'Samaria Trading',
      theme: ThemeData(primarySwatch: Colors.blue),
      home: const SplashScreen(),
    );
  }
}
