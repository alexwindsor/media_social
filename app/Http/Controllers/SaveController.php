<?php

namespace App\Http\Controllers;

use App\Models\Friend;
use Illuminate\Http\Request;
use App\Services\CheckIfBlockedService;
use App\Models\Save;
use App\Models\Shout;
use Illuminate\Support\Facades\DB;

class SaveController extends Controller
{

    public function store(CheckIfBlockedService $checkIfBlockedService): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $shout = Shout::find($field['shout_id'], ['id', 'user_id', 'private']);

        if (! $shout) return;

        $authId = auth()->id();

        // check that they are not saving their own shout
        if ($shout->user_id === $authId) return;

        // check that the user and the author of the shout are not blocked
        $checkIfBlockedService->isBlocked($shout->user_id);

        // check that the user is friends with the author if the shout is private
        if ($shout->private && Friend::isFriendsWith($shout->user_id) === false) {
            abort(403);
        }


        DB::transaction(function () use ($shout, $authId) {
            $save = Save::firstOrCreate([
                'user_id' => $authId,
                'shout_id' => $shout->id,
            ]);
            if ($save->wasRecentlyCreated) {
                $shout->increment('saves_count');
            }
        });

    }


    public function destroy(): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $shout = Shout::find($field['shout_id']);

        if (! $shout) return;

        DB::transaction(function () use ($shout) {
            $save = Save::where('user_id', auth()->id())
                ->where('shout_id', $shout->id)
                ->delete();

            if ($save === 1) $shout->decrement('saves_count');
        });

    }






}
