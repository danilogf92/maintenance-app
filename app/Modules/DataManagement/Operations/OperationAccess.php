<?php

namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use App\Modules\DataManagement\Configuration\Permissions;

class OperationAccess
{
    public function authorize(): User
    {
        Permissions::authorize('manage');
        $user = auth()->user();
        abort_unless($user->hasRole('SuperAdmin'), 403);

        return $user;
    }
}
