<?php

namespace App\Modules\DataManagement\Seed;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class SeedOrganizations
{
    public function execute(SeedRecords $store): array
    {
        $result = ['clients' => [], 'institutions' => [], 'contacts' => [], 'models' => []];
        foreach ([1 => 'Quito', 2 => 'Guayaquil'] as $number => $city) {
            $client = $store->coded('clients', 'CLI-'.$number, ['name' => 'SEED · Cliente de ejemplo '.$number,
                'city' => $city, 'email' => 'cliente'.$number.'@example.test', 'active' => true]);
            $institution = $store->coded('institutions', 'INS-'.$number, ['name' => 'SEED · Centro médico '.$number,
                'type' => 'clinic', 'city' => $city, 'contact_email' => 'centro'.$number.'@example.test']);
            $contact = $store->coded('contacts', 'CTO-'.$number, ['name' => 'SEED · Contacto '.$number,
                'position' => 'Coordinación técnica', 'email' => 'contacto'.$number.'@example.test', 'active' => true]);
            $store->keep('contact_links', ['contact_id' => $contact, 'client_id' => $client], ['category' => 'technical']);
            $store->keep('contact_links', ['contact_id' => $contact, 'institution_id' => $institution], ['category' => 'technical']);
            $result['clients'][$number] = $client;
            $result['institutions'][$number] = $institution;
            $result['contacts'][$number] = $contact;
        }
        foreach (['Admin', 'Engineer', 'CEO'] as $number => $roleName) {
            $role = Role::findOrCreate($roleName, 'web');
            $user = $store->keep('users', ['email' => 'seed.'.strtolower($roleName).'@example.test'], [
                'name' => 'SEED · '.$roleName, 'institution_id' => $result['institutions'][1],
                'password' => Hash::make(Str::random(64)), 'is_active' => false, 'can_access_admin' => false,
                'job_title' => 'Cuenta de ejemplo inactiva', 'theme_preference' => 'system']);
            if ($store->isNew('users', $user)) { User::findOrFail($user)->assignRole($role); }
        }
        $manufacturer = $store->coded('manufacturers', 'FAB-1', ['name' => 'SEED · Fabricante de ejemplo',
            'name_key' => hash('sha256', 'seed-fabricante-1'), 'country' => 'Ecuador']);
        $brand = $store->coded('brands', 'MAR-1', ['name' => 'SEED · Marca de ejemplo',
            'name_key' => hash('sha256', 'seed-marca-1'), 'manufacturer_id' => $manufacturer]);
        foreach ([1 => 'Monitor', 2 => 'Bomba', 3 => 'Simulador'] as $number => $name) {
            $result['models'][$number] = $store->coded('equipment_models', 'MOD-'.$number, [
                'name' => 'SEED · '.$name, 'name_key' => hash('sha256', 'seed-modelo-'.$number), 'brand_id' => $brand]);
        }
        return $result + ['brand' => $brand];
    }
}
