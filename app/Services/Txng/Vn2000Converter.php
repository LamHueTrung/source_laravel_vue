<?php

namespace App\Services\Txng;

/**
 * Chuyển đổi tọa độ WGS84 (lat, lng) sang VN-2000 (UTM múi 3 độ, k0 = 0.9999)
 * theo 7 tham số QĐ 05/2007/QĐ-BTNMT. Kinh tuyến trục cấu hình động theo từng tỉnh
 * (VD: Đồng Tháp = 105.0, Đắk Lắk = 108.5).
 */
class Vn2000Converter
{
    private const A = 6378137.0;
    private const F = 1 / 298.257223563;
    private const K0 = 0.9999;

    // 7 tham số chuyển ngược WGS84 -> VN-2000
    private const DX = 191.90441429;
    private const DY = 39.30318279;
    private const DZ = 111.45032835;
    private const RX = 0.00928836;   // arcsec
    private const RY = -0.01975479;  // arcsec
    private const RZ = 0.00427372;   // arcsec
    private const DS = 0.252906278;  // ppm

    /**
     * @return array{x: float, y: float, meridian: float}
     */
    public static function fromWgs84(float $latDeg, float $lngDeg, float $centralMeridianDeg = 105.0): array
    {
        $e2 = 2 * self::F - self::F * self::F;
        $lat = deg2rad($latDeg);
        $lng = deg2rad($lngDeg);

        $sinLat = sin($lat);
        $cosLat = cos($lat);
        $n = self::A / sqrt(1 - $e2 * $sinLat * $sinLat);

        $xWgs = $n * $cosLat * cos($lng);
        $yWgs = $n * $cosLat * sin($lng);
        $zWgs = $n * (1 - $e2) * $sinLat;

        $secToRad = M_PI / (180 * 3600);
        $rx = self::RX * $secToRad;
        $ry = self::RY * $secToRad;
        $rz = self::RZ * $secToRad;
        $s = 1 + self::DS * 1e-6;

        $xVn = self::DX + $s * ($xWgs - $rz * $yWgs + $ry * $zWgs);
        $yVn = self::DY + $s * ($rz * $xWgs + $yWgs - $rx * $zWgs);
        $zVn = self::DZ + $s * (-$ry * $xWgs + $rx * $yWgs + $zWgs);

        $p = sqrt($xVn * $xVn + $yVn * $yVn);
        $lonVn = atan2($yVn, $xVn);
        $latVn = atan2($zVn, $p * (1 - $e2));
        for ($i = 0; $i < 6; $i++) {
            $nVn = self::A / sqrt(1 - $e2 * sin($latVn) * sin($latVn));
            $latVn = atan2($zVn + $e2 * $nVn * sin($latVn), $p);
        }

        // Chiếu Transverse Mercator (VN-2000: X = Northing, Y = Easting)
        $lon0 = deg2rad($centralMeridianDeg);
        $ep2 = $e2 / (1 - $e2);
        $sinPhi = sin($latVn);
        $cosPhi = cos($latVn);
        $tanPhi = tan($latVn);

        $N = self::A / sqrt(1 - $e2 * $sinPhi * $sinPhi);
        $T = $tanPhi * $tanPhi;
        $C = $ep2 * $cosPhi * $cosPhi;
        $A = $cosPhi * ($lonVn - $lon0);

        $M = self::A * (
            (1 - $e2 / 4 - 3 * $e2 * $e2 / 64 - 5 * $e2 * $e2 * $e2 / 256) * $latVn
            - (3 * $e2 / 8 + 3 * $e2 * $e2 / 32 + 45 * $e2 * $e2 * $e2 / 1024) * sin(2 * $latVn)
            + (15 * $e2 * $e2 / 256 + 45 * $e2 * $e2 * $e2 / 1024) * sin(4 * $latVn)
            - (35 * $e2 * $e2 * $e2 / 3072) * sin(6 * $latVn)
        );

        $easting = 500000.0 + self::K0 * $N * (
            $A
            + (1 - $T + $C) * pow($A, 3) / 6
            + (5 - 18 * $T + $T * $T + 72 * $C - 58 * $ep2) * pow($A, 5) / 120
        );

        $northing = self::K0 * (
            $M + $N * $tanPhi * (
                $A * $A / 2
                + (5 - $T + 9 * $C + 4 * $C * $C) * pow($A, 4) / 24
                + (61 - 58 * $T + $T * $T + 600 * $C - 330 * $ep2) * pow($A, 6) / 720
            )
        );

        return [
            'x' => round($northing, 3),
            'y' => round($easting, 3),
            'meridian' => $centralMeridianDeg,
        ];
    }
}
