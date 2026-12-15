<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    public const TRIGGER_MANUAL = 'manual';
    public const TRIGGER_AUTO = 'auto_schedule';

    protected $fillable = [
        'reference_date',
        'trigger_type',
        'execution_id',
        'closed_by',
        'tables_served_count',
        'tabs_closed_count',
        'orders_count',
        'total_revenue',
        'summary_payload',
        'pdf_base64',
        'pdf_filename',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'reference_date' => 'date',
            'closed_by' => 'integer',
            'tables_served_count' => 'integer',
            'tabs_closed_count' => 'integer',
            'orders_count' => 'integer',
            'total_revenue' => 'decimal:2',
            'summary_payload' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function decodedPdf(): string
    {
        return base64_decode($this->pdf_base64) ?: '';
    }
}
