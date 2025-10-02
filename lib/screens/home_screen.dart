import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:notification_demo/main.dart';
import 'package:notification_demo/screens/cashIn_out_screen.dart';
import 'package:notification_demo/screens/login_screen.dart';
import 'package:notification_demo/screens/notification_webview.dart';
import 'package:notification_demo/screens/transaction_screen.dart';
import 'package:notification_demo/screens/job_orders_screen.dart';
import 'package:notification_demo/utils/constants.dart';
import 'package:shared_preferences/shared_preferences.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  // ignore: library_private_types_in_public_api
  _HomeScreenState createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _currentIndex = 0;

  final List<Widget> _screens = [
    HomeContent(),
    TransactionScreen(),
    JobOrderScreen(),
    ProfileScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey[100],
      appBar: AppBar(
        backgroundColor: const Color(0xFF1E6CC9),
        title: const Text("Samaria",
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
        actions: [
          GestureDetector(
            onTap: () async {
              // Confirm logout with a dialog
              final response = await showDialog(
                context: context,
                builder: (context) => AlertDialog(
                  title: const Text("Logout"),
                  content: const Text("Are you sure you want to logout?"),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(false),
                      child: const Text("Cancel"),
                    ),
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(true),
                      child: const Text("Logout"),
                    ),
                  ],
                ),
              );

              if (response == true) {
                try {
                  // Get the token from SharedPreferences
                  final prefs = await SharedPreferences.getInstance();
                  String? token = prefs.getString('token');

                  if (token != null) {
                    final response = await http.post(
                      Uri.parse('$baseUrl/logout'),
                      headers: {'Content-Type': 'application/json'},
                      body: jsonEncode({'token': token}),
                    );

                    if (response.statusCode == 200) {
                      await prefs.remove('token');

                      _showPopup(context, "Logged out successfully",
                          isSuccess: true);

                      Future.delayed(const Duration(seconds: 2), () {
                        if (context.mounted) {
                          Navigator.of(context).pushReplacement(
                            MaterialPageRoute(
                                builder: (context) => const LoginScreen()),
                          );
                        }
                      });
                    } else {
                      throw Exception('Failed to logout');
                    }
                  }
                } catch (e) {
                  _showPopup(context, "An error occurred while logging out",
                      isSuccess: false);
                }
              }
            },
            child: const Icon(Icons.logout, color: Colors.white),
          ),
          const SizedBox(width: 12),
        ],
      ),
      body: _screens[_currentIndex],
      bottomNavigationBar: BottomNavigationBar(
        selectedItemColor: const Color(0xFF23EEC1),
        unselectedItemColor: Colors.grey,
        currentIndex: _currentIndex,
        onTap: (index) {
          setState(() {
            _currentIndex = index;
          });
        },
        items: const [
          BottomNavigationBarItem(icon: Icon(Icons.home), label: "Home"),
          BottomNavigationBarItem(
              icon: Icon(Icons.attach_money), label: "Transactions"),
          BottomNavigationBarItem(
              icon: Icon(Icons.directions_car), label: "Job Orders"),
          BottomNavigationBarItem(icon: Icon(Icons.person), label: "Profile"),
        ],
      ),
    );
  }
}

void _showPopup(BuildContext context, String message, {bool isSuccess = true}) {
  showDialog(
    context: context,
    barrierDismissible: false,
    builder: (context) => AlertDialog(
      title: Text(isSuccess ? "Success" : "Error"),
      content: Text(message),
    ),
  );

  Future.delayed(const Duration(seconds: 2), () {
    Navigator.of(context).pop();
  });
}

// Dummy Profile Screen (replace with actual implementation later)
class ProfileScreen extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Center(
      child: Text("Profile Screen", style: TextStyle(fontSize: 24)),
    );
  }
}

class HomeContent extends StatefulWidget {
  @override
  _HomeContentState createState() => _HomeContentState();
}

class _HomeContentState extends State<HomeContent> {
  List<Map<String, dynamic>> notifications = [];

  @override
  void initState() {
    super.initState();
    _fetchNotifications();

    notificationStreamController.stream.listen((shouldRefresh) {
      if (shouldRefresh) {
        _fetchNotifications();
      }
    });
  }

  Future<void> _fetchNotifications() async {
  try {
    SharedPreferences prefs = await SharedPreferences.getInstance();
    String? token = prefs.getString('token');

    debugPrint('Token from shared pref: $token');

    if (token == null) {
      throw Exception('No auth token found');
    }

    final response = await http.get(
      Uri.parse('$baseUrl/get-notification'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json', // Optional but recommended
      },
    );

    debugPrint('Notification response: ${response.body}');

    if (response.statusCode == 200) {
      final decoded = jsonDecode(response.body);

      // Adjust this depending on how your backend structures the response
      final List<dynamic> data = decoded['all_notifications'] ?? [];

      if (mounted) {
        setState(() {
          notifications = data.cast<Map<String, dynamic>>();
        });
      }
    } else {
      throw Exception(
        'Failed to load notifications: ${response.statusCode} ${response.reasonPhrase}',
      );
    }
  } catch (e, stackTrace) {
    debugPrint("Error fetching notifications: $e");
    debugPrint("StackTrace: $stackTrace");
    // Optionally show a snackbar or toast here
  }
}


  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(16.0),
      child: RefreshIndicator(
        onRefresh: _fetchNotifications,
        child: ListView(
          physics:
              const AlwaysScrollableScrollPhysics(), // Ensure it can scroll even when data is less
          children: [
            _buildWelcomeCard(),
            const SizedBox(height: 16),
            _buildQuickActions(context),
            const SizedBox(height: 24),
            const Text("Notifications",
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            if (notifications.isEmpty)
              const Center(
                  child: Padding(
                padding: EdgeInsets.all(32.0),
                child: Text("No notifications available."),
              ))
            else
              ...notifications.map((notif) => _buildNotificationCard(notif)),
          ],
        ),
      ),
    );
  }

  Widget _buildWelcomeCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: const [BoxShadow(color: Colors.black12, blurRadius: 4)],
      ),
      child: const Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text("👋 Welcome! User",
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          SizedBox(height: 8),
          Text("Manage your cash, tasks, and job orders from here."),
        ],
      ),
    );
  }

  Widget _buildQuickActions(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceAround,
      children: [
        _quickAction(Icons.attach_money, "Cash In/Out", () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => CashInOutScreen()),
          );
        }),
        _quickAction(Icons.directions_car, "Job Orders", () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => JobOrderScreen()),
          );
        }),
        _quickAction(Icons.history, "Transactions", () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => TransactionScreen()),
          );
        }),
      ],
    );
  }

  Widget _quickAction(IconData icon, String label, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          CircleAvatar(
            backgroundColor: const Color(0xFF1E6CC9),
            radius: 22,
            child: Icon(icon, color: Colors.white, size: 20),
          ),
          const SizedBox(height: 6),
          Text(label, style: const TextStyle(fontSize: 12)),
        ],
      ),
    );
  }

  Widget _buildNotificationCard(Map<String, dynamic> notif) {
    return Stack(
      children: [
        Card(
          margin: const EdgeInsets.only(bottom: 16),
          shape:
              RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          elevation: 3,
          child: ListTile(
            leading: const Icon(Icons.notifications, color: Color(0xFF1E6CC9)),
            title: Text(notif["title"] ?? '',
                style: const TextStyle(fontWeight: FontWeight.w600)),
            subtitle: Text(notif["type"] ?? ''),
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => NotificationWebView(url: notif["url"]),
                ),
              );
            },
          ),
        ),
        if (notif["count"] != null && notif["count"] > 0)
          Positioned(
            right: 12,
            top: 6,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                color: const Color(0xff22a7c9),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(
                notif["count"].toString(),
                style: const TextStyle(color: Colors.white, fontSize: 12),
              ),
            ),
          ),
      ],
    );
  }
}
