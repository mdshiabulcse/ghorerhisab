<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'relation_type_id',
        'name',
        'phone',
        'note',
        'linked_user_id',
        'connection_id',
    ];

    public function relationType(): BelongsTo
    {
        return $this->belongsTo(RelationType::class)->withoutGlobalScopes();
    }

    /** The other person's real app account — their User.name is never edited from here. */
    public function linkedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_user_id');
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isLinked(): bool
    {
        return $this->linked_user_id !== null;
    }

    /** "স্ত্রী (নাসরিন)" => "স্ত্রী" — used in transaction titles and chips. */
    protected function shortName(): Attribute
    {
        return Attribute::get(fn () => trim(preg_replace('/\s*\(.*\)\s*$/u', '', $this->name)) ?: $this->name);
    }
}
