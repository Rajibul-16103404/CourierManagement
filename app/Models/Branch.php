<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $city
 * @property string $address
 * @property string|null $phone
 * @property string|null $email
 * @property bool $is_active
 */
#[Fillable(['name', 'city', 'address', 'phone', 'email', 'is_active'])]
class Branch extends Model
{
    use HasFactory;

    public function hubs(): HasMany
    {
        return $this->hasMany(Hub::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_branch_id');
    }
}
