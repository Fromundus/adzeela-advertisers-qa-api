<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSubscriptionResource extends JsonResource{

    public function toArray(Request $request): array{
        return [
            'subscription' => new SubscriptionResource($this->subscription),
        ];
    }

}
