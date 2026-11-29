<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Invitación a la cartera con permiso (docs/funcionalidades/cartera-con-permiso.md). */
class CarteraInvitacion extends Model
{
    protected $table = 'cartera_invitaciones';

    protected $fillable = ['token', 'form_submission_id', 'client_id', 'user_id', 'email', 'phone', 'canal', 'email_status', 'confirmed_at', 'declined_at', 'data'];

    protected $casts = ['data' => 'array', 'confirmed_at' => 'datetime', 'declined_at' => 'datetime'];

    public function lead(): BelongsTo { return $this->belongsTo(FormSubmission::class, 'form_submission_id'); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function nombre(): string
    {
        $n = trim((string) ($this->client?->name ?? $this->lead?->full_name));

        return $n === '' ? '' : mb_convert_case(mb_strtolower(explode(' ', $n)[0]), MB_CASE_TITLE);
    }
}
