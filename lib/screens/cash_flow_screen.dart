import 'package:flutter/material.dart';

class CashFlowScreen extends StatelessWidget {
  final List<Map<String, dynamic>> cashFlowData = [
    {
      "date": "2025-04-02",
      "paymentFrom": "Commercial Bank",
      "payTo": "XYZ Supplies",
      "credited": 5000,
      "debited": 0,
      "balance": 15000
    },
    {
      "date": "2025-04-01",
      "paymentFrom": "Telebirr",
      "payTo": "Office Rent",
      "credited": 0,
      "debited": 2500,
      "balance": 10000
    },
    {
      "date": "2025-03-30",
      "paymentFrom": "Abyssinia Bank",
      "payTo": "Project Expenses",
      "credited": 8000,
      "debited": 3000,
      "balance": 12000
    },
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Cash Flow List", style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white)),
        backgroundColor: const Color(0xFF1E6CC9),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: ListView.builder(
          itemCount: cashFlowData.length,
          itemBuilder: (context, index) {
            final transaction = cashFlowData[index];
            return _buildCreativeCashFlowCard(transaction);
          },
        ),
      ),
    );
  }

  Widget _buildCreativeCashFlowCard(Map<String, dynamic> transaction) {
    return Card(
      elevation: 4,
      margin: const EdgeInsets.symmetric(vertical: 8),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
      ),
      color: Colors.white,
      shadowColor: Colors.black.withOpacity(0.2),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _buildIconText(Icons.calendar_today, transaction["date"], const Color(0xFF1E6CC9)),
                _buildBalanceChip(transaction["balance"]),
              ],
            ),
            const SizedBox(height: 12),
            _buildIconText(Icons.account_balance, transaction["paymentFrom"], const Color(0xFF22A7C9)),
            const SizedBox(height: 8),
            _buildIconText(Icons.monetization_on, transaction["payTo"], const Color(0xFF23EEC1)),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _buildAmountSection(Icons.arrow_downward, "+${transaction['credited']}", Colors.green),
                _buildAmountSection(Icons.arrow_upward, "-${transaction['debited']}", Colors.red),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildIconText(IconData icon, String text, Color color) {
    return Row(
      children: [
        Icon(icon, color: color, size: 18),
        const SizedBox(width: 8),
        Text(
          text,
          style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: color),
        ),
      ],
    );
  }

  Widget _buildBalanceChip(int balance) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.grey[200],
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        "Balance: $balance",
        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.black),
      ),
    );
  }

  Widget _buildAmountSection(IconData icon, String amount, Color color) {
    return Row(
      children: [
        Icon(icon, color: color, size: 16),
        const SizedBox(width: 4),
        Text(
          amount,
          style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: color),
        ),
      ],
    );
  }
}