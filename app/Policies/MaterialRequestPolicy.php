<?php

namespace App\Policies;

use App\Enums\RequestStatus as Status;
use App\Models\MaterialRequest;
use App\Models\User;

class MaterialRequestPolicy
{
    public function view(User $user, MaterialRequest $request): bool
    {
        if ($user->role === 'BRANCH_USER') {
            return $user->branch_id !== null && (int) $user->branch_id === (int) $request->branch_id;
        }

        return $this->manage($user) && $request->status !== Status::DRAFT->value;
    }

    public function create(User $user): bool
    {
        return $user->role === 'BRANCH_USER' && $user->branch_id !== null;
    }

    public function update(User $user, MaterialRequest $request): bool
    {
        return $this->create($user) && $this->view($user, $request);
    }

    public function manage(User $user): bool
    {
        return in_array($user->role, ['HR_ADMIN', 'SUPER_ADMIN'], true);
    }
}
