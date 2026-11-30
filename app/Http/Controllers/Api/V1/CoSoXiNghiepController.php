<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CoSoXiNghiep\StoreCoSoXiNghiepRequest;
use App\Http\Requests\CoSoXiNghiep\UpdateCoSoXiNghiepRequest;
use App\Services\AuditLogService;
use App\Services\CoSoXiNghiepService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoSoXiNghiepController extends Controller
{
    public function __construct(
        private readonly CoSoXiNghiepService $service,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', config('source_base.pagination.default_per_page', 15));
        $data = $this->service->paginate($request->only(['search', 'trang_thai']), $perPage);

        return response()->json($data);
    }

    public function store(StoreCoSoXiNghiepRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated(), $request->user()?->id);
        $this->auditLog->logAction($request, 'irrigation.co_so.create', 'irrigation.co_so', 201);

        return response()->json($item, 201);
    }

    public function update(UpdateCoSoXiNghiepRequest $request, int $id): JsonResponse
    {
        $model = $this->service->findOrFail($id);
        $item = $this->service->update($model, $request->validated(), $request->user()?->id);
        $this->auditLog->logAction($request, 'irrigation.co_so.update', 'irrigation.co_so');

        return response()->json($item);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($id);
        $this->auditLog->logAction($request, 'irrigation.co_so.delete', 'irrigation.co_so');

        return response()->json(['message' => 'Đã xóa cơ sở xí nghiệp thành công.']);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->service->exportRows($request->only(['search', 'trang_thai']));
        $this->auditLog->logAction($request, 'irrigation.co_so.export', 'irrigation.co_so');

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM cho Excel
            fputcsv($out, ['Mã cơ sở', 'Tên cơ sở', 'Tên viết tắt', 'Người đại diện', 'Điện thoại', 'Email', 'Địa chỉ', 'Trạng thái']);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'co_so_xi_nghiep_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'max:'.config('source_base.import_export.max_import_rows', 5000)],
            'rows.*.ma_co_so' => ['required', 'string', 'max:50'],
            'rows.*.ten_co_so' => ['required', 'string', 'max:200'],
            'rows.*.email' => ['nullable', 'email:rfc'],
        ]);

        $count = $this->service->importRows($validated['rows'], $request->user()?->id);
        $this->auditLog->logAction($request, 'irrigation.co_so.import', 'irrigation.co_so');

        return response()->json([
            'message' => "Đã nhập thành công {$count} bản ghi.",
            'imported_count' => $count,
        ]);
    }
}
