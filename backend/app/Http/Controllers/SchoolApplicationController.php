<?php

namespace App\Http\Controllers;

use App\Models\SchoolApplication;
use App\Services\SchoolApplicationWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolApplicationController extends Controller
{
    public function store(Request $request, SchoolApplicationWorkflow $workflow): JsonResponse
    {
        $application = $workflow->submit($request->all());

        return response()->json([
            'message' => 'Your school application has been submitted for review.',
            'application' => [
                'id' => $application->id,
                'school_name' => $application->school_name,
                'status' => $application->status,
            ],
        ], 201);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'applications' => SchoolApplication::query()
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->get([
                    'id', 'applicant_name', 'applicant_email', 'applicant_phone',
                    'school_name', 'requested_slug', 'created_at',
                ]),
        ]);
    }

    public function approve(
        SchoolApplication $schoolApplication,
        SchoolApplicationWorkflow $workflow
    ): JsonResponse {
        $school = $workflow->approve($schoolApplication, request()->user());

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
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $application = $workflow->reject(
            $schoolApplication,
            $request->user(),
            $validated['reason'],
        );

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
