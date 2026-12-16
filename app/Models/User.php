<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\ReadOnlyTdhModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A person = a row in the shared tdh_user.users table (read-only).
 *
 * - role: tdh_user.user_priv.level for syscode "dms". No row, or an
 *   unrecognised level, means null: the person cannot use DMS.
 * - is_active: status === '1'.
 *
 * Remember-me is disabled (getRememberTokenName() returns ''): remember_token
 * is shared with other hospital systems and must never be rotated from here.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, ReadOnlyTdhModel;

    /** Columns DMS reads. Never loads signature, picture, api_token or security_pin. */
    private const COLUMNS = [
        'id', 'fname', 'mname', 'lname', 'suffix', 'title', 'username', 'password',
        'designation', 'other_designation', 'section', 'status',
    ];

    protected $table = 'users';

    protected $with = ['privilege', 'designationRecord'];

    protected $casts = [
        'designation' => 'integer',
        'section' => 'integer',
    ];

    protected $appends = ['name', 'role', 'designation_title'];

    /** Whitelist: tdh rows carry password hashes, tokens, PINs and signatures. */
    protected $visible = ['id', 'name', 'role', 'designation_title'];

    protected static function booted(): void
    {
        static::addGlobalScope('tdhColumns', function (Builder $query) {
            if ($query->getQuery()->columns === null) {
                $query->select($query->getModel()->qualifyColumns(self::COLUMNS));
            }
        });
    }

    public function privilege(): HasOne
    {
        return $this->hasOne(UserPrivilege::class, 'user_id')->forThisSystem()->oldest('id');
    }

    public function designationRecord(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation');
    }

    public function sectionRecord(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section');
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')->latest();
    }

    /**
     * tdh_user name columns hold junk ('-', '.', 'N/A', leading spaces), and
     * `title` holds either an honorific ('Dr.') or post-nominals ('MD, FPSGS').
     * Honorifics prefix the name; anything else is appended after a comma.
     */
    public function getNameAttribute(): string
    {
        $title = self::namePart($this->title);
        $mname = self::namePart($this->mname);
        $middleInitial = $mname !== null && preg_match('/\p{L}/u', $mname, $letter) ? mb_strtoupper($letter[0]) . '.' : null;
        $honorific = $title !== null && preg_match('/^(Dr|Engr|Atty|Arch|Mr|Mrs|Ms|Prof|Rev|Hon)\.?$/i', $title);

        $name = collect([
            $honorific ? $title : null,
            self::namePart($this->fname),
            $middleInitial,
            self::namePart($this->lname),
            self::namePart($this->suffix),
        ])->filter()->implode(' ');

        return $title !== null && ! $honorific ? "{$name}, {$title}" : $name;
    }

    /** A trimmed name part, or null when it is empty, punctuation only, or a N/A-style placeholder. */
    private static function namePart(?string $part): ?string
    {
        $part = trim((string) $part);

        if ($part === '' || preg_match('/^[\p{P}\s]+$/u', $part) || in_array(strtolower($part), ['n/a', 'na', 'none'], true)) {
            return null;
        }

        return $part;
    }

    public function getRoleAttribute(): ?Role
    {
        return Role::tryFrom(strtolower(trim((string) $this->privilege?->level)));
    }

    public function getIsActiveAttribute(): bool
    {
        return (string) ($this->attributes['status'] ?? '') === '1';
    }

    public function getDesignationTitleAttribute(): ?string
    {
        return $this->designationRecord?->description ?: ($this->other_designation ?: null);
    }

    public function getRememberTokenName()
    {
        return '';
    }
}
