<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\SpkProof;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Upload bukti (foto / TTD) untuk satu event SPK.
 * File disimpan di disk 'local' (storage/app/private) di:
 *   spk-proofs/{spk_code}/{event_id}/{ulid}.{ext}
 * Lalu sebuah row INSERT di drv_tr_spk_proof.
 */
class StoreSpkProofService
{
    public const TYPE_PHOTO     = SpkProof::TYPE_PHOTO;
    public const TYPE_SIGNATURE = SpkProof::TYPE_SIGNATURE;

    private const MAX_BYTES = 8 * 1024 * 1024; // 8 MB

    /**
     * @param  array{type:string, actor_loginname?:?string}  $data
     */
    public function execute(Spk $spk, SpkEvent $event, UploadedFile $file, array $data): SpkProof
    {
        if ((string) $event->drv_spk_code !== (string) $spk->drv_spk_code) {
            throw ValidationException::withMessages([
                'event_id' => 'Event tidak termasuk dalam SPK ini.',
            ])->status(422);
        }

        $type = (string) ($data['type'] ?? '');
        if (! in_array($type, [self::TYPE_PHOTO, self::TYPE_SIGNATURE], true)) {
            throw ValidationException::withMessages([
                'type' => 'Tipe bukti harus "photo" atau "signature".',
            ])->status(422);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => 'File tidak valid.',
            ])->status(422);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file maksimal 8 MB.',
            ])->status(422);
        }

        $mime = (string) $file->getMimeType();
        if (! Str::startsWith($mime, ['image/', 'application/octet-stream'])) {
            throw ValidationException::withMessages([
                'file' => "MIME '{$mime}' tidak diizinkan. Hanya image/*.",
            ])->status(422);
        }

        $ext       = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $ulid      = (string) Str::ulid();
        $directory = "spk-proofs/{$spk->drv_spk_code}/{$event->id}";
        $filename  = "{$ulid}.{$ext}";

        $storedPath = $file->storeAs($directory, $filename, 'local');
        if (! $storedPath) {
            throw ValidationException::withMessages([
                'file' => 'Gagal menyimpan file.',
            ])->status(500);
        }

        $absolute = Storage::disk('local')->path($storedPath);
        $hash     = @hash_file('sha256', $absolute) ?: null;
        $actor    = (string) ($data['actor_loginname'] ?? 'driver');

        return DB::transaction(function () use ($spk, $event, $type, $storedPath, $mime, $file, $hash, $actor) {
            return SpkProof::create([
                'drv_spk_code'     => $spk->drv_spk_code,
                'drv_event_id'     => $event->id,
                'drv_type'         => $type,
                'drv_file_path'    => $storedPath,
                'drv_mime'         => $mime,
                'drv_size_bytes'   => $file->getSize(),
                'drv_hash_sha256'  => $hash,
                'rec_areacode'     => (string) $spk->rec_areacode,
                'rec_comcode'      => (string) $spk->rec_comcode,
                'rec_usercreated'  => $actor,
            ]);
        });
    }
}
