<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialty extends Model
{
    protected $fillable = ['name', 'description'];
    public $timestamps = false;

    public function users()
    {
        return $this->hasMany(User::class, 'specialty_id');
    }
}
