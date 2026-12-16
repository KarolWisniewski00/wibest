<?php

use Illuminate\Support\Facades\Broadcast;
use App\Services\Rcp\RcpChanges;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('rcp.company.{company}', fn ($user, $company) =>
    (int) $user->company_id === (int) $company && RcpChanges::manages($user));

Broadcast::channel('rcp.person.{company}.{id}', fn ($user, $company, $id) =>
    (int) $user->company_id === (int) $company && (int) $user->id === (int) $id);
