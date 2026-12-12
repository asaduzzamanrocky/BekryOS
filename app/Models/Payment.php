<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $branch_id
 * @property int $sale_id
 * @property string $method
 * @property string|null $reference
 * @property string $amount
 * @property string $tendered_amount
 * @property string $change_amount
 * @property string $currency_code
 */
class Payment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'branch_id',
        'sale_id',
        'method',
        'reference',
        'sender_number',
        'amount',
        'fee_amount',
        'tendered_amount',
        'change_amount',
        'currency_code',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'tendered_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
