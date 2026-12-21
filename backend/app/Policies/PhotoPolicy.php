<?php

namespace App\Policies;

use App\Models\Photo;
use App\Models\User;
use App\Models\Gallery;

class PhotoPolicy
{
    /**
     * Determine if the user can view any photos in the gallery.
     */
    public function viewAny(User $user, Gallery $gallery): bool
    {
        // Photographer can view photos in their own galleries
        // Tamil: Photographer தன் gallery-ல் உள்ள photos-ஐ பார்க்கலாம்
        return $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can create photos in the gallery.
     */
    public function create(User $user, Gallery $gallery): bool
    {
        // Photographer can upload photos to their own galleries
        // Tamil: Photographer தன் gallery-க்கு photos upload பண்ணலாம்
        return $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can view the photo.
     */
    public function view(User $user, Photo $photo): bool
    {
        // Photographer can view photos in their own galleries
        // Tamil: Photographer தன் gallery-ல் உள்ள photos-ஐ பார்க்கலாம்
        return $photo->gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can update the photo.
     */
    public function update(User $user, Photo $photo): bool
    {
        // Photographer can update photos in their own galleries
        // Tamil: Photographer தன் photos-ஐ update பண்ணலாம்
        return $photo->gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can delete the photo.
     */
    public function delete(User $user, Photo $photo): bool
    {
        // Photographer can delete photos from their own galleries
        // Tamil: Photographer தன் photos-ஐ delete பண்ணலாம்
        return $photo->gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can reorder photos in the gallery.
     */
    public function reorder(User $user, Gallery $gallery): bool
    {
        // Photographer can reorder photos in their own galleries
        // Tamil: Photographer தன் gallery-ல் photos-ஐ reorder பண்ணலாம்
        return $gallery->project->photographer_id === $user->id;
    }
}
