<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Setting;

class Settings extends Component
{
    use \Livewire\WithFileUploads;

    public $storeName;
    public $storeAddress;
    public $storePhone;
    public $logo; // Uploaded file
    public $existingLogo; // Current logo path
    
    public $taxRate;
    public $serviceCharge;
    public $printerName;
    
    protected function rules()
    {
        return [
            'storeName' => 'required|string|max:100',
            'storeAddress' => 'required|string|max:255',
            'storePhone' => 'nullable|string|max:20',
            'logo' => 'nullable|image|max:1024', // 1MB Max
            'taxRate' => 'required|numeric|min:0|max:100',
            'serviceCharge' => 'required|numeric|min:0|max:100',
            'printerName' => 'nullable|string|max:100',
        ];
    }

    public function mount()
    {
        $tenant = auth()->user()->tenant;

        // Tenant Settings
        $this->storeName = $tenant->name;
        $this->storeAddress = $tenant->address;
        $this->storePhone = $tenant->phone;
        $this->existingLogo = $tenant->logo;

        // Operational Settings (Key-Value)
        $this->taxRate = Setting::value('tax_rate', 11);
        $this->serviceCharge = Setting::value('service_charge', 5);
        $this->printerName = Setting::value('printer_name', 'Thermal_Printer');
    }

    public function updateSettings()
    {
        $this->validate();
        
        $tenant = auth()->user()->tenant;

        // Handle Logo Upload
        $logoPath = $this->existingLogo;
        if ($this->logo) {
            $logoPath = $this->logo->store('logos', 'public');
        }

        // Update Tenant Info
        $tenant->update([
            'name' => $this->storeName,
            'address' => $this->storeAddress,
            'phone' => $this->storePhone,
            'logo' => $logoPath,
        ]);

        // Update Operational Settings
        Setting::updateOrCreate(['key' => 'tax_rate'], ['value' => $this->taxRate]);
        Setting::updateOrCreate(['key' => 'service_charge'], ['value' => $this->serviceCharge]);
        Setting::updateOrCreate(['key' => 'printer_name'], ['value' => $this->printerName]);
        session()->flash('message', 'Branding and store settings saved successfully!');
    }

    public function render()
    {
        return view('livewire.admin.settings')
            ->layout('components.admin-layout', ['header' => 'Store Settings']);
    }
}
