<?php
namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProtectedAccount
{
    public function get(): User
    {
        $path = config('data-management.protected_admin_path');
        if (is_file($path)) {
            $data = json_decode(file_get_contents($path), true);
            $user = is_array($data) ? User::find($data['id'] ?? 0) : null;
            if (!$user || !$user->is_active || !$user->hasRole('SuperAdmin') || $user->email !== ($data['email'] ?? null)) {
                $this->invalid('La cuenta protegida cambió. Revisa su selección antes de operar.');
            }
            return $user;
        }
        $users = User::role('SuperAdmin')->where('is_active', true)->get();
        if ($users->count() !== 1) { $this->invalid('Selecciona una vez la cuenta Danilo SuperAdmin que debe conservarse en Opciones avanzadas.'); }
        return $users->first();
    }

    public function save(int $id): void
    {
        app(OperationAccess::class)->authorize();
        $user = User::role('SuperAdmin')->where('is_active', true)->findOrFail($id);
        $path = config('data-management.protected_admin_path'); app('files')->ensureDirectoryExists(dirname($path));
        app('files')->replace($path, json_encode(['id' => $user->id, 'email' => $user->email], JSON_THROW_ON_ERROR));
    }

    private function invalid(string $message): never { throw ValidationException::withMessages(['protectedAccount' => $message]); }
}
