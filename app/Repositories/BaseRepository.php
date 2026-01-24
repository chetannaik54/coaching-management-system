<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

abstract class BaseRepository
{
    /**
     * The model instance
     */
    protected Model $model;

    /**
     * Create a new repository instance
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    /**
     * Get all records
     */
    public function all(array $columns = ['*']): Collection
    {
        return $this->model->select($columns)->get();
    }

    /**
     * Find a record by ID
     */
    public function find(int $id, array $columns = ['*']): ?Model
    {
        return $this->model->select($columns)->find($id);
    }

    /**
     * Find a record by ID or fail
     */
    public function findOrFail(int $id, array $columns = ['*']): Model
    {
        return $this->model->select($columns)->findOrFail($id);
    }

    /**
     * Find records by field value
     */
    public function findBy(string $field, $value, array $columns = ['*']): Collection
    {
        return $this->model->select($columns)->where($field, $value)->get();
    }

    /**
     * Find first record by field value
     */
    public function findOneBy(string $field, $value, array $columns = ['*']): ?Model
    {
        return $this->model->select($columns)->where($field, $value)->first();
    }

    /**
     * Create a new record
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * Update a record
     */
    public function update(int $id, array $data): bool
    {
        $record = $this->findOrFail($id);
        return $record->update($data);
    }

    /**
     * Delete a record
     */
    public function delete(int $id): bool
    {
        $record = $this->findOrFail($id);
        return $record->delete();
    }

    /**
     * Get paginated records
     */
    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        return $this->model->select($columns)->paginate($perPage);
    }

    /**
     * Get records with filters
     */
    public function getFiltered(array $filters, array $columns = ['*']): Collection
    {
        $query = $this->model->select($columns);
        
        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * Get paginated records with filters
     */
    public function getPaginatedFiltered(array $filters, int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        $query = $this->model->select($columns);
        
        return $this->applyFilters($query, $filters)->paginate($perPage);
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $this->applyFilter($query, $field, $value);
        }

        return $query;
    }

    /**
     * Apply individual filter to query
     */
    protected function applyFilter(Builder $query, string $field, $value): void
    {
        switch ($field) {
            case 'search':
                $this->applySearchFilter($query, $value);
                break;
            case 'date_from':
                $query->whereDate('created_at', '>=', $value);
                break;
            case 'date_to':
                $query->whereDate('created_at', '<=', $value);
                break;
            case 'status':
                $query->where('status', $value);
                break;
            default:
                if (is_array($value)) {
                    $query->whereIn($field, $value);
                } else {
                    $query->where($field, $value);
                }
                break;
        }
    }

    /**
     * Apply search filter - override in child classes
     */
    protected function applySearchFilter(Builder $query, string $search): void
    {
        // Default implementation - override in child classes
        $query->where('name', 'like', "%{$search}%");
    }

    /**
     * Get records with relationships
     */
    public function with(array $relations): static
    {
        $this->model = $this->model->with($relations);
        return $this;
    }

    /**
     * Order records
     */
    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->model = $this->model->orderBy($column, $direction);
        return $this;
    }

    /**
     * Limit records
     */
    public function limit(int $limit): static
    {
        $this->model = $this->model->limit($limit);
        return $this;
    }

    /**
     * Get count of records
     */
    public function count(): int
    {
        return $this->model->count();
    }

    /**
     * Check if record exists
     */
    public function exists(int $id): bool
    {
        return $this->model->where('id', $id)->exists();
    }

    /**
     * Get first record or create new one
     */
    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        return $this->model->firstOrCreate($attributes, $values);
    }

    /**
     * Update or create record
     */
    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        return $this->model->updateOrCreate($attributes, $values);
    }

    /**
     * Bulk insert records
     */
    public function bulkInsert(array $data): bool
    {
        return $this->model->insert($data);
    }

    /**
     * Get fresh model instance
     */
    protected function getFreshModel(): Model
    {
        return $this->model->newInstance();
    }

    /**
     * Log repository operation
     */
    protected function logOperation(string $operation, array $context = []): void
    {
        Log::info("[{$this->getRepositoryName()}] {$operation}", $context);
    }

    /**
     * Get repository name for logging
     */
    protected function getRepositoryName(): string
    {
        return class_basename(static::class);
    }

    /**
     * Handle repository exceptions
     */
    protected function handleException(\Exception $e, string $operation): void
    {
        Log::error("[{$this->getRepositoryName()}] Error in {$operation}: {$e->getMessage()}", [
            'exception' => $e,
            'operation' => $operation
        ]);
        
        throw $e;
    }
}