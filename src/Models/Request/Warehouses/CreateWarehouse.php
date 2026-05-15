<?php

namespace MimicAk\ShipwayPhpSdk\Models\Request\Warehouses;

class CreateWarehouse
{
    public string $name;
    public string $phone;
    public string $address;
    public string $city;
    public string $state;
    public string $country;
    public string $pincode;
    public ?string $email = null;
    public ?string $gstin = null;

    public function toArray(): array
    {
        return array_filter([
            'name'    => $this->name,
            'phone'   => $this->phone,
            'address' => $this->address,
            'city'    => $this->city,
            'state'   => $this->state,
            'country' => $this->country,
            'pincode' => $this->pincode,
            'email'   => $this->email,
            'gstin'   => $this->gstin,
        ], fn($v) => $v !== null);
    }
}
