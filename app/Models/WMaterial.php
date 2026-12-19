<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WMaterial extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'w_material';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(function (self $material): void {
            if ($material->mId !== null && trim((string) $material->mId) !== '') {
                return;
            }

            $materialId = $material->getKey();
            $baseId = sprintf('MAT-%05d', $materialId);
            $generatedId = $baseId;
            $suffix = 1;

            while (static::withTrashed()
                ->where('mId', $generatedId)
                ->where('id', '<>', $materialId)
                ->exists()) {
                $generatedId = $baseId . '-' . $suffix++;
            }

            $material->forceFill(['mId' => $generatedId]);
        });

        static::created(function (self $material): void {
            if ($material->mId !== null && trim((string) $material->mId) !== '') {
                return;
            }

            $materialId = $material->getKey();
            $baseId = sprintf('MAT-%05d', $materialId);
            $generatedId = $baseId;
            $suffix = 1;

            while (static::withTrashed()
                ->where('mId', $generatedId)
                ->where('id', '<>', $materialId)
                ->exists()) {
                $generatedId = $baseId . '-' . $suffix++;
            }

            $material->forceFill(['mId' => $generatedId])->saveQuietly();
        });
    }
}
