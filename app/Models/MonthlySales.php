<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlySales extends Model
{
    protected $fillable = ['month_year', 'total_sales'];
}
