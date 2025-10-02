import 'package:flutter/material.dart';
import 'package:notification_demo/screens/cash_flow_screen.dart';

class CashInOutScreen extends StatefulWidget {
  @override
  _CashInOutScreenState createState() => _CashInOutScreenState();
}

class _CashInOutScreenState extends State<CashInOutScreen> {
  bool isCashIn = true;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Cash In/Out", style: TextStyle(color: Colors.white),),
        backgroundColor: const Color(0xFF1E6CC9),
        elevation: 0,
      ),
      body: Column(
        children: [
          _buildToggle(),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: SingleChildScrollView(
                child: isCashIn ? _cashInForm() : _cashOutForm(),
              ),
            ),
          ),
          _buildActionButtons()
        ],
      ),
    );
  }

  Widget _buildToggle() {
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          _toggleButton("Cash In", true),
          const SizedBox(width: 16),
          _toggleButton("Cash Out", false),
        ],
      ),
    );
  }

  Widget _toggleButton(String label, bool value) {
    final isSelected = isCashIn == value;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => isCashIn = value),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: isSelected ? const Color(0xFF22A7C9) : Colors.grey[200],
            borderRadius: BorderRadius.circular(8),
            boxShadow: isSelected
                ? [BoxShadow(color: Colors.black26, blurRadius: 4, offset: Offset(0, 2))]
                : [],
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            style: TextStyle(
              fontWeight: FontWeight.bold,
              color: isSelected ? Colors.white : Colors.black87,
            ),
          ),
        ),
      ),
    );
  }

  Widget _cashInForm() {
    return Column(
      children: [
        _inputField("Amount"),
        _dropdownField("Payment From (Bank)"),
        _inputField("Description"),
        _dateField("Date"),
      ],
    );
  }

  Widget _cashOutForm() {
    return Column(
      children: [
        _inputField("Used For"),
        _dropdownField("Request No"),
        _inputField("Amount"),
        _dropdownField("Payment From (Bank)"),
        _inputField("Description"),
        _dateField("Date"),
      ],
    );
  }

  Widget _inputField(String label) {
    return _fieldWrapper(
      TextField(
        decoration: _inputDecoration(label),
      ),
    );
  }

  Widget _dropdownField(String label) {
    return _fieldWrapper(
      DropdownButtonFormField<String>(
        decoration: _inputDecoration(label),
        items: ["Option 1", "Option 2", "Option 3"]
            .map((e) => DropdownMenuItem(value: e, child: Text(e)))
            .toList(),
        onChanged: (value) {},
      ),
    );
  }

  Widget _dateField(String label) {
    return _fieldWrapper(
      TextField(
        readOnly: true,
        onTap: () async {
          final date = await showDatePicker(
            context: context,
            initialDate: DateTime.now(),
            firstDate: DateTime(2000),
            lastDate: DateTime(2100),
          );
          if (date != null) {
            // Handle selected date
          }
        },
        decoration: _inputDecoration(label).copyWith(
          suffixIcon: const Icon(Icons.calendar_today, color: Color(0xFF22A7C9)),
        ),
      ),
    );
  }

  Widget _fieldWrapper(Widget child) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Container(
        decoration: BoxDecoration(
          boxShadow: [BoxShadow(color: Colors.black12, blurRadius: 4, offset: Offset(0, 2))],
        ),
        child: child,
      ),
    );
  }

  InputDecoration _inputDecoration(String label) {
    return InputDecoration(
      labelText: label,
      filled: true,
      fillColor: Colors.grey[100],
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: BorderSide.none),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      floatingLabelBehavior: FloatingLabelBehavior.always,
    );
  }

  Widget _buildActionButtons() {
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          _actionButton("Cash Flow", const Color(0xFF23EEC1), Colors.black, () {
            Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => CashFlowScreen()));
          }),
          const SizedBox(width: 16),
          _actionButton("Submit", const Color(0xFF1E6CC9), Colors.white, () {
            // Submit logic here
          }),
        ],
      ),
    );
  }

  Widget _actionButton(String text, Color bgColor, Color textColor, VoidCallback onPressed) {
    return Expanded(
      child: ElevatedButton(
        style: ElevatedButton.styleFrom(
          backgroundColor: bgColor,
          padding: const EdgeInsets.symmetric(vertical: 16),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          elevation: 4,
        ),
        onPressed: onPressed,
        child: Text(
          text,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: textColor),
        ),
      ),
    );
  }
}
