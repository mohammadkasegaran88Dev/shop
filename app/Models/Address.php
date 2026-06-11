<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{

    protected $fillable = [
        'user_id',
        'title',
        'province',
        'city',
        'address',
        'postal_code',
        'recipient_name',
        'recipient_phone',
        'is_default',
    ];

    protected $casts = ['is_default' => 'boolean'];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
