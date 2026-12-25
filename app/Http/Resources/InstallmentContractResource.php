<?php

namespace App\Http\Resources;

use App\Models\Installment;
use App\Models\InstallmentContractItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstallmentContractResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contract_number' => $this->contract_number,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'contract_date' => $this->contract_date->toDateString(),
            'cash_price' => $this->cash_price,
            'markup_type' => $this->markup_type,
            'markup_value' => (float) $this->markup_value,
            'markup_amount' => $this->markup_amount,
            'total_price' => $this->total_price,
            'down_payment' => $this->down_payment,
            'financed_amount' => $this->financed_amount,
            'remaining' => $this->resource->remaining(),
            'installments_count' => $this->installments_count,
            'frequency' => $this->frequency,
            'first_due_date' => $this->first_due_date->toDateString(),
            'status' => $this->status,
            'guarantor_name' => $this->guarantor_name,
            'guarantor_phone' => $this->guarantor_phone,
            'guarantor_address' => $this->guarantor_address,
            'notes' => $this->notes,
            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,
            'cancel_reason' => $this->cancel_reason,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (InstallmentContractItem $item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total' => $item->total,
            ])),
            'installments' => $this->whenLoaded('installments', fn () => $this->installments->map(fn (Installment $installment) => [
                'id' => $installment->id,
                'number' => $installment->number,
                'due_date' => $installment->due_date->toDateString(),
                'amount' => $installment->amount,
                'paid_amount' => (int) $installment->paid_amount,
                'remaining' => $installment->remaining(),
                'status' => $installment->status(),
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
