<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantNotification extends Model {
    protected $guarded = ['id'];

    protected $hidden = ['recipient', 'payload'];

    protected function casts(): array {
        return [
            'recipient' => 'encrypted',
            'payload' => 'encrypted:array',
            'attempts' => 'integer',
            'last_dispatched_at' => 'datetime',
            'attempted_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo {
        return $this->belongsTo(Ticket::class);
    }

    public function getStatusLabelAttribute(): string {
        return match ($this->status) {
            'queued' => 'Menunggu antrean',
            'sending' => 'Sedang dikirim',
            'provider_accepted' => 'Diterima Fonnte',
            'smtp_accepted' => 'Diterima SMTP',
            'failed' => 'Gagal — dapat dicoba ulang',
            'unknown' => 'Perlu cek penyedia',
            'superseded' => 'Tidak berlaku (hasil terbaru berubah)',
            'manual' => 'Dialihkan ke WhatsApp manual',
            default => 'Belum diaktifkan',
        };
    }
}
