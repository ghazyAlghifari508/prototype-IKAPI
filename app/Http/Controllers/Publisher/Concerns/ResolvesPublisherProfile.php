<?php

namespace App\Http\Controllers\Publisher\Concerns;

use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Resolves the publisher profile that owns the authenticated portal session.
 *
 * Every publisher portal query and mutation is scoped by this profile: ids coming from the
 * request are never trusted, and a missing profile is a 403 instead of an empty page.
 */
trait ResolvesPublisherProfile
{
    protected function publisherProfile(Request $request): PublisherProfile
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $profile = $user->publisherProfile;

        abort_if($profile === null, 403, 'Profil penerbit tidak ditemukan.');

        return $profile;
    }
}
