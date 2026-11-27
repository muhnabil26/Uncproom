<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $fillable = ['date', 'name', 'description'];

    protected function casts(): array
    {
        return [];
    }

    public function scopeByDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }
}
