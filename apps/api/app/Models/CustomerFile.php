<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file kept with a customer, on the same private disk as task files, at
 * customers/{customer}/{uuid}.{ext}. The same types and sizes are allowed.
 */
class CustomerFile extends Model
{
    public const MAX_PER_CUSTOMER = 20;

    protected $fillable = ['customer_id', 'user_id', 'disk', 'path', 'name', 'mime', 'size'];

    protected static function booted(): void
    {
        static::deleted(function (CustomerFile $file) {
            Storage::disk($file->disk)->delete($file->path);
        });
    }

    public static function folderFor(Customer $customer): string
    {
        return "customers/{$customer->id}";
    }

    public function isImage(): bool
    {
        return in_array($this->mime, TaskAttachment::INLINE_MIMES, true);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
