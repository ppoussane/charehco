<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(): View
    {
        $this->abortWhileHidden();

        return view('site.projects.index', [
            'projects' => Project::published()->latest('published_at')->paginate(12),
        ]);
    }

    public function show(Project $project): View
    {
        $this->abortWhileHidden();
        Gate::authorize('view', $project);

        return view('site.projects.show', [
            'project' => $project->load('images', 'author'),
            'more' => Project::published()->whereKeyNot($project->id)->latest('published_at')->take(2)->get(),
        ]);
    }

    /**
     * While projects are hidden (Content → Projects), visitors get "not
     * found"; people who manage projects can still open the pages.
     */
    private function abortWhileHidden(): void
    {
        abort_unless(Site::showsProjects() || Gate::allows('edit-content'), 404);
    }
}
