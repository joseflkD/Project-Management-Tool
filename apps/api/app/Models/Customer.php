<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A customer the company has acquired. Only the client's name is needed to
 * add one; the rest can be filled in later. Who gets to see customers is on
 * the user (User::customerAccess).
 */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'client_name', 'company_name', 'product', 'line_of_business', 'address', 'tin',
        'contact_person', 'contact_number', 'contact_email', 'acquired_on', 'bcs_expires_on',
    ];

    protected static function booted(): void
    {
        // The database removes the file rows; this removes the files.
        static::deleted(function (Customer $customer) {
            Storage::disk(TaskAttachment::DISK)->deleteDirectory(CustomerFile::folderFor($customer));
        });
    }

    protected function casts(): array
    {
        return [
            'acquired_on' => 'date',
            'bcs_expires_on' => 'date',
        ];
    }

    /**
     * @return HasMany<CustomerFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(CustomerFile::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
