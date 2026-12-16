<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequest extends Model
{
    use HasFactory;

    /** Only what a doctor types. Status, people and timestamps are set by services. */
    protected $fillable = [
        'patient_hospital_number', 'patient_last_name', 'patient_first_name', 'patient_middle_name',
        'patient_suffix', 'patient_birthdate', 'document_category_id', 'document_requested', 'purpose', 'remarks',
    ];

    protected $casts = [
        'status' => RequestStatus::class,
        'patient_birthdate' => 'date',
        'received_at' => 'datetime',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /** URLs use the reference number; DocumentRequestPolicy hides the ones a user may not see. */
    public function getRouteKeyName(): string
    {
        return 'reference_number';
    }

    /** "Dela Cruz, Juan S. Jr." */
    public function getPatientNameAttribute(): string
    {
        $middle = trim((string) $this->patient_middle_name);

        return collect([
            "{$this->patient_last_name},",
            $this->patient_first_name,
            $middle !== '' ? mb_strtoupper(mb_substr($middle, 0, 1)) . '.' : null,
            $this->patient_suffix,
        ])->filter()->implode(' ');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RequestDocument::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RequestActivity::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RequestAttachment::class);
    }
}
