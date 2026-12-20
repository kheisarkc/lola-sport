<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isi file bukti bayar QRIS (base64). Dipisah dari tabel payments supaya
 * daftar pembayaran tidak ikut memuat isi file.
 *
 * @property int $id
 * @property int $payment_id
 * @property string $mime
 * @property string $content
 * @property-read Payment $payment
 */
class PaymentProof extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['content'];

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function bytes(): string
    {
        return (string) base64_decode($this->content, true);
    }
}
