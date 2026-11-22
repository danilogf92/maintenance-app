<?php

namespace App\Modules\DataManagement\Configuration;

class ContractIssues
{
    public static function message(string $code): string
    {
        return match ($code) {
            'contract_identity_invalid' => 'Falta un número o nombre de contrato válido. No se inventaron valores.',
            'contract_number_conflict' => 'El número o código ya existe. No se fusionaron contratos por nombre o número.',
            'source_conflict' => 'El origen cambió o falta el registro vinculado. Se conserva la información local.',
            'contract_review_required' => 'Contrato importado inactivo. Revisa sus condiciones y actívalo antes de definir coberturas.',
            'contract_client_pending' => 'No hay un cliente único resuelto. Revisa su referencia de origen y selecciona el cliente en Contratos.',
            'contract_source_conflict' => 'La fuente del contrato tiene un conflicto. No se propaga su asociación al equipo.',
            'contract_reference_pending' => 'No se encontró un contrato único importado para esta asociación.',
            'equipment_reference_pending' => 'No se encontró un equipo único importado para esta asociación.',
            'contract_equipment_client_conflict' => 'El cliente actual del equipo difiere del contrato. Revisa la relación antes de definir cobertura.',
            'coverage_months_required' => 'La asociación no trae vigencia por equipo. Confirma inicio y fin en Contratos → Equipos y cumplimiento.',
            default => 'Revisa el registro y sus referencias de origen.',
        };
    }
}
