<?php

use App\Domain\Imports\Actions\StageEgDrugs;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('catalog:stage-eg-drugs {path} {revision}', function (StageEgDrugs $importer) {
    try {
        $count = $importer->import($this->argument('path'), $this->argument('revision'));
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    $this->info("Staged {$count} eg-drugs records.");

    return 0;
})->purpose('Stage an eg-drugs JSON snapshot for catalog review');

Artisan::command('identity:create-developer', function () {
    $credentials = [
        'name' => $this->ask('Name'),
        'email' => $this->ask('Email'),
        'password' => $this->secret('Password'),
    ];
    $validator = Validator::make($credentials, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    User::create($validator->validated() + ['role' => User::ROLE_DEVELOPER]);
    $this->info('Developer account created.');

    return 0;
})->purpose('Provision a new developer account for marketplace operations');
