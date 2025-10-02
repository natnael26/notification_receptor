import 'package:flutter/material.dart';

class TransactionScreen extends StatelessWidget {
  // Sample transaction data
  final List<Map<String, dynamic>> transactions = [
    {"date": "2023-10-01", "type": "Cash In", "amount": "+5000 Birr", "from": "Bank A", "to": "Account"},
    {"date": "2023-10-02", "type": "Cash Out", "amount": "-2000 Birr", "from": "Bank B", "to": "Supplier X"},
    {"date": "2023-10-03", "type": "Cash In", "amount": "+3000 Birr", "from": "Bank C", "to": "Account"},
    {"date": "2023-10-04", "type": "Cash Out", "amount": "-1000 Birr", "from": "Bank D", "to": "Maintenance"},
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF1E6CC9),
        title: const Text("Transaction History", style: TextStyle(color: Colors.white)),
      ),
      body: ListView.builder(
        itemCount: transactions.length,
        itemBuilder: (context, index) {
          var transaction = transactions[index];
          bool isCashIn = transaction["type"] == "Cash In";
          return Card(
            color: Colors.white,
            margin: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
            elevation: 3,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
            child: Padding(
              padding: const EdgeInsets.all(10),
              child: ListTile(
                leading: Icon(
                  isCashIn ? Icons.arrow_downward : Icons.arrow_upward,
                  color: isCashIn ? const Color(0xFF22A7C9) : Colors.red,
                ),
                title: Text("${transaction["amount"]} (${transaction["type"]})"),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text("Date: ${transaction["date"]}"),
                    Text("From: ${transaction["from"]}"),
                    Text("To: ${transaction["to"]}"),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}