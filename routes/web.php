<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'postmanCollectionUrl' => 'https://drive.google.com/drive/folders/18eDl1MtI71AchsBPnxOGnOsh6fNG6aGz?usp=drive_link',
    ]);
});
