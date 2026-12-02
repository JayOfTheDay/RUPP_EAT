import 'dart:convert';
import 'dart:typed_data';

import '../../../core/utils/formatters.dart';

/// An online payment session (KHQR code or card checkout) for one order.
class PaymentSession {
  PaymentSession({
    required this.id,
    required this.method,
    required this.methodLabel,
    required this.status,
    required this.isTest,
    required this.amount,
    required this.currency,
    this.reference,
    this.expiresAt,
    this.failure,
    this.qrString,
    this.qrImage,
    this.deeplink,
    this.checkoutUrl,
    this.orderStatus,
  });

  final String id;
  final String method; // khqr | card
  final String methodLabel;
  final String status; // pending | paid | failed | cancelled | refund_pending | refunded
  final bool isTest;
  final double amount;
  final String currency;
  final String? reference;
  final DateTime? expiresAt;
  final String? failure;
  final String? qrString;
  final String? qrImage; // data:image/png;base64,... from ABA PayWay
  final String? deeplink; // opens the ABA Mobile app
  final String? checkoutUrl; // card checkout page (signed, opened in the browser)
  final String? orderStatus;

  bool get isKhqr => method == 'khqr';
  bool get isPending => status == 'pending';
  bool get isPaid => status == 'paid';
  bool get isFailed => status == 'failed' || status == 'cancelled';

  /// PNG bytes of PayWay's branded KHQR image, when it sent one.
  Uint8List? get qrImageBytes {
    final raw = qrImage;
    if (raw == null || raw.isEmpty) return null;
    try {
      return base64Decode(raw.contains(',') ? raw.substring(raw.indexOf(',') + 1) : raw);
    } catch (_) {
      return null;
    }
  }

  factory PaymentSession.fromJson(Map<String, dynamic> j) => PaymentSession(
        id: j['id'],
        method: j['method'] ?? '',
        methodLabel: j['method_label'] ?? '',
        status: j['status'] ?? 'pending',
        isTest: j['is_test'] == true,
        amount: toDouble(j['amount']),
        currency: j['currency'] ?? 'USD',
        reference: j['reference'],
        expiresAt: j['expires_at'] != null ? DateTime.tryParse(j['expires_at'])?.toLocal() : null,
        failure: j['failure'],
        qrString: j['qr_string'],
        qrImage: j['qr_image'],
        deeplink: j['deeplink'],
        checkoutUrl: j['checkout_url'],
        orderStatus: j['order_status'],
      );
}
