<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Administrator extends Authenticatable
{
    use HasFactory,Notifiable;

    protected function casts(): array
    {
        return ['preferences' => 'array', 'owner' => 'boolean', 'password' => 'hashed'];
    }

    public function timezone(): string
    {
        return $this->preferences['timezone'] ?? 'Asia/Phnom_Penh';
    }
}
