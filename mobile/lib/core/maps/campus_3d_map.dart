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
/// (logos) and the New Food Court highlighted. Pinch to zoom, drag to pan.
class Campus3DMap extends StatefulWidget {
  const Campus3DMap({super.key, required this.campus, required this.onStoreTap, this.highlightBuildingCode = 'FC'});
  final CampusMap campus;
  final ValueChanged<MapStore> onStoreTap;
  final String highlightBuildingCode;

  @override
  State<Campus3DMap> createState() => _Campus3DMapState();
}

class _Campus3DMapState extends State<Campus3DMap> with SingleTickerProviderStateMixin {
  Map3dCalibration? _cal;
  final _controller = TransformationController();
  late final AnimationController _pulse = AnimationController(vsync: this, duration: const Duration(milliseconds: 1400))..repeat();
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
  }

  @override
  void dispose() {
    _controller.dispose();
    _pulse.dispose();
    super.dispose();
  }

  /// Start zoomed in on the New Food Court.
  void _initialView(Size viewport, Map3dCalibration cal, Offset focus) {
    if (_positioned) return;
    _positioned = true;
    final fitScale = viewport.height / cal.size.height;
    final s = fitScale * 1.6;
    final dx = viewport.width / 2 - focus.dx * s;
    final dy = viewport.height / 2 - focus.dy * s;
    _controller.value = Matrix4.identity()
      ..translateByDouble(dx.clamp(viewport.width - cal.size.width * s, 0), dy.clamp(viewport.height - cal.size.height * s, 0), 0, 1)
      ..scaleByDouble(s, s, s, 1);
    _scale = s;
  }

  @override
  Widget build(BuildContext context) {
    final cal = _cal;
    if (cal == null) return const ColoredBox(color: Colors.white, child: Center(child: CircularProgressIndicator()));

    CampusBuilding? court;
    for (final b in widget.campus.buildings) {
      if (b.code == widget.highlightBuildingCode) court = b;
    }
    final courtPx = court == null ? null : cal.toImage(court.position);

    return LayoutBuilder(builder: (context, box) {
      final viewport = box.biggest;
      _initialView(viewport, cal, courtPx ?? Offset(cal.size.width / 2, cal.size.height / 2));
      final minScale = viewport.height / cal.size.height;
      final pin = 46 / _scale; // keep pins the same on-screen size at any zoom

      return InteractiveViewer(
        transformationController: _controller,
        constrained: false,
        minScale: minScale,
        maxScale: minScale * 6,
        boundaryMargin: const EdgeInsets.all(40),
        child: SizedBox(
          width: cal.size.width,
          height: cal.size.height,
          child: Stack(clipBehavior: Clip.none, children: [
            Positioned.fill(child: Image.asset(cal.image, fit: BoxFit.fill, filterQuality: FilterQuality.medium)),
            if (courtPx != null) ...[
              // Pulsing highlight on the New Food Court
              Positioned(
                left: courtPx.dx - 110,
                top: courtPx.dy - 110,
                child: IgnorePointer(
                  child: AnimatedBuilder(
                    animation: _pulse,
                    builder: (_, __) {
                      final t = _pulse.value;
                      return SizedBox(
                        width: 220,
                        height: 220,
                        child: Stack(alignment: Alignment.center, children: [
                          Container(
                            width: 120 + 100 * t,
                            height: 120 + 100 * t,
                            decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: AppColors.gold.withValues(alpha: 1 - t), width: 6)),
                          ),
                          Container(
                            width: 130,
                            height: 130,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: AppColors.gold.withValues(alpha: 0.18),
                              border: Border.all(color: AppColors.gold, width: 5),
                            ),
                          ),
                        ]),
                      );
                    },
                  ),
                ),
              ),
              Positioned(
                left: courtPx.dx - 9 * pin / 2,
                top: courtPx.dy - 95 - pin * 0.6,
                child: IgnorePointer(
                  child: Container(
                    width: 9 * pin,
                    alignment: Alignment.center,
                    child: Container(
                      padding: EdgeInsets.symmetric(horizontal: pin * 0.3, vertical: pin * 0.12),
                      decoration: BoxDecoration(color: AppColors.primary, borderRadius: BorderRadius.circular(pin * 0.3),
                          boxShadow: const [BoxShadow(color: Colors.black26, blurRadius: 6)]),
                      child: Text('NEW FOOD COURT', style: TextStyle(color: AppColors.gold, fontWeight: FontWeight.w900, fontSize: pin * 0.34)),
                    ),
                  ),
                ),
              ),
            ],
            ..._pins(cal, court, courtPx, pin),
          ]),
        ),
      );
    });
  }

  /// Stalls in the highlighted food court are only metres apart, so their real layout
  /// (front row on the road, back row behind) is spread out around the court centre
  /// just enough that the logos don't overlap at the current zoom.
  List<Widget> _pins(Map3dCalibration cal, CampusBuilding? court, Offset? courtPx, double pin) {
    final inCourt = court == null ? <MapStore>[] : widget.campus.stores.where((s) => s.building == court.name).toList();
    final others = widget.campus.stores.where((s) => !inCourt.contains(s));
    final widgets = <Widget>[for (final s in others) _storePin(cal.toImage(s.position), s, pin)];
    if (courtPx != null && inCourt.isNotEmpty) {
      final offsets = [for (final s in inCourt) cal.toImage(s.position) - courtPx];
      var minGap = double.infinity;
      for (var i = 0; i < offsets.length; i++) {
        for (var j = i + 1; j < offsets.length; j++) {
          minGap = math.min(minGap, (offsets[i] - offsets[j]).distance);
        }
      }
      final spread = minGap.isFinite && minGap > 0 ? math.max(1.0, pin * 1.15 / minGap) : 1.0;
      for (var i = 0; i < inCourt.length; i++) {
        // +pin/2: pins anchor at their bottom, so this keeps the group centred on the court
        widgets.add(_storePin(courtPx + offsets[i] * spread + Offset(0, pin / 2), inCourt[i], pin));
      }
    }
    return widgets;
  }

  Widget _storePin(Offset at, MapStore s, double size) => Positioned(
        left: at.dx - size / 2,
        top: at.dy - size,
        child: GestureDetector(
          onTap: () => widget.onStoreTap(s),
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
