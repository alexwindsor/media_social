<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Save;
use App\Models\Shout;
use Illuminate\Support\Facades\DB;

class SaveController extends Controller
{

    public function store(): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $shout = Shout::find($field['shout_id']);

        if (! $shout) return;

        DB::transaction(function () use ($shout) {
            Save::create([
                'user_id' => auth()->id(),
                'shout_id' => $shout->id,
            ]);
            $shout->increment('saves_count');
        });

    }


    public function destroy(): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $shout = Shout::find($field['shout_id']);

        if (! $shout) return;

        DB::transaction(function () use ($shout) {

            Save::where('user_id', auth()->id())
                ->where('shout_id', $shout->id)
                ->delete();

            $shout->decrement('saves_count');
        });

    }






}
