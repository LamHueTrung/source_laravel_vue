<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SyncOsmWaterwaysCommand extends Command
{
    protected $signature = 'osm:sync-waterways
                            {--province-code=86 : Mã tỉnh trong bảng province để lấy bounding box}
                            {--bbox= : Tùy chọn bbox thủ công dạng minLat,minLng,maxLat,maxLng}
                            {--only-polygon : Chỉ lấy các đối tượng dạng Polygon/MultiPolygon}
                            {--endpoint=https://overpass-api.de/api/interpreter : Endpoint Overpass API}
                            {--timeout=120 : Timeout gọi API (giây)}
                            {--dry-run : Chỉ tải và thống kê, không ghi vào database}';

    protected $description = 'Clone dữ liệu sông, kênh rạch (Polygon/LineString GeoJSON) từ OpenStreetMap (Overpass API) vào bảng song_kenh_rachs';

    public function handle(): int
    {
        $provinceCode = trim((string) $this->option('province-code'));
        $bboxOption = trim((string) $this->option('bbox'));
        $onlyPolygon = (bool) $this->option('only-polygon');
        $endpoint = trim((string) $this->option('endpoint'));
        $timeout = max(15, (int) $this->option('timeout'));
        $dryRun = (bool) $this->option('dry-run');

        $bbox = $this->resolveBoundingBox($bboxOption, $provinceCode);
        if (! $bbox) {
            $this->error('Không xác định được bounding box. Hãy truyền --bbox=minLat,minLng,maxLat,maxLng hoặc đảm bảo bảng province có dữ liệu polygon cho --province-code.');

            return self::FAILURE;
        }

        [$minLat, $minLng, $maxLat, $maxLng] = $bbox;
        $bboxStr = "{$minLat},{$minLng},{$maxLat},{$maxLng}";
        $this->info("Đang truy vấn OpenStreetMap Overpass API cho bbox: {$bboxStr} ...");

        $query = $this->buildOverpassQuery($bboxStr, $onlyPolygon, $timeout);

        try {
            $response = Http::timeout($timeout)
                ->asForm()
                ->withHeaders([
                    'User-Agent' => 'TXNG-SyncHub-Waterways-Importer/1.0',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, ['data' => $query]);

            if (! $response->successful()) {
                $this->error("Overpass API trả về lỗi HTTP {$response->status()}: ".Str::limit($response->body(), 300));

                return self::FAILURE;
            }

            $payload = $response->json();
        } catch (Throwable $e) {
            $this->error('Lỗi kết nối Overpass API: '.$e->getMessage());

            return self::FAILURE;
        }

        $elements = is_array($payload['elements'] ?? null) ? $payload['elements'] : [];
        if (empty($elements)) {
            $this->warn('Không tìm thấy dữ liệu sông, kênh rạch nào trong khu vực đã chọn.');

            return self::SUCCESS;
        }

        $this->info('Đã nhận '.count($elements).' phần tử OSM. Đang chuẩn hóa GeoJSON...');

        $records = [];
        $stats = ['Polygon' => 0, 'MultiPolygon' => 0, 'LineString' => 0, 'MultiLineString' => 0];

        foreach ($elements as $el) {
            $record = $this->transformElement($el, $provinceCode !== '' ? $provinceCode : null, $onlyPolygon);
            if (! $record) {
                continue;
            }
            $records[] = $record;
            $gType = $record['geometry_type'];
            $stats[$gType] = ($stats[$gType] ?? 0) + 1;
        }

        $this->info(sprintf(
            'Chuẩn hóa xong %d đối tượng (Polygon: %d, MultiPolygon: %d, LineString: %d, MultiLineString: %d).',
            count($records),
            $stats['Polygon'],
            $stats['MultiPolygon'],
            $stats['LineString'],
            $stats['MultiLineString']
        ));

        if ($dryRun) {
            $this->warn('[DRY-RUN] Chế độ kiểm thử — không ghi dữ liệu vào database.');
            $this->table(
                ['osm_uid', 'ma_tuyen', 'ten_tuyen', 'loai_thuy_he', 'geometry_type', 'toado'],
                array_map(static fn (array $r): array => [
                    $r['osm_uid'],
                    $r['ma_tuyen'],
                    Str::limit($r['ten_tuyen'], 40),
                    $r['loai_thuy_he'],
                    $r['geometry_type'],
                    $r['toado'] ?? '-',
                ], array_slice($records, 0, 15))
            );

            return self::SUCCESS;
        }

        $inserted = 0;
        $updated = 0;
        $now = now();

        $bar = $this->output->createProgressBar(count($records));
        $bar->start();

        try {
            foreach (array_chunk($records, 200) as $chunk) {
                DB::transaction(function () use ($chunk, $now, &$inserted, &$updated, $bar): void {
                    $osmUids = array_column($chunk, 'osm_uid');
                    $existing = DB::table('song_kenh_rachs')
                        ->whereIn('osm_uid', $osmUids)
                        ->pluck('id', 'osm_uid')
                        ->all();

                    foreach ($chunk as $record) {
                        $uid = $record['osm_uid'];
                        if (isset($existing[$uid])) {
                            DB::table('song_kenh_rachs')
                                ->where('id', $existing[$uid])
                                ->update([
                                    'ten_tuyen' => $record['ten_tuyen'],
                                    'loai_thuy_he' => $record['loai_thuy_he'],
                                    'province_code' => $record['province_code'],
                                    'geometry_type' => $record['geometry_type'],
                                    'polygon' => $record['polygon'],
                                    'toado' => $record['toado'],
                                    'osm_tags' => $record['osm_tags'],
                                    'updated_at' => $now,
                                ]);
                            $updated++;
                        } else {
                            DB::table('song_kenh_rachs')->insert([
                                'osm_uid' => $uid,
                                'ma_tuyen' => $record['ma_tuyen'],
                                'ten_tuyen' => $record['ten_tuyen'],
                                'loai_thuy_he' => $record['loai_thuy_he'],
                                'cap_quan_ly' => null,
                                'province_code' => $record['province_code'],
                                'chieu_dai_m' => null,
                                'be_rong_m' => null,
                                'dien_tich_m2' => null,
                                'trang_thai' => 'binh_thuong',
                                'geometry_type' => $record['geometry_type'],
                                'polygon' => $record['polygon'],
                                'toado' => $record['toado'],
                                'osm_tags' => $record['osm_tags'],
                                'ghi_chu' => 'Đồng bộ tự động từ OpenStreetMap',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                            $inserted++;
                        }

                        $bar->advance();
                    }
                });
            }
        } catch (Throwable $e) {
            $bar->finish();
            $this->newLine();
            $this->error('Lỗi khi lưu dữ liệu vào bảng song_kenh_rachs: '.$e->getMessage());

            return self::FAILURE;
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Hoàn tất đồng bộ sông, kênh rạch từ OSM! Thêm mới: {$inserted}, Cập nhật: {$updated}.");

        return self::SUCCESS;
    }

    /**
     * Xác định bounding box từ --bbox hoặc từ bảng province.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    private function resolveBoundingBox(string $bboxOption, string $provinceCode): ?array
    {
        if ($bboxOption !== '') {
            $parts = array_map('trim', explode(',', $bboxOption));
            if (count($parts) === 4 && collect($parts)->every(fn ($v) => is_numeric($v))) {
                return [
                    (float) $parts[0],
                    (float) $parts[1],
                    (float) $parts[2],
                    (float) $parts[3],
                ];
            }

            return null;
        }

        if ($provinceCode === '') {
            return null;
        }

        try {
            $row = DB::table('province')
                ->select(['ProvinceCode', 'polygon'])
                ->where('ProvinceCode', $provinceCode)
                ->first();
        } catch (Throwable) {
            return null;
        }

        if (! $row || empty($row->polygon)) {
            return null;
        }

        $decoded = json_decode((string) $row->polygon, true);
        if (! is_array($decoded)) {
            return null;
        }

        return $this->extractBoundingBoxFromGeoJson($decoded);
    }

    /**
     * Tạo câu truy vấn Overpass QL lấy sông, kênh rạch (Polygon & LineString).
     */
    private function buildOverpassQuery(string $bboxStr, bool $onlyPolygon, int $timeout): string
    {
        $parts = [
            "way[\"natural\"=\"water\"][\"water\"~\"river|canal|stream|oxbow\"]({$bboxStr});",
            "way[\"waterway\"=\"riverbank\"]({$bboxStr});",
            "relation[\"natural\"=\"water\"][\"water\"~\"river|canal|stream|oxbow\"]({$bboxStr});",
            "relation[\"waterway\"=\"riverbank\"]({$bboxStr});",
        ];

        if (! $onlyPolygon) {
            $parts[] = "way[\"waterway\"~\"river|canal|stream|drain|ditch\"]({$bboxStr});";
        }

        $body = implode("\n  ", $parts);

        return "[out:json][timeout:{$timeout}];\n(\n  {$body}\n);\nout body geom;";
    }

    /**
     * Chuyển đổi 1 phần tử OSM sang bản ghi chuẩn bảng song_kenh_rachs.
     */
    private function transformElement(array $el, ?string $provinceCode, bool $onlyPolygon): ?array
    {
        $type = (string) ($el['type'] ?? '');
        $id = $el['id'] ?? null;
        if (! in_array($type, ['way', 'relation'], true) || ! $id) {
            return null;
        }

        $tags = is_array($el['tags'] ?? null) ? $el['tags'] : [];
        $geometry = $type === 'way'
            ? $this->buildWayGeometry($el)
            : $this->buildRelationGeometry($el);

        if (! $geometry) {
            return null;
        }

        $geometryType = $geometry['type'];
        if ($onlyPolygon && ! in_array($geometryType, ['Polygon', 'MultiPolygon'], true)) {
            return null;
        }

        $osmUid = "{$type}/{$id}";
        $rawName = trim((string) ($tags['name'] ?? $tags['name:vi'] ?? ''));
        $loai = $this->classifyWaterway($rawName, $tags);
        $tenTuyen = $rawName !== '' ? $rawName : $this->defaultName($loai, $id);
        $maTuyen = 'OSM-'.strtoupper(substr($type, 0, 1)).'-'.$id;

        $featureCollection = [
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => [
                        'osm_uid' => $osmUid,
                        'name' => $tenTuyen,
                        'loai_thuy_he' => $loai,
                        'waterway' => $tags['waterway'] ?? null,
                        'water' => $tags['water'] ?? null,
                    ],
                    'geometry' => $geometry,
                ],
            ],
        ];

        return [
            'osm_uid' => $osmUid,
            'ma_tuyen' => $maTuyen,
            'ten_tuyen' => Str::limit($tenTuyen, 250, ''),
            'loai_thuy_he' => $loai,
            'province_code' => $provinceCode,
            'geometry_type' => $geometryType,
            'polygon' => json_encode($featureCollection, JSON_UNESCAPED_UNICODE),
            'toado' => $this->extractCentroid($geometry),
            'osm_tags' => json_encode($tags, JSON_UNESCAPED_UNICODE),
        ];
    }

    private function buildWayGeometry(array $el): ?array
    {
        $coords = $this->extractCoordsFromGeom($el['geometry'] ?? []);
        if (count($coords) < 2) {
            return null;
        }

        $first = $coords[0];
        $last = $coords[count($coords) - 1];
        $isClosed = count($coords) >= 4 && $first[0] === $last[0] && $first[1] === $last[1];

        $tags = is_array($el['tags'] ?? null) ? $el['tags'] : [];
        $isWaterArea = ($tags['natural'] ?? null) === 'water' || ($tags['waterway'] ?? null) === 'riverbank';

        if ($isClosed && $isWaterArea) {
            return [
                'type' => 'Polygon',
                'coordinates' => [$coords],
            ];
        }

        if ($isClosed && count($coords) >= 4 && ($tags['area'] ?? null) === 'yes') {
            return [
                'type' => 'Polygon',
                'coordinates' => [$coords],
            ];
        }

        return [
            'type' => 'LineString',
            'coordinates' => $coords,
        ];
    }

    private function buildRelationGeometry(array $el): ?array
    {
        $members = is_array($el['members'] ?? null) ? $el['members'] : [];
        $outerRings = [];
        $innerRings = [];

        foreach ($members as $member) {
            if (($member['type'] ?? null) !== 'way' || empty($member['geometry'])) {
                continue;
            }
            $coords = $this->extractCoordsFromGeom($member['geometry']);
            if (count($coords) < 4) {
                continue;
            }
            $first = $coords[0];
            $last = $coords[count($coords) - 1];
            if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
                $coords[] = $first;
            }

            if (($member['role'] ?? '') === 'inner') {
                $innerRings[] = $coords;
            } else {
                $outerRings[] = $coords;
            }
        }

        if (empty($outerRings)) {
            return null;
        }

        if (count($outerRings) === 1) {
            return [
                'type' => 'Polygon',
                'coordinates' => array_merge([$outerRings[0]], $innerRings),
            ];
        }

        $polygons = array_map(static fn (array $ring): array => [$ring], $outerRings);

        return [
            'type' => 'MultiPolygon',
            'coordinates' => $polygons,
        ];
    }

    private function extractCoordsFromGeom(array $geom): array
    {
        $coords = [];
        foreach ($geom as $pt) {
            if (isset($pt['lon'], $pt['lat'])) {
                $coords[] = [(float) $pt['lon'], (float) $pt['lat']];
            }
        }

        return $coords;
    }

    private function classifyWaterway(string $name, array $tags): string
    {
        $lower = mb_strtolower($name, 'UTF-8');
        if (str_contains($lower, 'sông') || str_contains($lower, 'song ')) {
            return 'song';
        }
        if (str_contains($lower, 'kênh') || str_contains($lower, 'kinh ')) {
            return 'kenh';
        }
        if (str_contains($lower, 'rạch') || str_contains($lower, 'rach ')) {
            return 'rach';
        }
        if (str_contains($lower, 'mương') || str_contains($lower, 'muong ')) {
            return 'muong';
        }

        $waterway = (string) ($tags['waterway'] ?? '');
        $water = (string) ($tags['water'] ?? '');

        return match (true) {
            $waterway === 'river' || $waterway === 'riverbank' || $water === 'river' => 'song',
            $waterway === 'canal' || $water === 'canal' => 'kenh',
            $waterway === 'stream' || $water === 'stream' => 'rach',
            $waterway === 'drain' || $waterway === 'ditch' => 'muong',
            default => 'khac',
        };
    }

    private function defaultName(string $loai, int|string $id): string
    {
        $prefix = match ($loai) {
            'song' => 'Sông',
            'kenh' => 'Kênh',
            'rach' => 'Rạch',
            'muong' => 'Mương',
            default => 'Thủy hệ',
        };

        return "{$prefix} OSM #{$id}";
    }

    private function extractBoundingBoxFromGeoJson(array $geojson): ?array
    {
        $minLng = null;
        $maxLng = null;
        $minLat = null;
        $maxLat = null;

        $walk = static function ($node) use (&$walk, &$minLng, &$maxLng, &$minLat, &$maxLat): void {
            if (! is_array($node) || empty($node)) {
                return;
            }
            if (isset($node[0], $node[1]) && is_numeric($node[0]) && is_numeric($node[1])) {
                $lng = (float) $node[0];
                $lat = (float) $node[1];
                $minLng = $minLng === null ? $lng : min($minLng, $lng);
                $maxLng = $maxLng === null ? $lng : max($maxLng, $lng);
                $minLat = $minLat === null ? $lat : min($minLat, $lat);
                $maxLat = $maxLat === null ? $lat : max($maxLat, $lat);

                return;
            }
            foreach ($node as $child) {
                $walk($child);
            }
        };

        $walk($geojson);

        if ($minLat === null || $minLng === null || $maxLat === null || $maxLng === null) {
            return null;
        }

        return [round($minLat, 6), round($minLng, 6), round($maxLat, 6), round($maxLng, 6)];
    }

    private function extractCentroid(array $geometry): ?string
    {
        $bbox = $this->extractBoundingBoxFromGeoJson($geometry['coordinates'] ?? []);
        if (! $bbox) {
            return null;
        }

        [$minLat, $minLng, $maxLat, $maxLng] = $bbox;
        $centerLat = round(($minLat + $maxLat) / 2, 6);
        $centerLng = round(($minLng + $maxLng) / 2, 6);

        return "{$centerLat},{$centerLng}";
    }
}
