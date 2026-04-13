<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Lunar\Base\Traits\LogsActivity;

class LegacyDocument extends Model
{
    use LogsActivity;

    protected $table = 'legacy_documents';

    protected $fillable = [
        'key',
        'title',
        'content_html',
    ];
}
