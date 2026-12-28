<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Models\CustomerFile;
use Illuminate\Http\Request;

/**
 * The same shape and signed links as a task's file.
 *
 * @mixin CustomerFile
 */
class CustomerFileResource extends TaskAttachmentResource
{
    protected string $route = 'customer-files.show';

    protected string $parameter = 'file';

    protected function canDelete(Request $request): bool
    {
        return (bool) $request->user()?->can('create', Customer::class); // may edit customers
    }
}
