<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchBottle;
use App\Models\Bottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BatchBottleController extends Controller
{
    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $data = $request->validate([
            'bottles' => ['nullable', 'array'],
            'bottles.*' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach (Bottle::all() as $bottle) {
            $filledQuantity = (int) ($data['bottles'][$bottle->id] ?? 0);
            $batchBottle = BatchBottle::where('batch_id', $batch->id)->where('bottle_id', $bottle->id)->first();

            if ($batchBottle) {
                $batchBottle->update(['filled_quantity' => $filledQuantity]);
            } elseif ($filledQuantity > 0) {
                BatchBottle::create([
                    'batch_id' => $batch->id,
                    'bottle_id' => $bottle->id,
                    'filled_quantity' => $filledQuantity,
                ]);
            }
        }

        return redirect()->route('batches.show', $batch)->with('success', 'Bottling saved.');
    }
}
