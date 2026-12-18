<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

/**
 * Gallery Policy
 * 
 * Tamil: Gallery-க்கான authorization rules
 * 
 * Rules:
 * - Only photographers can manage galleries
 * - Photographers can only access galleries of their own projects
 * - IDOR prevention through project ownership verification
 */
class GalleryPolicy
{
    /**
     * Determine if the user can view any galleries.
     * Tamil: User photographer-ஆ இருக்கான்னு check
     */
    public function viewAny(User $user): bool
    {
        return $user->isPhotographer();
    }

    /**
     * Determine if the user can view the gallery.
     * Tamil: Photographer-ன் project-ன் gallery-ஐ மட்டும் பார்க்கலாம்
     */
    public function view(User $user, Gallery $gallery): bool
    {
        return $user->isPhotographer() 
            && $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can create galleries.
     * Tamil: Photographer மட்டும் gallery create பண்ணலாம்
     */
    public function create(User $user): bool
    {
        return $user->isPhotographer();
    }

    /**
     * Determine if the user can update the gallery.
     * Tamil: தன்னோட project-ன் gallery-ஐ மட்டும் update பண்ணலாம்
     */
    public function update(User $user, Gallery $gallery): bool
    {
        return $user->isPhotographer() 
            && $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can delete the gallery.
     * Tamil: தன்னோட project-ன் gallery-ஐ மட்டும் delete பண்ணலாம்
     */
    public function delete(User $user, Gallery $gallery): bool
    {
        return $user->isPhotographer() 
            && $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can publish the gallery.
     * Tamil: தன்னோட gallery-ஐ மட்டும் publish பண்ணலாம்
     */
    public function publish(User $user, Gallery $gallery): bool
    {
        return $user->isPhotographer() 
            && $gallery->project->photographer_id === $user->id;
    }

    /**
     * Determine if the user can unpublish the gallery.
     * Tamil: தன்னோட gallery-ஐ மட்டும் unpublish பண்ணலாம்
     */
    public function unpublish(User $user, Gallery $gallery): bool
    {
        return $user->isPhotographer() 
            && $gallery->project->photographer_id === $user->id;
    }
}
