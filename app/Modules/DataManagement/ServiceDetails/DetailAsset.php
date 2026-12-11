<?php

namespace App\Modules\DataManagement\ServiceDetails;

use Illuminate\Support\Facades\{DB, Storage};
use Symfony\Component\Process\Process;

class DetailAsset
{
    public function execute(int $importId, string $kind, array $reference, string $root, int $actor, string $sourceId): array
    {
        $sha = $reference['sha256'] ?? ''; $relative = $reference['path'] ?? '';
        if (!is_string($sha) || !preg_match('/^[a-f0-9]{64}$/D', $sha) || !is_string($relative)
            || !preg_match('~^files/[^/\\\\]+/[^/\\\\]+/[^/\\\\]+$~D', $relative) || str_contains($relative, '..')) {
            return ['status' => 'invalid', 'preview' => null, 'issue' => 'file_reference_invalid'];
        }
        $parts = explode('/', $relative);
        $allowedFields = match ($kind) { 'activity_photo' => ['activity_photo','value_2'],
            'issue_photo' => ['issue_photo','value_4'], 'image' => ['image','value_11'], 'signature' => ['signature'], default => [] };
        if (($parts[2] ?? '') !== $sourceId || !in_array($parts[1] ?? '', $allowedFields, true)) {
            return ['status' => 'invalid', 'preview' => null, 'issue' => 'file_reference_invalid'];
        }
        $key = ['service_detail_import_id' => $importId, 'kind' => $kind, 'sha256' => $sha];
        $existing = DB::table('service_detail_files')->where($key)->first(); $disk = Storage::disk('local');
        if ($existing && $existing->status === 'ready' && $existing->path && $disk->exists($existing->path)
            && $disk->size($existing->path) === (int) $existing->bytes && hash_file('sha256', $disk->path($existing->path)) === $sha) {
            $preview = $existing->preview_path;
            if (!$preview || !$disk->exists($preview)) {
                $preview = $this->preview($existing->path, $importId, $sha, $actor);
                DB::table('service_detail_files')->where('id', $existing->id)->update(['preview_path' => $preview, 'updated_at' => now()]);
            }
            return ['status' => 'ready', 'preview' => $preview, 'issue' => $preview ? null : 'photo_preview_pending'];
        }
        $base = realpath($root); $source = $base ? realpath($base.'/'.$relative) : false;
        $status = 'missing'; $path = null; $preview = null; $mime = null; $bytes = null; $issue = null;
        if ($source && str_starts_with($source, $base.DIRECTORY_SEPARATOR) && is_file($source) && filesize($source) <= 100 * 1024 * 1024) {
            $path = 'service-details/'.$importId.'/'.$kind.'/'.$sha;
            $disk->makeDirectory(dirname($path)); $temporary = $disk->path($path.'.part');
            $input = fopen($source, 'rb'); $output = fopen($temporary, 'wb'); $hash = hash_init('sha256'); $copied = 0;
            try {
                while (!feof($input)) {
                    $chunk = fread($input, 1024 * 1024);
                    if ($chunk === false || fwrite($output, $chunk) !== strlen($chunk)) { throw new \RuntimeException('No se pudo copiar el adjunto.'); }
                    $copied += strlen($chunk);
                    if ($copied > 100 * 1024 * 1024) { throw new \RuntimeException('El adjunto supera 100 MiB.'); }
                    hash_update($hash, $chunk);
                }
            } finally { fclose($input); fclose($output); }
            if (hash_final($hash) !== $sha) { unlink($temporary); $status = 'invalid'; $path = null; }
            else {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
                if (!in_array($mime, ['image/png','image/jpeg','image/webp'], true)) {
                    unlink($temporary); $status = 'invalid'; $path = null;
                } else {
                    if (!rename($temporary, $disk->path($path))) { throw new \RuntimeException('No se pudo guardar el adjunto.'); }
                    $status = 'ready'; $bytes = filesize($disk->path($path));
                    $preview = $this->preview($path, $importId, $sha, $actor);
                    if (!$preview) { $issue = 'photo_preview_pending'; }
                }
            }
        }
        if ($status !== 'ready') { $issue = 'file_missing_or_invalid'; }
        $values = ['name' => basename((string) ($reference['name'] ?? $relative)), 'path' => $path,
            'preview_path' => $preview, 'mime' => $mime, 'status' => $status, 'bytes' => $bytes, 'updated_at' => now()];
        if ($existing) { DB::table('service_detail_files')->where('id', $existing->id)->update($values); }
        else { DB::table('service_detail_files')->insert($key + $values + ['created_at' => now()]); }
        return compact('status', 'preview', 'issue');
    }
    private function preview(string $path, int $importId, string $sha, int $actor): ?string
    {
        $disk = Storage::disk('local'); $preview = 'service-photos/'.$actor.'/NX-'.$importId.'-'.$sha.'.jpg';
        $disk->makeDirectory(dirname($preview));
        $process = new Process(['python3', base_path('scripts/service-photo-preview.py'), $disk->path($path), $disk->path($preview)]);
        $process->setTimeout(45);
        try { $process->run(); } catch (\Throwable) { return null; }
        return $process->isSuccessful() && $disk->exists($preview) ? $preview : null;
    }
}
