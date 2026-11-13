<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateDisplayPreferenceRequest;
use App\Services\DisplayPreferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cookie;

class DisplayPreferenceController extends Controller
{
    public function update(UpdateDisplayPreferenceRequest $request, DisplayPreferences $preferences): JsonResponse
    {
        $data = $request->validated();
        $identity = $preferences->identity($request);
        if ($identity) {
            $identity->preferred_language = $data['language'];
            $identity->preferred_currency = $data['currency'];
            $identity->save();
        }

        foreach (['language', 'currency'] as $key) {
            Cookie::queue(Cookie::make('display_'.$key, $data[$key], 525600, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return response()->json(['saved' => true]);
    }
}
