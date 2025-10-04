<?php

namespace App\Http\Controllers;
use App\Models\Shout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ShoutController extends Controller
{

    public function index()
    {

        $shouts = Shout::getShouts()->paginate(10);

        // dd($shouts);

        // return Inertia::render('Shouts', [
        //     // 'shouts' => Shout::getShouts()->get()
        //     'shouts' => Shout::getShouts()->paginate()
        // ]);

        return inertia()->render('Articles', [
            'shouts' => Inertia::merge(fn () => $shouts->items()),
            'shouts_pagination' => $shouts->toArray()
        ]);


    }


    public function show($username): \Inertia\Response
    {

        $user = User::where('username', $username)->first();

        return Inertia::render('UserShouts', [
            'user' => $user,
            'shouts' => Shout::select('shouts.id', 'shouts.user_id', 'users.username', 'shouts.private', 'shouts.text', 'shouts.created_at')
                ->join('users', 'shouts.user_id', '=', 'users.id')
                ->where('user_id', $user->id)
                ->latest()
                ->get()
        ]);
    }


    public function store(): array
    {

        $fields = request()->validate([
            'shout_text' => ['required', 'string', 'min:1', 'max:2000'],
            'private_shout' => ['required', 'boolean'],
        ]);

        $shout = Shout::create([
            'user_id' => auth()->user()->id,
            'private' => $fields['private_shout'],
            'text' => $fields['shout_text'],
        ]);

        return ['id' => $shout->id, 'created_at' => $shout->created_at];

    }







    public function destroy() {



        $fields = request()->validate([
            'id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
        ]);

        if ($fields['user_id'] !== auth()->user()->id) abort(401);

        Shout::destroy($fields['id']);


    }




}
