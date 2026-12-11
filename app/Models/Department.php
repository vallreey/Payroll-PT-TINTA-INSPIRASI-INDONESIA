<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabel SDD: tbl_departemen */
class Department extends Model
{
    use HasFactory;

    protected $table = 'tbl_departemen';

    protected $primaryKey = 'id_departemen';

    protected $fillable = [
        'nama_departemen',
        'deskripsi',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'id_departemen', 'id_departemen');
    }

    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'tbl_departemen_supervisor', 'id_departemen', 'id_karyawan')
            ->withTimestamps();
    }
}
