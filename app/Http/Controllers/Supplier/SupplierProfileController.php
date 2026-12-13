<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\UpdateSupplierProfileRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();

        return view('supplier.profile.edit', [
            'supplier' => $supplier,
            'types'    => Supplier::TYPES,
        ]);
    }

    public function update(UpdateSupplierProfileRequest $request): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();
        $oldName = $supplier->name;

        $attributes = $request->validated();
        $attributes['email'] = $request->user()->email;

        // Pemasok hanya boleh memperbarui data usaha, BUKAN status atau deactivation_reason
        DB::transaction(function () use ($supplier, $attributes, $oldName): void {
            $supplier->update($attributes);

            if ($supplier->name !== $oldName) {
                $supplier->lahans()->update(['nama_pemasok' => $supplier->name]);
            }
        });

        return redirect()->route('pemasok.profile.edit')
            ->with('success', 'Profil usaha pemasok berhasil diperbarui.');
    }
}
