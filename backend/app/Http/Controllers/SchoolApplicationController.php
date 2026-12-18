<?php

namespace App\Http\Controllers;

use App\Models\SchoolApplication;
use App\Services\SchoolApplicationWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolApplicationController extends Controller
{
    public function create(): View
    {
        return view('school-applications.create');
    }

    public function store(Request $request, SchoolApplicationWorkflow $workflow): JsonResponse|RedirectResponse
    {
        $application = $workflow->submit($request->all());

        if (! $request->expectsJson()) {
            return redirect()
                ->route('school-applications.create')
                ->with('status', 'Your application has been submitted. It will remain pending until reviewed by a Platform Super Admin.');
        }

        return response()->json([
            'message' => 'Your school application has been submitted for review.',
            'application' => [
                'id' => $application->id,
                'school_name' => $application->school_name,
                'status' => $application->status,
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse|View
    {
        $applications = SchoolApplication::query()
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get([
                'id', 'applicant_name', 'applicant_email', 'applicant_phone',
                'school_name', 'requested_slug', 'created_at',
            ]);

        if (! $request->expectsJson()) {
            return view('platform.school-applications.index', compact('applications'));
        }

        return response()->json(['applications' => $applications]);
    }

    public function approve(
        Request $request,
        SchoolApplication $schoolApplication,
        SchoolApplicationWorkflow $workflow
    ): JsonResponse|RedirectResponse {
        $school = $workflow->approve($schoolApplication, $request->user());

        if (! $request->expectsJson()) {
            return redirect()->route('platform.school-applications.index')
                ->with('status', 'Approved '.$school->name.'. The owner onboarding notifications have been queued.');
        }

        return response()->json([
            'message' => 'School application approved.',
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'status' => $school->status,
            ],
        ]);
    }

    public function reject(
        Request $request,
        SchoolApplication $schoolApplication,
        SchoolApplicationWorkflow $workflow
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $application = $workflow->reject(
            $schoolApplication,
            $request->user(),
            $validated['reason'],
        );

        if (! $request->expectsJson()) {
            return redirect()->route('platform.school-applications.index')
                ->with('status', 'Rejected the application for '.$application->school_name.'.');
        }

        return response()->json([
            'message' => 'School application rejected.',
            'application' => [
                'id' => $application->id,
                'status' => $application->status,
                'decision_reason' => $application->decision_reason,
            ],
        ]);
    }
}
