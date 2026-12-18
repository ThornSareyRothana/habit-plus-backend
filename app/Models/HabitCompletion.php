<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['completed_on'])]
class HabitCompletion extends Model
{
    use HasFactory;

    public $timestamps = false;
}
