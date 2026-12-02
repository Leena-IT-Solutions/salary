<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeTenure extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'doj',
        'doe',
        'pf',
        'uan',
        'esic',
        'exit_reason',
        'rejoin_note',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
