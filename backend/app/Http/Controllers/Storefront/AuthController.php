<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ShopDock\SyncCustomerGroups;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Lunar\Models\Customer;
use Lunar\Models\CustomerGroup;

class AuthController extends Controller
{
    public function register(Request $request, SyncCustomerGroups $syncCustomerGroups): JsonResponse
    {
        $syncCustomerGroups->handle();

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => __('shopdock.auth.messages.validation_failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $customer = Customer::query()->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'meta' => [
                    'phone' => $data['phone'] ?? null,
                ],
            ]);

            $user->customers()->attach($customer);

            if ($registeredGroup = CustomerGroup::query()->firstWhere('handle', 'registered')) {
                $customer->customerGroups()->syncWithoutDetaching([$registeredGroup->id]);
            }

            return $user->fresh();
        });

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();
        $this->ensureCustomerForUser($user);

        return response()->json([
            'data' => $this->payload($user),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ], 201);
    }

    public function login(Request $request, SyncCustomerGroups $syncCustomerGroups): JsonResponse
    {
        $syncCustomerGroups->handle();

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => __('shopdock.auth.messages.validation_failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $credentials = $validator->validated();

        if (! Auth::guard('web')->attempt($credentials, true)) {
            return response()->json([
                'message' => __('shopdock.auth.messages.invalid_credentials'),
            ], 422);
        }

        $request->session()->regenerate();

        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();
        $this->ensureCustomerForUser($user);

        return response()->json([
            'data' => $this->payload($user),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::guard('web')->user();

        if (! $user) {
            return response()->json([
                'data' => null,
            ]);
        }

        return response()->json([
            'data' => $this->payload($user),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => __('shopdock.auth.messages.logout_success'),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ]);
    }

    public function csrf(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'csrf_token' => $request->session()->token(),
                'authenticated' => Auth::guard('web')->check(),
            ],
        ]);
    }

    protected function payload(User $user): array
    {
        $user->loadMissing('customers.customerGroups');

        $customer = $user->latestCustomer();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'customer' => $customer ? [
                'id' => $customer->id,
                'first_name' => $customer->first_name,
                'last_name' => $customer->last_name,
                'company_name' => $customer->company_name,
                'phone' => data_get($customer->meta, 'phone'),
                'groups' => $customer->customerGroups
                    ->map(fn (CustomerGroup $group): array => [
                        'id' => $group->id,
                        'handle' => $group->handle,
                        'name' => $group->name,
                        'default' => (bool) $group->default,
                    ])
                    ->values()
                    ->all(),
            ] : null,
        ];
    }

    protected function ensureCustomerForUser(User $user): void
    {
        if ($user->latestCustomer()) {
            return;
        }

        DB::transaction(function () use ($user): void {
            $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
            $firstName = $nameParts[0] ?? 'Zakaznik';
            $lastName = count($nameParts) > 1
                ? trim(implode(' ', array_slice($nameParts, 1)))
                : $firstName;

            $customer = Customer::query()->create([
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);

            $user->customers()->syncWithoutDetaching([$customer->id]);

            if ($registeredGroup = CustomerGroup::query()->firstWhere('handle', 'registered')) {
                $customer->customerGroups()->syncWithoutDetaching([$registeredGroup->id]);
            }
        });

        $user->refresh();
    }
}
