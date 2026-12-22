<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

test('AC12: there is no registration route and no password field anywhere', function () {
    $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => $r->uri().' '.$r->getName());

    expect($uris->filter(fn ($u) => str_contains($u, 'register') || str_contains($u, 'password')))->toBeEmpty();

    $views = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($f) => str_contains($f->getContents(), 'type="password"'));
    expect($views)->toBeEmpty();
});
