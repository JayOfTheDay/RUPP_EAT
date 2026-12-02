import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../orders/data/order_repository.dart';
import '../../orders/models/order.dart';
import '../../orders/models/payment.dart';
import 'order_placed_screen.dart';

/// Pay an order by KHQR (scan the code) or card (provider's secure page in the browser).
/// The order reaches the store only after the server confirms the payment with the provider.
class PaymentScreen extends StatefulWidget {
  const PaymentScreen({super.key, required this.order});
  final Order order;

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> with WidgetsBindingObserver {
  PaymentSession? _session;
  String? _error;
  bool _busy = false;
  bool _finished = false;
  Timer? _poll;
  Timer? _tick;

  OrderRepository get _repo => context.read<OrderRepository>();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _start();
    _poll = Timer.periodic(const Duration(seconds: 3), (_) => _check());
    _tick = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted && _session?.isPending == true) setState(() {}); // countdown
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _poll?.cancel();
    _tick?.cancel();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _check(); // back from the card page or a banking app
  }

  Future<void> _start() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final s = await _repo.startPayment(widget.order.id);
      if (mounted) setState(() => _session = s);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
      await _check(); // it may have been paid already
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _check() async {
    if (_finished || !mounted) return;
    try {
      final s = await _repo.payment(widget.order.id);
      if (!mounted || s == null) return;
      setState(() => _session = s);
      if (s.isPaid) await _onPaid();
    } on ApiException {
      // keep polling
    }
  }

  Future<void> _onPaid() async {
    if (_finished) return;
    _finished = true;
    _poll?.cancel();
    try {
      final order = await _repo.get(widget.order.id);
      if (!mounted) return;
      Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => OrderPlacedScreen(order: order)));
    } on ApiException {
      if (mounted) Navigator.pop(context, true);
    }
  }

  Future<void> _simulate(bool approve) async {
    setState(() => _busy = true);
    try {
      final s = await _repo.simulatePayment(widget.order.id, approve);
      if (!mounted) return;
      setState(() => _session = s);
      if (s.isPaid) await _onPaid();
    } on ApiException catch (e) {
      if (mounted) showSnack(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _openCardCheckout() async {
    final url = _session?.checkoutUrl;
    if (url == null) return _start();
    final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.inAppBrowserView);
    if (!ok && mounted) showSnack(context, 'Could not open the card payment page.', error: true);
  }

  Future<void> _openBankApp() async {
    final link = _session?.deeplink;
    if (link == null) return;
    try {
      if (!await launchUrl(Uri.parse(link), mode: LaunchMode.externalApplication) && mounted) {
        showSnack(context, 'ABA Mobile is not installed. Scan the code with any KHQR banking app.', error: true);
      }
    } catch (_) {
      if (mounted) showSnack(context, 'ABA Mobile is not installed. Scan the code with any KHQR banking app.', error: true);
    }
  }

  Future<void> _cancelOrder() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Cancel this order?'),
        content: const Text('You have not been charged. The order will be cancelled.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Keep it')),
          TextButton(onPressed: () => Navigator.pop(c, true), child: const Text('Cancel order', style: TextStyle(color: AppColors.danger))),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    setState(() => _busy = true);
    try {
      await _repo.cancel(widget.order.id, 'Cancelled at payment');
      _finished = true;
      if (mounted) {
        showSnack(context, 'Order cancelled');
        Navigator.pop(context, false);
      }
    } on ApiException catch (e) {
      if (mounted) showSnack(context, e.message, error: true);
      await _check();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = _session;
    final isKhqr = widget.order.paymentMethod == 'khqr';
    return Scaffold(
      appBar: AppBar(title: Text(isKhqr ? 'Pay with KHQR' : 'Pay by card')),
      body: s == null && _error == null
          ? const LoadingView()
          : ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 32), children: [
              if (s?.isTest == true) const _TestBanner(),
              _amountCard(),
              const SizedBox(height: 12),
              if (_error != null && s == null)
                ErrorView(message: _error!, onRetry: _start)
              else if (s != null) ...[
                if (s.isFailed || _expired(s)) _retryCard(s) else if (s.isKhqr) _khqrCard(s) else _cardCard(s),
                if (s.isTest && s.isPending && !_expired(s)) ...[
                  const SizedBox(height: 12),
                  _testControls(),
                ],
              ],
              const SizedBox(height: 16),
              TextButton.icon(
                onPressed: _busy ? null : _cancelOrder,
                style: TextButton.styleFrom(foregroundColor: AppColors.danger),
                icon: const Icon(Icons.close_rounded),
                label: const Text('Cancel order'),
              ),
            ]),
    );
  }

  bool _expired(PaymentSession s) => s.isPending && s.expiresAt != null && s.expiresAt!.isBefore(DateTime.now());

  Widget _amountCard() => Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(children: [
            Text(widget.order.storeName ?? 'RUPP Eat', style: const TextStyle(color: AppColors.textMuted)),
            const SizedBox(height: 4),
            Text(money(widget.order.total), style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w900, color: AppColors.primary)),
            Text('Order ${widget.order.number}', style: const TextStyle(color: AppColors.textMuted, fontSize: 12.5)),
          ]),
        ),
      );

  Widget _khqrCard(PaymentSession s) {
    final image = s.qrImageBytes;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(children: [
          const Text('Scan to pay', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
          const SizedBox(height: 4),
          const Text('ABA Mobile, ACLEDA, Wing or any banking app with KHQR', textAlign: TextAlign.center, style: TextStyle(color: AppColors.textMuted, fontSize: 12.5)),
          const SizedBox(height: 14),
          if (image != null)
            Image.memory(image, width: 260, fit: BoxFit.contain)
          else if (s.qrString != null)
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: AppColors.border)),
              child: QrImageView(data: s.qrString!, size: 230, backgroundColor: Colors.white),
            ),
          const SizedBox(height: 12),
          _waiting(s),
          if (s.deeplink != null) ...[
            const SizedBox(height: 12),
            OutlinedButton.icon(onPressed: _openBankApp, icon: const Icon(Icons.open_in_new_rounded), label: const Text('Open in ABA Mobile')),
          ],
        ]),
      ),
    );
  }

  Widget _cardCard(PaymentSession s) => Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Row(children: [
              Icon(Icons.credit_card_rounded, color: AppColors.primary, size: 30),
              SizedBox(width: 10),
              Expanded(child: Text('Visa, Mastercard, UnionPay, JCB', style: TextStyle(fontWeight: FontWeight.w800))),
            ]),
            const SizedBox(height: 8),
            Text(
              s.isTest
                  ? 'Opens the TEST checkout page. No real card is charged.'
                  : "You'll enter your card on ABA PayWay's secure page. RUPP Eat never sees your card number.",
              style: const TextStyle(color: AppColors.textMuted, fontSize: 13),
            ),
            const SizedBox(height: 14),
            GradientButton(label: 'Pay ${money(s.amount)} by card', icon: Icons.lock_rounded, loading: _busy, onPressed: _openCardCheckout),
            const SizedBox(height: 12),
            _waiting(s),
          ]),
        ),
      );

  Widget _waiting(PaymentSession s) {
    final left = s.expiresAt?.difference(DateTime.now());
    final text = left == null || left.isNegative
        ? 'Waiting for payment…'
        : 'Waiting for payment · expires in ${left.inMinutes}:${(left.inSeconds % 60).toString().padLeft(2, '0')}';
    return Row(mainAxisAlignment: MainAxisAlignment.center, children: [
      const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2)),
      const SizedBox(width: 8),
      Text(text, style: const TextStyle(color: AppColors.textMuted, fontSize: 12.5)),
    ]);
  }

  Widget _retryCard(PaymentSession s) => Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(children: [
            Icon(_expired(s) ? Icons.timer_off_rounded : Icons.error_outline_rounded, color: AppColors.danger, size: 44),
            const SizedBox(height: 8),
            Text(_expired(s) ? 'This payment code expired' : 'Payment not completed',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
            const SizedBox(height: 4),
            Text(s.failure ?? 'You were not charged. You can try again.', textAlign: TextAlign.center, style: const TextStyle(color: AppColors.textMuted)),
            const SizedBox(height: 14),
            GradientButton(label: 'Try again', icon: Icons.refresh_rounded, loading: _busy, onPressed: _start),
          ]),
        ),
      );

  Widget _testControls() => Card(
        color: const Color(0xFFFFF4D6),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('TEST controls (demo only)', style: TextStyle(fontWeight: FontWeight.w900, color: Color(0xFF6B4E00))),
            const SizedBox(height: 8),
            FilledButton.icon(
              onPressed: _busy ? null : () => _simulate(true),
              style: FilledButton.styleFrom(backgroundColor: AppColors.success),
              icon: const Icon(Icons.check_rounded),
              label: const Text('Simulate: customer paid'),
            ),
            const SizedBox(height: 6),
            OutlinedButton.icon(
              onPressed: _busy ? null : () => _simulate(false),
              style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
              icon: const Icon(Icons.close_rounded),
              label: const Text('Simulate: payment declined'),
            ),
          ]),
        ),
      );
}

class _TestBanner extends StatelessWidget {
  const _TestBanner();

  @override
  Widget build(BuildContext context) => Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: const Color(0xFFFFF4D6),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.gold, width: 1.5),
        ),
        child: const Row(children: [
          Icon(Icons.science_rounded, color: Color(0xFF6B4E00)),
          SizedBox(width: 10),
          Expanded(
            child: Text('TEST MODE: no money moves. Real KHQR and card payments start when ABA PayWay keys are added.',
                style: TextStyle(color: Color(0xFF6B4E00), fontWeight: FontWeight.w700, fontSize: 12.5)),
          ),
        ]),
      );
}
