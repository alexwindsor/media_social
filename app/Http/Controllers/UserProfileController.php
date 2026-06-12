<?php

namespace App\Http\Controllers;

use App\Models\UserProfile;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{

    public function update()
    {

        $field = request()->validate([
            'text' => ['required', 'string', 'min:1', 'max:2000']
        ]);

        UserProfile::updateOrCreate(
            ['user_id' => auth()->id()],
            ['text' => $field['text']]
        );

    }
}
