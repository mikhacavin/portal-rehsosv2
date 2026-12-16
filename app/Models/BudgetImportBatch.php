<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'work_unit_id', 'work_unit_code', 'created_by', 'year', 'kind', 'effective_date',
    'basis', 'active_slot', 'label', 'reference', 'reason', 'status', 'filename', 'storage_path', 'checksum',
    'row_count', 'warnings', 'allocation_batch_id', 'published_at',
])]
class BudgetImportBatch extends Model
{
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'submitted' => 'Menunggu Validasi',
        'published' => 'Dipublikasikan',
        'rejected' => 'Perlu Perbaikan',
        'archived' => 'Dihapus dari data aktif',
    ];

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status];
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'effective_date' => 'immutable_date',
            'published_at' => 'immutable_datetime',
            'warnings' => 'array',
        ];
    }

    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
