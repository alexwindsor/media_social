<?php

namespace App\Http\Controllers;

use App\Models\UserProfile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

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


    /**
     * @throws InvalidArgumentException
     */
    public function upload_profile_picture(): void
    {



        $manager = ImageManager::usingDriver(Driver::class);
        $username = auth()->user()->username;


        // dd($_FILES);

        request()->validate([
            'profile_picture' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4000',
                function ($attribute, $value, $fail) use ($manager, $username) {

                    $image = $manager->decode($value);

                    if ($image->width() < 100 || $image->height() < 100) {
                        $fail('The image is too small.');
                    }
                    elseif ($image->width() / $image->height() > 1.777777778 || $image->height() / $image->width() > 1.777777778) {
                        $fail('The image must not be wider than a 16:9 ratio.');
                    }
                    else {
                        $image->scaleDown(width: 120);
                        Storage::disk('public')->delete('profile_images/' . $username . '.jpg');
                        $image->save(
                            storage_path('app/public/profile_images/' . $username . '.jpg')
                        );
                    }
                },
            ],
        ]);







        // request()->file('profile_picture')
        //     ->storeAs('profile_images', $username . '.jpg', 'public');



    }

}
