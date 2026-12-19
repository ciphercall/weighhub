<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WVendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'w_vendor';
    protected $guarded = ['id'];

    protected $fillable = [
        'vId', 'oldvId', 'vName', 'vNamebangla', 'phone', 'address', 'note',
    ];
    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $vendor): void {
            if ($vendor->vId !== null && trim((string) $vendor->vId) !== '') {
                return;
            }

            $vendorId = $vendor->getKey();
            $baseId = sprintf('VND-%05d', $vendorId);
            $generatedId = $baseId;
            $suffix = 1;

            while (static::withTrashed()
                ->where('vId', $generatedId)
                ->where('id', '<>', $vendorId)
                ->exists()) {
                $generatedId = $baseId . '-' . $suffix++;
            }

            $vendor->forceFill(['vId' => $generatedId]);
        });

        static::created(function (self $vendor): void {
            if ($vendor->vId !== null && trim((string) $vendor->vId) !== '') {
                return;
            }

            $vendorId = $vendor->getKey();
            $baseId = sprintf('VND-%05d', $vendorId);
            $generatedId = $baseId;
            $suffix = 1;

            while (static::withTrashed()
                ->where('vId', $generatedId)
                ->where('id', '<>', $vendorId)
                ->exists()) {
                $generatedId = $baseId . '-' . $suffix++;
            }

            $vendor->forceFill(['vId' => $generatedId])->saveQuietly();
        });
    }
}
