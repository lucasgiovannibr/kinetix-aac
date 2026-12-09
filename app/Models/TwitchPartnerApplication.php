<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TwitchPartnerApplication extends Model
{
    public const STATUSES = ['pending' => 'Em análise', 'approved' => 'Aprovado', 'rejected' => 'Recusado'];

    protected $guarded = [];
}
