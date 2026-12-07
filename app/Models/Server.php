<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    protected $fillable = [
        'name',
        'hostname',
        'ip_address',
        'operating_system',
        'web_server',
        'status',
        'total_storage',
        'used_storage',
        'description',
    ];

    public function hostingAccounts(): HasMany
    {
        return $this->hasMany(HostingAccount::class);
    }


    public function metrics(): HasMany
    {
        return $this->hasMany(ServerMetric::class);
    }

}