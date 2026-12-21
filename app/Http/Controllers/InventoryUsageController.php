<?php

namespace App\Http\Controllers;

use App\Models\InventoryUsage;
use App\Services\InventoryUsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryUsageController extends Controller
{
    public function index()
    {
        $usages = InventoryUsage::with([
            'creator',
            'items.product.unit',
        ])
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->paginate(20);

        return view('usage.index', compact('usages'));
    }

    public function create()
    {
        return view('usage.create', [
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    public function store(
        Request $request,
        InventoryUsageService $service
    ) {
        $user = $request->user();

        abort_unless($user, 401);

        try {
            $service->createUsage(
                $request->only([
                    'usage_date',
                    'submission_token',
                    'notes',
                    'items',
                ]),
                $user->id
            );

            return redirect()
                ->route('usage.index')
                ->with(
                    'success',
                    'Usage recorded successfully. Inventory updated.'
                );

        } catch (ValidationException $e) {

            $token = $request->input('submission_token');

            if (
                isset($e->errors()['submission_token']) &&
                is_string($token) &&
                Str::isUuid($token) &&
                InventoryUsage::where('submission_token', $token)
                    ->where('created_by', $user->id)
                    ->exists()
            ) {
                return redirect()
                    ->route('usage.index')
                    ->with(
                        'success',
                        'This usage record was already submitted. '
                        . 'No additional inventory was deducted.'
                    );
            }

            throw $e;
        }
    }
}
