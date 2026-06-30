<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkProof extends Model
{
    protected $table = 'drv_tr_spk_proof';

    const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = null;

    public const TYPE_PHOTO     = 'photo';
    public const TYPE_SIGNATURE = 'signature';

    protected $fillable = [
        'drv_spk_code', 'drv_event_id',
        'drv_type', 'drv_file_path', 'drv_mime', 'drv_size_bytes', 'drv_hash_sha256',
        'rec_areacode', 'rec_comcode', 'rec_usercreated',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(SpkEvent::class, 'drv_event_id');
    }
}
