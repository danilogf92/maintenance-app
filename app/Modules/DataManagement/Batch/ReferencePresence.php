<?php

namespace App\Modules\DataManagement\Batch;

class ReferencePresence
{
    public function issues(array $row, string $root): array
    {
        $issues = []; $base = realpath($root);
        $walk = function (array $value) use (&$walk, &$issues, $base) {
            if (isset($value['path'], $value['sha256']) && is_string($value['path'])) {
                $file = $base ? realpath($base.'/'.$value['path']) : false;
                if (!$file || !str_starts_with($file, $base.DIRECTORY_SEPARATOR) || !is_file($file)) {
                    $issues[] = ['severity' => 'warning', 'code' => 'file_missing_or_invalid',
                        'message' => 'Adjunto no disponible en el origen: '.basename($value['path'])];
                }
            }
            foreach ($value as $child) { if (is_array($child)) { $walk($child); } }
        };
        $walk($row); return $issues;
    }
}
