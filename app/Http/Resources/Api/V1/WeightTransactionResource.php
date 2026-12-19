<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WeightTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'weight_type' => $this->weight_type,
            'transfer_type' => $this->transfer_type,
            'vehicle_type' => $this->vehicle_type,
            'vehicle_no' => $this->vehicle_no,
            'material' => $this->material,
            'product_type' => $this->productType,
            'gross_weight' => $this->gross_weight,
            'gross_time' => $this->gross_time,
            'gross_operator' => $this->gross_operator,
            'tare_weight' => $this->tare_weight,
            'tare_time' => $this->tare_time,
            'tare_operator' => $this->tare_operator,
            'deduction' => $this->deduction,
            'net_weight' => $this->real_net,
            'price' => $this->price,
            'amount' => $this->amount,
            'customer_name' => $this->customer?->cName ?? $this->customer_name,
            'vendor_name' => $this->vendor?->vName ?? $this->vendor_name,
            'sector_name' => $this->sector?->name ?? $this->sector_name,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'customer_id' => $this->customer?->cId,
                'name' => $this->customer?->cName ?? $this->customer_name,
            ]),
            'vendor' => $this->whenLoaded('vendor', fn () => [
                'id' => $this->vendor?->id,
                'vendor_id' => $this->vendor?->vId,
                'name' => $this->vendor?->vName ?? $this->vendor_name,
            ]),
            'sector' => $this->whenLoaded('sector', fn () => [
                'id' => $this->sector?->id,
                'name' => $this->sector?->name ?? $this->sector_name,
            ]),
            'username' => $this->username,
            'status' => $this->status,
            'note' => $this->note,
            'photos' => $this->whenLoaded('imagesById', function () {
                $images = $this->imagesById->isNotEmpty() ? $this->imagesById : $this->imagesByTxn;

                return $images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => $image->url,
                    'mode' => $image->mode,
                    'camera_no' => $image->camera_no,
                    'captured_at' => $image->captured_at?->toIso8601String(),
                ])->filter(fn ($photo) => ! empty($photo['url']))->values();
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
