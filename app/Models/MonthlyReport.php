<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class MonthlyReport extends Model
{
    protected $fillable = ['period', 'stats', 'narrative', 'source', 'generated_at'];

    protected function casts(): array
    {
        return ['stats' => 'array', 'generated_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'period';
    }

    public function label(): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->period)->locale('id')->translatedFormat('F Y');
    }
}
