<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The customers the company has acquired, A–Z.
 */
class CustomerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        return CustomerResource::collection(
            Customer::withCount('files')->orderByRaw('lower(client_name)')->orderBy('id')->get()
        );
    }

    public function store(Request $request): CustomerResource
    {
        Gate::authorize('create', Customer::class);

        $customer = new Customer($this->validated($request));
        $customer->created_by = $request->user()->id;
        $customer->save();

        return $this->present($customer);
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return $this->present($customer);
    }

    public function update(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('update', $customer);

        $customer->update($this->validated($request, 'sometimes'));

        return $this->present($customer);
    }

    public function destroy(Customer $customer): Response
    {
        Gate::authorize('delete', $customer);

        $customer->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, string|null>
     */
    private function validated(Request $request, string $name = 'bail'): array
    {
        $text = ['sometimes', 'nullable', 'string', 'max:255'];

        return $request->validate([
            'client_name' => [$name, 'required', 'string', 'max:255'],
            'company_name' => $text,
            'product' => $text,
            'line_of_business' => $text,
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'tin' => ['sometimes', 'nullable', 'string', 'max:50'],
            'contact_person' => $text,
            'contact_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'acquired_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'bcs_expires_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ], [
            'client_name.required' => "Enter the client's name.",
            'contact_email.email' => "That doesn't look like an email address.",
            '*.date_format' => 'Enter a full date.',
            '*.max' => 'This can be up to :max characters.',
        ]);
    }

    private function present(Customer $customer): CustomerResource
    {
        return new CustomerResource($customer->load(['files.user', 'creator']));
    }
}
