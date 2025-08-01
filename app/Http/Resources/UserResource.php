<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phone,
            'stripe_customer_id' => $this->stripe_customer_id,
            'roles' => $this->getRoleNames(),
            'user_types' => new UserTypeResource($this->user_types),
            'subscriptions' => $this->transformSubscriptions($this->subscriptions), // Corrected key and method
            'suspended_at' => $this->suspended_at,
            'created_at' => $this->created_at,
        ];
    }

    private function transformSubscriptions($subscriptions) // Corrected method name
    {
        if (!$subscriptions) {
            return [];
        }

        return $subscriptions->map(function ($subscription) {
            return [
                'id' => $subscription->id,
                'name' => $subscription->name,
                // Add other subscription fields if needed
            ];
        })->unique('id')->values();
    }
}