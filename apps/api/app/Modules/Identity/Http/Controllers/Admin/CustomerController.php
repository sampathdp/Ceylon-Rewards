<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Modules\Identity\Actions\CreateCustomer;
use App\Modules\Identity\Http\Requests\CreateCustomerRequest;
use App\Modules\Identity\Http\Requests\ListCustomersRequest;
use App\Modules\Identity\Http\Resources\AdminCustomerResource;
use App\Modules\Identity\Models\User;
use App\Shared\Database\Search;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class CustomerController
{
    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $query = User::query()->customers()->with('customerProfile');

        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($term = $request->search()) !== null) {
            // Emails are stored lowercase and uniquely indexed: a prefix match is an index range scan.
            Search::prefix($query, ['email'], mb_strtolower($term));
        }

        foreach ($request->sorts() as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        return AdminCustomerResource::collection(
            $query->orderByDesc('created_at')->orderBy('id')->paginate($request->perPage())->withQueryString(),
        );
    }

    public function show(User $customer): AdminCustomerResource
    {
        Gate::authorize('viewCustomer', $customer);

        return new AdminCustomerResource($customer->load([
            'customerProfile.organization',
            'customerProfile.district:id,name,slug',
            'customerProfile.photo',
            'customerProfile.verificationPhoto',
            'customerProfile.memberships' => static fn ($q) => $q->orderByDesc('id'),
            'customerProfile.memberships.plan:id,public_id,name',
            'customerProfile.memberships.cards:id,membership_id,card_number,kind,status',
        ]));
    }

    public function store(CreateCustomerRequest $request, CreateCustomer $create): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{first_name: string, last_name: string, email: string, phone: string, password: string, marketing_opt_in?: bool, district?: string|null} $data */
        $data = $request->safe()->except(['photo', 'terms_accepted', 'organization']);

        $customer = $create($actor, $data, $request->file('photo'), $request->organization());

        return (new AdminCustomerResource($customer->load('customerProfile.organization')))->response()->setStatusCode(201);
    }
}
