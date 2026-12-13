<?php

// app/Http/Resources/V1/MeResource.php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;

class MeResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'email' => $this->email,
            'role' => $this->role->value,
            'is_admin' => $this->is_admin,
            'email_verified' => $this->hasVerifiedEmail(),
            'created_at' => $this->created_at->toIso8601String(),
        ]);
    }
}
