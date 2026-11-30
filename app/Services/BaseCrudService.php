<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

abstract class BaseCrudService
{
    /**
     * Trả về query builder đã select tường minh và eager load cần thiết.
     */
    abstract protected function baseQuery(): Builder;

    /**
     * Áp dụng tìm kiếm và bộ lọc chuẩn.
     */
    protected function applyFilters(Builder $query, array $filters): Builder
    {
        return $query;
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $maxPerPage = (int) config('source_base.pagination.max_per_page', 100);
        $safePerPage = max(1, min($perPage, $maxPerPage));

        $query = $this->applyFilters($this->baseQuery(), $filters);

        return $query->latest('id')->paginate($safePerPage);
    }

    public function findOrFail(int $id): Model
    {
        return $this->baseQuery()->findOrFail($id);
    }

    /**
     * Tách biệt hoàn toàn hàm tạo mới.
     */
    abstract public function create(array $data, ?int $actorId = null): Model;

    /**
     * Tách biệt hoàn toàn hàm cập nhật.
     */
    abstract public function update(Model $model, array $data, ?int $actorId = null): Model;

    /**
     * Kiểm tra tồn tại & ràng buộc dữ liệu liên quan trước khi xóa.
     */
    protected function ensureCanDelete(Model $model): void
    {
        if (! $model->exists) {
            throw ValidationException::withMessages([
                'id' => ['Bản ghi không tồn tại hoặc đã bị xóa trước đó.'],
            ]);
        }
    }

    public function delete(int $id): void
    {
        $model = $this->findOrFail($id);
        $this->ensureCanDelete($model);
        $model->delete();
    }
}
