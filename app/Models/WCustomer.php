<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WCustomer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'w_customer';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(function (self $customer): void {
            if ($customer->cId !== null && trim((string) $customer->cId) !== '') {
                return;
            }

            $customer->forceFill([
                'cId' => sprintf('CUS-%05d', $customer->getKey()),
            ]);
        });

        static::created(function (self $customer): void {
            if ($customer->cId !== null && trim((string) $customer->cId) !== '') {
                return;
            }

            $customer->forceFill([
                'cId' => sprintf('CUS-%05d', $customer->getKey()),
            ])->saveQuietly();
        });
    }
}
