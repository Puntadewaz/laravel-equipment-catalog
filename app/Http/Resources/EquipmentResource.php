<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of one equipment item.
 *
 * `code` is included only for users allowed to see it (admins, see EquipmentPolicy::viewCode).
 * For everyone else the key is absent, not null, so the code never leaves the server.
 *
 * @mixin Equipment
 */
class EquipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->when($request->user()?->can('viewCode', Equipment::class), $this->code),
            'name' => $this->name,
            'category' => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null,
            'is_active' => $this->is_active,
        ];
    }
}
