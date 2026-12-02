import 'dart:convert';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';

import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import 'campus_map_data.dart';

/// Georeference for the official 3D campus drawing (assets/images/rupp_3d_map.json):
/// image x/y = affine(lat, lng), fitted on numbered buildings.
class Map3dCalibration {
  Map3dCalibration(this.image, this.size, this._x, this._y);
  final String image;
  final Size size;
  final List<double> _x;
  final List<double> _y;

  Offset toImage(LatLng p) => Offset(
        _x[0] * p.latitude + _x[1] * p.longitude + _x[2],
        _y[0] * p.latitude + _y[1] * p.longitude + _y[2],
      );

  static Future<Map3dCalibration> load() async {
    final j = jsonDecode(await rootBundle.loadString('assets/images/rupp_3d_map.json')) as Map<String, dynamic>;
    return Map3dCalibration(
      j['image'],
      Size(toDouble(j['width']), toDouble(j['height'])),
      (j['x'] as List).map(toDouble).toList(),
      (j['y'] as List).map(toDouble).toList(),
    );
  }
}

/// The official "Map of Royal University of Phnom Penh" with live store pins
/// (logos) and the New Food Court outlined. Pinch to zoom, drag to pan.
///
/// Food court stalls sit at their real spots inside the court, only metres apart,
/// so their logos shrink and overlap when zoomed out and separate as you zoom in.
/// Tapping the "NEW FOOD COURT" label zooms straight to the court.
class Campus3DMap extends StatefulWidget {
  const Campus3DMap({super.key, required this.campus, required this.onStoreTap, this.highlightBuildingCode = 'FC'});
  final CampusMap campus;
  final ValueChanged<MapStore> onStoreTap;
  final String highlightBuildingCode;

  @override
  State<Campus3DMap> createState() => _Campus3DMapState();
}

class _Campus3DMapState extends State<Campus3DMap> with TickerProviderStateMixin {
  static const _pinDp = 46.0; // full on-screen pin size
  static const _minCourtPinDp = 22.0; // smallest a food court pin gets when zoomed out

  Map3dCalibration? _cal;
  final _controller = TransformationController();
  late final AnimationController _pulse = AnimationController(vsync: this, duration: const Duration(milliseconds: 1400))..repeat();
  late final AnimationController _zoom = AnimationController(vsync: this, duration: const Duration(milliseconds: 650));
  Animation<Matrix4>? _zoomAnim;
  double _scale = 1;
  bool _positioned = false;

  @override
  void initState() {
    super.initState();
    Map3dCalibration.load().then((c) {
      if (mounted) setState(() => _cal = c);
    });
    _controller.addListener(() {
      final s = _controller.value.getMaxScaleOnAxis();
      if ((s - _scale).abs() > 0.01) setState(() => _scale = s);
    });
    _zoom.addListener(() {
      if (_zoomAnim != null) _controller.value = _zoomAnim!.value;
    });
  }

  @override
  void dispose() {
    _controller.dispose();
    _pulse.dispose();
    _zoom.dispose();
    super.dispose();
  }

  /// A view of the map at scale [s] centred on [focus], kept inside the image.
  Matrix4 _viewAt(Size viewport, Map3dCalibration cal, Offset focus, double s) {
    final double dx = (viewport.width / 2 - focus.dx * s).clamp(math.min(0.0, viewport.width - cal.size.width * s), 0.0);
    final double dy = (viewport.height / 2 - focus.dy * s).clamp(math.min(0.0, viewport.height - cal.size.height * s), 0.0);
    return Matrix4.identity()
      ..translateByDouble(dx, dy, 0, 1)
      ..scaleByDouble(s, s, s, 1);
  }

  /// Start zoomed in on the New Food Court.
  void _initialView(Size viewport, Map3dCalibration cal, Offset focus) {
    if (_positioned) return;
    _positioned = true;
    final s = viewport.height / cal.size.height * 1.6;
    _controller.value = _viewAt(viewport, cal, focus, s);
    _scale = s;
  }

  void _zoomTo(Matrix4 target) {
    _zoomAnim = Matrix4Tween(begin: _controller.value.clone(), end: target)
        .animate(CurvedAnimation(parent: _zoom, curve: Curves.easeInOutCubic));
    _zoom.forward(from: 0);
  }

  @override
  Widget build(BuildContext context) {
    final cal = _cal;
    if (cal == null) return const ColoredBox(color: Colors.white, child: Center(child: CircularProgressIndicator()));

    CampusBuilding? court;
    for (final b in widget.campus.buildings) {
      if (b.code == widget.highlightBuildingCode) court = b;
    }
    final courtName = court?.name;
    final courtPx = court == null ? null : cal.toImage(court.position);
    final courtShape = court == null ? const <Offset>[] : [for (final p in court.polygon) cal.toImage(p)];
    final inCourt = courtName == null ? const <MapStore>[] : widget.campus.stores.where((s) => s.building == courtName).toList();
    final others = widget.campus.stores.where((s) => !inCourt.contains(s)).toList();

    // Closest two stalls in the court, in image pixels: decides how far in to zoom.
    var minGap = double.infinity;
    for (var i = 0; i < inCourt.length; i++) {
      for (var j = i + 1; j < inCourt.length; j++) {
        minGap = math.min(minGap, (cal.toImage(inCourt[i].position) - cal.toImage(inCourt[j].position)).distance);
      }
    }

    return LayoutBuilder(builder: (context, box) {
      final viewport = box.biggest;
      _initialView(viewport, cal, courtPx ?? Offset(cal.size.width / 2, cal.size.height / 2));
      final minScale = viewport.height / cal.size.height;
      // Zoom where neighbouring court pins stop touching (a little air between them).
      final courtZoom = minGap.isFinite && minGap > 0 ? math.max(minScale * 2, (_pinDp + 8) / minGap) : minScale * 4;
      final maxScale = math.max(minScale * 6, courtZoom * 1.25);

      final pin = _pinDp / _scale; // keep pins the same on-screen size at any zoom
      // Court pins fit the space between stalls, so zoomed out they shrink instead of piling up.
      final courtPin = minGap.isFinite ? (minGap * 0.95).clamp(_minCourtPinDp / _scale, pin).toDouble() : pin;
      final courtTop = courtShape.isEmpty ? courtPx?.dy : courtShape.map((p) => p.dy).reduce(math.min);

      return InteractiveViewer(
        transformationController: _controller,
        constrained: false,
        minScale: minScale,
        maxScale: maxScale,
        boundaryMargin: const EdgeInsets.all(40),
        onInteractionStart: (_) => _zoom.stop(),
        child: SizedBox(
          width: cal.size.width,
          height: cal.size.height,
          child: Stack(clipBehavior: Clip.none, children: [
            Positioned.fill(child: Image.asset(cal.image, fit: BoxFit.fill, filterQuality: FilterQuality.medium)),
            if (courtShape.length >= 3)
              Positioned.fill(
                child: IgnorePointer(child: CustomPaint(painter: _CourtPainter(courtShape, _pulse, strokeWidth: 3 / _scale))),
              ),
            for (final s in others) _storePin(cal.toImage(s.position), s, pin),
            // Real positions inside the court, each pin centred on its stall.
            for (final s in inCourt) _storePin(cal.toImage(s.position) + Offset(0, courtPin / 2), s, courtPin),
            if (courtPx != null && courtTop != null)
              Positioned(
                left: courtPx.dx - 5 * pin,
                top: courtTop - pin * 1.05 - (inCourt.isEmpty ? 0 : courtPin / 2),
                width: 10 * pin,
                child: Center(
                  child: GestureDetector(
                    onTap: () => _zoomTo(_viewAt(viewport, cal, courtPx, courtZoom)),
                    child: Container(
                      padding: EdgeInsets.symmetric(horizontal: pin * 0.28, vertical: pin * 0.12),
                      decoration: BoxDecoration(
                        color: AppColors.primary,
                        borderRadius: BorderRadius.circular(pin * 0.3),
                        boxShadow: const [BoxShadow(color: Colors.black26, blurRadius: 6)],
                      ),
                      child: Row(mainAxisSize: MainAxisSize.min, children: [
                        Text('NEW FOOD COURT', style: TextStyle(color: AppColors.gold, fontWeight: FontWeight.w900, fontSize: pin * 0.3)),
                        SizedBox(width: pin * 0.12),
                        Icon(Icons.zoom_in_rounded, color: AppColors.gold, size: pin * 0.38),
                      ]),
                    ),
                  ),
                ),
              ),
          ]),
        ),
      );
    });
  }

  Widget _storePin(Offset at, MapStore s, double size) => Positioned(
        left: at.dx - size / 2,
        top: at.dy - size,
        child: GestureDetector(
          // Ignore taps while the zoom animation moves pins under the finger (e.g. a double tap on the label).
          onTap: () {
            if (!_zoom.isAnimating) widget.onStoreTap(s);
          },
          child: Tooltip(
            message: s.name,
            child: Container(
              width: size,
              height: size,
              padding: EdgeInsets.all(size * 0.06),
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                border: Border.all(color: s.isOpenNow ? AppColors.primary : Colors.grey, width: size * 0.06),
                boxShadow: const [BoxShadow(color: Colors.black38, blurRadius: 6, offset: Offset(0, 2))],
              ),
              child: ClipOval(
                child: s.logoUrl == null
                    ? Icon(Icons.storefront_rounded, size: size * 0.5, color: AppColors.primary)
                    : Image.network(s.logoUrl!, fit: BoxFit.cover, errorBuilder: (_, __, ___) => Icon(Icons.storefront_rounded, size: size * 0.5)),
              ),
            ),
          ),
        ),
      );
}

/// The food court's real footprint, filled gold with a gently pulsing outline.
class _CourtPainter extends CustomPainter {
  _CourtPainter(this.shape, this.pulse, {required this.strokeWidth}) : super(repaint: pulse);
  final List<Offset> shape;
  final Animation<double> pulse;
  final double strokeWidth;

  @override
  void paint(Canvas canvas, Size size) {
    final path = Path()..addPolygon(shape, true);
    final t = math.sin(pulse.value * math.pi); // 0 -> 1 -> 0
    canvas.drawPath(path, Paint()..color = AppColors.gold.withValues(alpha: 0.22 + 0.18 * t));
    canvas.drawPath(
      path,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeJoin = StrokeJoin.round
        ..strokeWidth = strokeWidth * (1 + 0.6 * t)
        ..color = AppColors.gold,
    );
  }

  @override
  bool shouldRepaint(_CourtPainter old) => old.shape != shape || old.strokeWidth != strokeWidth;
}
