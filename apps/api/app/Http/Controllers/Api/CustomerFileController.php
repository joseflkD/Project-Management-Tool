<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\HandlesFiles;
use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerFileResource;
use App\Models\Customer;
use App\Models\CustomerFile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files on a customer. Whoever can edit customers can add and remove them.
 */
class CustomerFileController extends Controller
{
    use HandlesFiles;

    public function store(Request $request, Customer $customer): CustomerFileResource
    {
        Gate::authorize('update', $customer);

        $upload = $this->validFile($request);
        if ($customer->files()->count() >= CustomerFile::MAX_PER_CUSTOMER) {
            throw ValidationException::withMessages(['file' => 'A customer can have up to '.CustomerFile::MAX_PER_CUSTOMER.' files.']);
        }

        $file = $customer->files()->create([
            'user_id' => $request->user()->id,
            ...$this->storeFile($upload, CustomerFile::folderFor($customer)),
        ]);

        return new CustomerFileResource($file->load('user'));
    }

    public function destroy(CustomerFile $file): Response
    {
        Gate::authorize('update', $file->customer);

        $file->delete();

        return response()->noContent();
    }

    public function show(Request $request, CustomerFile $file): StreamedResponse
    {
        return $this->sendFile($request, $file);
    }
}
