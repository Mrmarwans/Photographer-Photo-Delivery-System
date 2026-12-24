<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Customer;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    /**
     * Display a listing of projects for the authenticated photographer.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $perPage = $request->input('per_page', 15);
        $status = $request->input('status');
        $customerId = $request->input('customer_id');
        $search = $request->input('search');
        $withoutGallery = $request->input('without_gallery');

        $query = Project::with(['customer.user', 'gallery'])
            ->where('photographer_id', $request->user()->id);

        // Filter by status
        if ($status) {
            $query->where('status', $status);
        }

        // Filter by customer
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        // Search by project name
        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Filter projects without galleries
        if ($withoutGallery) {
            $query->whereDoesntHave('gallery');
        }

        // Sort by most recent first
        $query->latest();

        $projects = $query->paginate($perPage);

        return $this->successResponse([
            'projects' => ProjectResource::collection($projects->items()),
            'pagination' => [
                'total' => $projects->total(),
                'per_page' => $projects->perPage(),
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'from' => $projects->firstItem(),
                'to' => $projects->lastItem(),
            ],
        ], 'Projects retrieved successfully');
    }

    /**
     * Store a newly created project.
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $this->authorize('create', Project::class);

        try {
            // Verify customer belongs to photographer
            $customer = Customer::where('id', $request->customer_id)
                ->where('photographer_id', $request->user()->id)
                ->first();

            if (!$customer) {
                return $this->forbiddenResponse('You can only create projects for your own customers');
            }

            DB::beginTransaction();

            // Create project
            $project = Project::create([
                'photographer_id' => $request->user()->id,
                'customer_id' => $request->customer_id,
                'name' => $request->name,
                'description' => $request->description,
                'shoot_date' => $request->shoot_date,
                'status' => $request->status ?? 'planning',
            ]);

            // Load relationships
            $project->load(['customer.user', 'gallery']);

            DB::commit();

            return $this->createdResponse(
                new ProjectResource($project),
                'Project created successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse(
                'Failed to create project: ' . $e->getMessage(),
                500
            );
        }
    }

    /**
     * Display the specified project.
     */
    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $project->load(['customer.user', 'gallery']);

        return $this->successResponse(
            new ProjectResource($project),
            'Project retrieved successfully'
        );
    }

    /**
     * Update the specified project.
     */
    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        try {
            // If customer is being changed, verify new customer belongs to photographer
            if ($request->has('customer_id') && $request->customer_id != $project->customer_id) {
                $customer = Customer::where('id', $request->customer_id)
                    ->where('photographer_id', $request->user()->id)
                    ->first();

                if (!$customer) {
                    return $this->forbiddenResponse('You can only assign projects to your own customers');
                }
            }

            DB::beginTransaction();

            // Update project
            $project->update($request->only([
                'customer_id',
                'name',
                'description',
                'shoot_date',
                'status',
            ]));

            // Reload relationships
            $project->load(['customer.user', 'gallery']);

            DB::commit();

            return $this->successResponse(
                new ProjectResource($project),
                'Project updated successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse(
                'Failed to update project: ' . $e->getMessage(),
                500
            );
        }
    }

    /**
     * Remove the specified project.
     */
    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        try {
            DB::beginTransaction();

            // Check if project has a gallery
            if ($project->gallery()->exists()) {
                return $this->errorResponse(
                    'Cannot delete project with an existing gallery. Please delete the gallery first.',
                    422
                );
            }

            // Delete project
            $project->delete();

            DB::commit();

            return $this->successResponse(
                null,
                'Project deleted successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse(
                'Failed to delete project: ' . $e->getMessage(),
                500
            );
        }
    }
}
