<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DonViHanhChinhService
{
    private string $table = 'province';

    /**
     * Lấy cây đơn vị hành chính phân cấp có hỗ trợ phân trang và tìm kiếm không dấu.
     */
    public function getTree(
        ?string $keyword = null,
        string $rootCode = 'all',
        int $page = 1,
        int $pageLimit = 50,
        bool $withPolygon = false
    ): array {
        $page = max(1, $page);
        $pageLimit = max(1, $pageLimit);

        $selectCols = [
            'id',
            'ProvinceCode',
            'ProvinceName',
            'ProvinceName_en',
            'ProvinceName_zh',
            'Description',
            'ProvinceParent',
            'toado',
        ];

        if ($withPolygon) {
            $selectCols[] = 'polygon';
        } else {
            $selectCols[] = DB::raw("CASE WHEN polygon IS NOT NULL AND polygon != '' AND polygon != '[]' THEN 1 ELSE 0 END AS has_polygon");
        }

        $query = DB::table($this->table)->select($selectCols);

        $trimmedKeyword = trim((string) $keyword);
        if ($rootCode !== '' && $rootCode !== 'all' && $trimmedKeyword === '') {
            $directChildCodes = DB::table($this->table)
                ->where('ProvinceParent', $rootCode)
                ->pluck('ProvinceCode')
                ->map(static fn ($c): string => (string) $c)
                ->all();

            $query->where(function ($q) use ($rootCode, $directChildCodes): void {
                $q->where('ProvinceCode', $rootCode)
                    ->orWhere('ProvinceParent', $rootCode);
                if (! empty($directChildCodes)) {
                    $q->orWhereIn('ProvinceParent', $directChildCodes);
                }
            });
        }

        $rows = $query->orderBy('ProvinceCode', 'asc')->get();

        $byParent = [];
        $allNodes = [];

        foreach ($rows as $row) {
            $parent = $row->ProvinceParent;
            $parentKey = ($parent === null || $parent === 'null' || $parent === '')
                ? '__root__'
                : (string) $parent;

            $polygonVal = $withPolygon
                ? ($row->polygon ?? null)
                : (! empty($row->has_polygon) ? 1 : null);

            $code = (string) $row->ProvinceCode;
            $allNodes[$code] = [
                'id' => (int) $row->id,
                'ProvinceCode' => $code,
                'name' => $row->ProvinceName,
                'ProvinceName' => $row->ProvinceName,
                'ProvinceName_en' => $row->ProvinceName_en,
                'ProvinceName_zh' => $row->ProvinceName_zh,
                'Description' => $row->Description,
                'ProvinceParent' => $parentKey === '__root__' ? null : $parentKey,
                'polygon' => $polygonVal,
                'has_polygon' => ! empty($row->has_polygon) || ! empty($polygonVal),
                'toado' => $row->toado ?? null,
                'children' => [],
            ];

            $byParent[$parentKey][] = $code;
        }

        $buildTree = function (string $parentKey, int $depth = 1) use (&$buildTree, &$byParent, &$allNodes): array {
            $result = [];
            if (! isset($byParent[$parentKey])) {
                return $result;
            }

            foreach ($byParent[$parentKey] as $code) {
                if (! isset($allNodes[$code])) {
                    continue;
                }
                $item = $allNodes[$code];
                $item['level'] = $depth;
                $children = $buildTree($code, $depth + 1);
                $item['children'] = $children;
                $item['children_count'] = count($children);
                $result[] = $item;
            }

            return $result;
        };

        if ($rootCode !== '' && $rootCode !== 'all' && isset($allNodes[$rootCode])) {
            $rootItem = $allNodes[$rootCode];
            $rootItem['level'] = 1;
            $allDirectChildren = $buildTree($rootCode, 2);
            $rootItem['children_count'] = count($allDirectChildren);

            $total = count($allDirectChildren);
            $offset = ($page - 1) * $pageLimit;
            $rootItem['children'] = array_slice($allDirectChildren, $offset, $pageLimit);
            $tree = [$rootItem];
        } else {
            $fullTree = $buildTree('__root__', 1);
            $total = count($fullTree);
            $offset = ($page - 1) * $pageLimit;
            $tree = array_slice($fullTree, $offset, $pageLimit);
        }

        if ($trimmedKeyword !== '') {
            $normalizedKeyword = $this->normalizeSearchString($trimmedKeyword);

            $filterTree = function (array $nodes) use (&$filterTree, $trimmedKeyword, $normalizedKeyword): array {
                $filtered = [];
                foreach ($nodes as $node) {
                    $name = (string) ($node['ProvinceName'] ?? '');
                    $code = (string) ($node['ProvinceCode'] ?? '');
                    $desc = (string) ($node['Description'] ?? '');
                    $nameEn = (string) ($node['ProvinceName_en'] ?? '');
                    $nameZh = (string) ($node['ProvinceName_zh'] ?? '');

                    $matchSelf =
                        mb_stripos($name, $trimmedKeyword, 0, 'UTF-8') !== false ||
                        mb_stripos($code, $trimmedKeyword, 0, 'UTF-8') !== false ||
                        mb_stripos($desc, $trimmedKeyword, 0, 'UTF-8') !== false ||
                        mb_stripos($nameEn, $trimmedKeyword, 0, 'UTF-8') !== false ||
                        mb_stripos($nameZh, $trimmedKeyword, 0, 'UTF-8') !== false ||
                        str_contains($this->normalizeSearchString($name), $normalizedKeyword) ||
                        str_contains($this->normalizeSearchString($nameEn), $normalizedKeyword) ||
                        str_contains($this->normalizeSearchString($desc), $normalizedKeyword);

                    if ($matchSelf) {
                        $filtered[] = $node;
                    } else {
                        $filteredChildren = ! empty($node['children']) ? $filterTree($node['children']) : [];
                        if (! empty($filteredChildren)) {
                            $node['children'] = $filteredChildren;
                            $node['children_count'] = count($filteredChildren);
                            $filtered[] = $node;
                        }
                    }
                }

                return $filtered;
            };

            if ($rootCode !== '' && $rootCode !== 'all' && isset($allNodes[$rootCode])) {
                $rootItem = $allNodes[$rootCode];
                $rootItem['level'] = 1;
                $allChildren = $buildTree($rootCode, 2);
                $rootItem['children'] = $allChildren;
                $rootItem['children_count'] = count($allChildren);
                $unfilteredTree = [$rootItem];
            } else {
                $unfilteredTree = $buildTree('__root__', 1);
            }

            $tree = $filterTree($unfilteredTree);
            $total = (! empty($tree) && isset($tree[0]['children']) && $rootCode !== 'all')
                ? count($tree[0]['children'])
                : count($tree);
        }

        return [
            'items' => $tree,
            'total' => $total,
            'page' => $page,
            'pagelimit' => $pageLimit,
            'has_more' => ($page * $pageLimit) < $total,
            'total_pages' => (int) ceil($total / max(1, $pageLimit)),
        ];
    }

    /**
     * Lấy danh sách phẳng các đơn vị cấp trên cho select box.
     */
    public function getParentsList(string $rootCode = 'all'): Collection
    {
        $query = DB::table($this->table)->select([
            'id',
            'ProvinceCode',
            'ProvinceName',
            'ProvinceName_en',
            'ProvinceName_zh',
            'ProvinceParent',
            'Description',
        ]);

        if ($rootCode !== '' && $rootCode !== 'all') {
            $query->where(function ($q) use ($rootCode): void {
                $q->where('ProvinceCode', $rootCode)
                    ->orWhere('ProvinceParent', $rootCode);
            });
        }

        return $query->orderBy('ProvinceCode', 'asc')->get();
    }

    /**
     * Lấy chi tiết một đơn vị hành chính theo ID hoặc ProvinceCode.
     */
    public function getDetail(int|string $id): ?object
    {
        $item = $this->findRecord($id);
        if (! $item) {
            return null;
        }

        $item->ProvinceParent = ($item->ProvinceParent === null || $item->ProvinceParent === 'null' || $item->ProvinceParent === '')
            ? null
            : (string) $item->ProvinceParent;
        $item->children_count = DB::table($this->table)
            ->where('ProvinceParent', (string) $item->ProvinceCode)
            ->count();

        $item->parent_info = null;
        if ($item->ProvinceParent) {
            $item->parent_info = DB::table($this->table)
                ->select(['id', 'ProvinceCode', 'ProvinceName', 'ProvinceParent'])
                ->where('ProvinceCode', $item->ProvinceParent)
                ->first();
        }

        return $item;
    }

    /**
     * Thêm mới một đơn vị hành chính.
     */
    public function create(array $data): array
    {
        $validator = Validator::make($data, [
            'ProvinceCode' => 'required|string|max:50|unique:province,ProvinceCode',
            'ProvinceName' => 'required|string|max:255',
            'ProvinceName_en' => 'nullable|string|max:255',
            'ProvinceName_zh' => 'nullable|string|max:255',
            'Description' => 'nullable|string|max:500',
            'ProvinceParent' => 'nullable|string|max:50',
            'polygon' => 'nullable|string',
            'toado' => 'nullable|string|max:255',
        ], [
            'ProvinceCode.required' => 'Mã đơn vị hành chính là bắt buộc.',
            'ProvinceCode.unique' => 'Mã đơn vị hành chính đã tồn tại.',
            'ProvinceName.required' => 'Tên đơn vị hành chính là bắt buộc.',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ];
        }

        $parent = isset($data['ProvinceParent']) ? trim((string) $data['ProvinceParent']) : null;
        if ($parent === '' || $parent === 'null') {
            $parent = null;
        }

        $now = now();
        $insertData = [
            'ProvinceCode' => trim((string) $data['ProvinceCode']),
            'ProvinceName' => trim((string) $data['ProvinceName']),
            'ProvinceName_en' => ! empty($data['ProvinceName_en']) ? trim((string) $data['ProvinceName_en']) : null,
            'ProvinceName_zh' => ! empty($data['ProvinceName_zh']) ? trim((string) $data['ProvinceName_zh']) : null,
            'Description' => ! empty($data['Description']) ? trim((string) $data['Description']) : null,
            'ProvinceParent' => $parent,
            'polygon' => ! empty($data['polygon']) ? (string) $data['polygon'] : null,
            'toado' => ! empty($data['toado']) ? (string) $data['toado'] : null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $id = DB::table($this->table)->insertGetId($insertData);

        return [
            'success' => true,
            'message' => 'Thêm mới đơn vị hành chính thành công.',
            'data' => [
                'id' => $id,
                'ProvinceCode' => $insertData['ProvinceCode'],
            ],
        ];
    }

    /**
     * Cập nhật một đơn vị hành chính.
     */
    public function update(int|string $id, array $data): array
    {
        $existing = $this->findRecord($id);
        if (! $existing) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy đơn vị hành chính cần cập nhật.',
            ];
        }

        $validator = Validator::make($data, [
            'ProvinceCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique($this->table, 'ProvinceCode')->ignore($existing->id),
            ],
            'ProvinceName' => 'required|string|max:255',
            'ProvinceName_en' => 'nullable|string|max:255',
            'ProvinceName_zh' => 'nullable|string|max:255',
            'Description' => 'nullable|string|max:500',
            'ProvinceParent' => 'nullable|string|max:50',
            'polygon' => 'nullable|string',
            'toado' => 'nullable|string|max:255',
        ], [
            'ProvinceCode.required' => 'Mã đơn vị hành chính là bắt buộc.',
            'ProvinceCode.unique' => 'Mã đơn vị hành chính đã tồn tại.',
            'ProvinceName.required' => 'Tên đơn vị hành chính là bắt buộc.',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ];
        }

        $newCode = trim((string) $data['ProvinceCode']);
        $oldCode = (string) $existing->ProvinceCode;

        $parent = isset($data['ProvinceParent']) ? trim((string) $data['ProvinceParent']) : null;
        if ($parent === '' || $parent === 'null') {
            $parent = null;
        }

        if ($parent !== null && $parent === $newCode) {
            return [
                'success' => false,
                'message' => 'Đơn vị hành chính không thể chọn chính nó làm đơn vị cấp trên.',
            ];
        }

        $updateData = [
            'ProvinceCode' => $newCode,
            'ProvinceName' => trim((string) $data['ProvinceName']),
            'ProvinceName_en' => ! empty($data['ProvinceName_en']) ? trim((string) $data['ProvinceName_en']) : null,
            'ProvinceName_zh' => ! empty($data['ProvinceName_zh']) ? trim((string) $data['ProvinceName_zh']) : null,
            'Description' => ! empty($data['Description']) ? trim((string) $data['Description']) : null,
            'ProvinceParent' => $parent,
            'updated_at' => now(),
        ];

        if (array_key_exists('polygon', $data)) {
            $updateData['polygon'] = ! empty($data['polygon']) ? (string) $data['polygon'] : null;
        }
        if (array_key_exists('toado', $data)) {
            $updateData['toado'] = ! empty($data['toado']) ? (string) $data['toado'] : null;
        }

        DB::table($this->table)->where('id', $existing->id)->update($updateData);

        if ($newCode !== $oldCode) {
            DB::table($this->table)
                ->where('ProvinceParent', $oldCode)
                ->update(['ProvinceParent' => $newCode]);
        }

        return [
            'success' => true,
            'message' => 'Cập nhật đơn vị hành chính thành công.',
            'data' => [
                'id' => $existing->id,
                'ProvinceCode' => $newCode,
            ],
        ];
    }

    /**
     * Xóa một đơn vị hành chính kèm kiểm tra ràng buộc đơn vị con.
     */
    public function delete(int|string $id): array
    {
        $existing = $this->findRecord($id);
        if (! $existing) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy đơn vị hành chính cần xóa.',
            ];
        }

        $childCount = DB::table($this->table)
            ->where('ProvinceParent', (string) $existing->ProvinceCode)
            ->count();

        if ($childCount > 0) {
            return [
                'success' => false,
                'message' => "Không thể xóa đơn vị hành chính vì đang có {$childCount} đơn vị con trực thuộc.",
            ];
        }

        DB::table($this->table)->where('id', $existing->id)->delete();

        return [
            'success' => true,
            'message' => 'Đã xóa đơn vị hành chính thành công.',
        ];
    }

    private function findRecord(int|string $id): ?object
    {
        $select = [
            'id',
            'ProvinceCode',
            'ProvinceName',
            'ProvinceName_en',
            'ProvinceName_zh',
            'Description',
            'ProvinceParent',
            'polygon',
            'toado',
        ];

        if (is_numeric($id)) {
            $item = DB::table($this->table)->select($select)->where('id', (int) $id)->first();
            if ($item) {
                return $item;
            }
        }

        return DB::table($this->table)->select($select)->where('ProvinceCode', (string) $id)->first();
    }

    private function normalizeSearchString(?string $str): string
    {
        if ($str === null || $str === '') {
            return '';
        }

        $str = mb_strtolower($str, 'UTF-8');
        $unicode = [
            'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
            'd' => 'đ',
            'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
            'i' => 'í|ì|ỉ|ĩ|ị',
            'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
            'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
            'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
        ];

        foreach ($unicode as $nonAccent => $pattern) {
            $str = (string) preg_replace("/({$pattern})/u", $nonAccent, $str);
        }

        return trim($str);
    }

    /**
     * Lấy ranh giới tỉnh và danh sách phường/xã trực thuộc (tối ưu cho bản đồ).
     * Hỗ trợ truyền ProvinceCode hoặc tên tỉnh (VD: 'Vĩnh Long').
     */
    public function getBoundaries(?string $province = null, bool $includeChildren = true, bool $withPolygon = true): array
    {
        $provinceKey = trim((string) ($province ?? ''));

        $resolver = function () use ($provinceKey, $includeChildren, $withPolygon): array {
            $selectCols = [
                'id',
                'ProvinceCode',
                'ProvinceName',
                'ProvinceParent',
                'toado',
            ];

            if ($withPolygon) {
                $selectCols[] = 'polygon';
            }

            $root = null;
            if ($provinceKey !== '') {
                $root = DB::table($this->table)
                    ->select($selectCols)
                    ->where('ProvinceCode', $provinceKey)
                    ->first();

                if (! $root) {
                    $normalizedTarget = $this->normalizeSearchString($provinceKey);
                    $candidates = DB::table($this->table)
                        ->select($selectCols)
                        ->where(function ($q): void {
                            $q->whereNull('ProvinceParent')
                                ->orWhere('ProvinceParent', '')
                                ->orWhere('ProvinceParent', 'null');
                        })
                        ->get();

                    foreach ($candidates as $cand) {
                        if (str_contains($this->normalizeSearchString($cand->ProvinceName), $normalizedTarget)) {
                            $root = $cand;
                            break;
                        }
                    }

                    if (! $root) {
                        $root = DB::table($this->table)
                            ->select($selectCols)
                            ->where('ProvinceName', 'like', '%'.$provinceKey.'%')
                            ->first();
                    }
                }
            } else {
                $root = DB::table($this->table)
                    ->select($selectCols)
                    ->where(function ($q): void {
                        $q->whereNull('ProvinceParent')
                            ->orWhere('ProvinceParent', '')
                            ->orWhere('ProvinceParent', 'null');
                    })
                    ->orderBy('ProvinceCode', 'asc')
                    ->first();
            }

            $children = [];
            if ($root && $includeChildren) {
                $rootCode = (string) $root->ProvinceCode;
                $directChildren = DB::table($this->table)
                    ->select($selectCols)
                    ->where('ProvinceParent', $rootCode)
                    ->orderBy('ProvinceName', 'asc')
                    ->get();

                $directCodes = $directChildren->pluck('ProvinceCode')->map(static fn ($c): string => (string) $c)->all();
                $grandChildren = ! empty($directCodes)
                    ? DB::table($this->table)
                        ->select($selectCols)
                        ->whereIn('ProvinceParent', $directCodes)
                        ->orderBy('ProvinceName', 'asc')
                        ->get()
                    : collect();

                $allChildren = $grandChildren->isNotEmpty() ? $directChildren->merge($grandChildren) : $directChildren;

                $children = $allChildren->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'ProvinceCode' => (string) $row->ProvinceCode,
                    'ProvinceName' => $row->ProvinceName,
                    'ProvinceParent' => $row->ProvinceParent,
                    'toado' => $row->toado,
                    'polygon' => $withPolygon ? ($row->polygon ?? null) : null,
                ])->values()->all();
            }

            return [
                'province' => $root ? [
                    'id' => (int) $root->id,
                    'ProvinceCode' => (string) $root->ProvinceCode,
                    'ProvinceName' => $root->ProvinceName,
                    'ProvinceParent' => $root->ProvinceParent,
                    'toado' => $root->toado,
                    'polygon' => $withPolygon ? ($root->polygon ?? null) : null,
                ] : null,
                'children' => $children,
            ];
        };

        // Không cache vào DB khi có polygon (tránh vượt max_allowed_packet của MySQL)
        if ($withPolygon) {
            return $resolver();
        }

        $cacheKey = 'dvhc_boundaries:'.md5($provinceKey.'|'.($includeChildren ? '1' : '0').'|0');

        return Cache::remember($cacheKey, 300, $resolver);
    }

    /**
     * Lấy danh sách tỉnh/thành phố (cấp root, không tải polygon).
     */
    public function getProvinces(): array
    {
        return DB::table($this->table)
            ->select(['ProvinceCode', 'ProvinceName'])
            ->where(function ($q): void {
                $q->whereNull('ProvinceParent')
                    ->orWhere('ProvinceParent', '')
                    ->orWhere('ProvinceParent', 'null');
            })
            ->orderBy('ProvinceName', 'asc')
            ->get()
            ->map(static fn ($row): array => [
                'ProvinceCode' => (string) $row->ProvinceCode,
                'ProvinceName' => $row->ProvinceName,
            ])
            ->all();
    }

    /**
     * Lấy danh sách phường/xã thuộc một tỉnh/thành phố (không tải polygon).
     */
    public function getWardsByProvince(string $provinceCode): array
    {
        $code = trim($provinceCode);
        if ($code === '') {
            return [];
        }

        $direct = DB::table($this->table)
            ->select(['ProvinceCode', 'ProvinceName', 'ProvinceParent'])
            ->where('ProvinceParent', $code)
            ->orderBy('ProvinceName', 'asc')
            ->get();

        $directCodes = $direct->pluck('ProvinceCode')->map(static fn ($c): string => (string) $c)->all();
        $grandChildren = ! empty($directCodes)
            ? DB::table($this->table)
                ->select(['ProvinceCode', 'ProvinceName', 'ProvinceParent'])
                ->whereIn('ProvinceParent', $directCodes)
                ->orderBy('ProvinceName', 'asc')
                ->get()
            : collect();

        $rows = $grandChildren->isNotEmpty() ? $grandChildren : $direct;

        return $rows->map(static fn ($row): array => [
            'ProvinceCode' => (string) $row->ProvinceCode,
            'ProvinceName' => $row->ProvinceName,
            'ProvinceParent' => $row->ProvinceParent,
        ])->values()->all();
    }
}
