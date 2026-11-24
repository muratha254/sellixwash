<?php

namespace App\Http\Controllers;

use App\Models\DeliveryBoy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DeliveryBoyController extends Controller
{
    public function index()
    {
        $this->authorizePermission('hr.view');

        return view('delivery-boys.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'delivery-boys.index',
            'boys' => DeliveryBoy::query()->orderBy('name')->get(),
            'vehicles' => DeliveryBoy::VEHICLES,
            'canManage' => auth()->user()->hasPermission('hr.manage'),
        ]));
    }

    public function store(Request $request)
    {
        $this->authorizePermission('hr.manage');

        DeliveryBoy::query()->create($this->payload($request));

        return redirect()->route('delivery-boys.index')->with('success', 'Delivery boy saved.');
    }

    public function update(Request $request, DeliveryBoy $deliveryBoy)
    {
        $this->authorizePermission('hr.manage');

        $deliveryBoy->update($this->payload($request, $deliveryBoy));

        return redirect()->route('delivery-boys.index')->with('success', 'Delivery boy updated.');
    }

    public function destroy(DeliveryBoy $deliveryBoy)
    {
        $this->authorizePermission('hr.manage');

        $deliveryBoy->delete();

        return redirect()->route('delivery-boys.index')->with('success', 'Delivery boy deleted.');
    }

    private function payload(Request $request, ?DeliveryBoy $deliveryBoy = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:64',
            'vehicle' => ['required', Rule::in(DeliveryBoy::VEHICLES)],
            'aadhar' => 'nullable|string|max:64',
            'password' => [$deliveryBoy ? 'nullable' : 'required', 'string', 'min:4', 'max:255'],
            'photo' => 'nullable|image|max:2048',
            'address' => 'nullable|string|max:2000',
        ]);

        $aadhar = trim((string) ($data['aadhar'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $payload = [
            'name' => trim($data['name']),
            'mobile' => trim($data['mobile']),
            'vehicle' => $data['vehicle'],
            'aadhar' => $aadhar !== '' ? $aadhar : null,
            'address' => $address !== '' ? $address : null,
        ];

        if (! $deliveryBoy) {
            $payload['company_id'] = auth()->user()->company_id;
            $payload['branch_id'] = $this->currentBranchId();
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        if ($request->hasFile('photo')) {
            if ($deliveryBoy && $deliveryBoy->photo_path) {
                Storage::disk('public')->delete($deliveryBoy->photo_path);
            }
            $payload['photo_path'] = $request->file('photo')->store('delivery-boys', 'public');
        }

        return $payload;
    }
}
