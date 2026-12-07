<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostingAccount extends Model
{
    protected $fillable = [
        'hosting_order_id',
        'server_id',
        'username',
        'password',
        'domain',
        'status',
        'started_at',
        'expires_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function hostingOrder(): BelongsTo
    {
        return $this->belongsTo(HostingOrder::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function domains(): HasMany
{
    return $this->hasMany(Domain::class);
}

public function databases(): HasMany
{
    return $this->hasMany(HostingDatabase::class);
}

public function supportTickets(): HasMany
{
    return $this->hasMany(SupportTicket::class);
} 
}