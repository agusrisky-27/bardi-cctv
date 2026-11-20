<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CameraController extends Controller
{
    /** Admin sets where CCTV {cam} hangs and which features its tab shows. Saved once, changeable any time. */
    public function update(Request $request, int $cam): RedirectResponse
    {
        abort_unless($cam >= 1 && $cam <= config('rcis.cameras'), 404);
        $catalog = config('rcis.features');
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(config('rcis.locations')))],
            'features' => ['array'],
            // only features of the chosen location: a parking feature on a kitchen camera makes no sense
            'features.*' => ['string', Rule::in(array_keys($catalog[$request->input('location')] ?? []))],
        ]);
        $features = array_values(array_unique($data['features'] ?? []));
        sort($features);

        DB::table('cameras')->updateOrInsert(['id' => $cam], [
            'location' => $data['location'], 'features' => json_encode($features), 'updated_at' => now(),
        ]);

        return redirect()->route('dashboard', ['cam' => $cam])->with('status', "Pengaturan CCTV {$cam} disimpan.");
    }
}
