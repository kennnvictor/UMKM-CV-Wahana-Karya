<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchLog extends Model
{
    protected $fillable = ['query', 'category_filter', 'results_count'];

    protected function casts(): array
    {
        return ['results_count' => 'integer'];
    }
}
