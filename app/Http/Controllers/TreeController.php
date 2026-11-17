<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tree;
use App\Models\TreeItem;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TreeController extends Controller
{

    public function index(string $username, string $slug = null, int $tree_item_id = null)
    {

        $user = User::getUserInfoForUserNavigation($username);

        // if the user is looking at their own trees page
        if ($username === auth()->user()?->username) {
            return Inertia::render('Trees', [
                'user' => $user,
                'trees' => Tree::where('user_id', auth()->id())
                    ->get(['id', 'slug', 'name', 'private']),
                'base_tree' => $slug ? $this->getTree($slug, auth()->id(), 'friend') : null,
                'tree_item_id' => $tree_item_id
            ]);
        }

        // get the list of the user's trees
        $query = Tree::query()->where('user_id', $user->id);
        // filter out private trees if not friends
        if ($user->relationship !== 'friend') $query->where('private', false);

        $tree = $slug ? $this->getTree($slug, $user->id, $user->relationship) : null;


        return Inertia::render('Trees', [
            'user' => $user,
            'trees' => $query->get(),
            'base_tree' => $tree
        ]);

    }





    private function getTree($slug, $user_id, $relationship) {

        $query = Tree::query()
            ->where('user_id', $user_id)
            ->where('slug', $slug);

        if ($relationship !== 'friend') $query->where('private', false);

        $tree = $query->first(['id', 'name', 'slug', 'private', 'created_at']);

        if (!$tree) abort(404);



        return $tree;
    }


    public function create() {

        $fields = request()->validate([
            'new_tree.name' => ['required', 'string', 'min:1', 'max:24'],
            'new_tree.slug' => [
                'required',
                'string',
                'min:1',
                'max:16',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('trees', 'slug')->where('user_id', auth()->id())
            ],
            'new_tree.private' => ['required', 'boolean'],
        ]);


        return Tree::create([
            'user_id' => auth()->id(),
            'slug' => $fields['new_tree']['slug'],
            'name' => $fields['new_tree']['name'],
            'private' => $fields['new_tree']['private'],
        ])->id;
    }

    public function update(): void
    {

        $tree_id = request('tree_id');

        if (! is_int($tree_id)) abort(500);

        $fields = request()->validate([
            'tree_id' => ['required', 'integer'],
            'name' => [
                'required',
                'string',
                'min:1',
                'max:24',
            ],
            'slug' => [
                'required',
                'string',
                'min:1',
                'max:16',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('trees', 'slug')
                    ->where('user_id', auth()->id())
                    ->ignore($tree_id),
            ],
            'private' => [
                'required',
                'boolean',
            ],
        ]);

        Tree::where('user_id', auth()->id())
            ->where('id', $fields['tree_id'])
            ->update([
                'name' => $fields['name'],
                'slug' => $fields['slug'],
                'private' => $fields['private']
            ]);

    }

    public function destroy() :void
    {

        $field = request()->validate([
            'tree_id' => ['required', 'integer'],
        ]);

        Tree::where('id', $field['tree_id'])->where('user_id', auth()->id())->delete();

    }


}
