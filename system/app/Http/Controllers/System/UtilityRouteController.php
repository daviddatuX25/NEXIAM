<?php

namespace App\Http\Controllers\System;

use App\Auth\Support\StaffSurface;
use App\Models\Assessment\GradingSession;
use App\Models\Assessment\OmrCaptureBatch;
use App\Models\Assessment\OmrQuestionBooklet;
use App\PublicSite\Queries\PublicHomeProjection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UtilityRouteController
{
    public function home(PublicHomeProjection $projection): Response
    {
        return Inertia::render('Home', $projection->toArray());
    }

    public function aboutNexiam(PublicHomeProjection $projection): Response
    {
        return Inertia::render('AboutNexiam', $projection->toArray());
    }

    public function appLaunch(Request $request, StaffSurface $staffSurface): Response|RedirectResponse
    {
        if ($staffSurface->allows($request)) {
            return redirect()->route('staff.home');
        }
        if ($request->user()?->applicantAccount()->exists()) {
            return redirect()->route('applicant.portal');
        }

        return Inertia::render('Auth/AppLaunch', [
            'staff_login_url' => route('login'),
            'applicant_login_url' => route('applicant.login'),
            'home_url' => route('home'),
        ]);
    }

    public function omrPreview(): BinaryFileResponse
    {
        return response()->file(public_path('omr-split-preview.html'));
    }

    public function originalPreview(): BinaryFileResponse
    {
        return response()->file(public_path('original-preview.html'));
    }

    public function manuscript(): RedirectResponse
    {
        $token = null;
        $tokenPath = storage_path('app/private/manuscript-review-token');
        if (file_exists($tokenPath)) {
            $candidate = trim((string) file_get_contents($tokenPath));
            if (preg_match('/^[a-f0-9]{48}$/', $candidate)) {
                $token = $candidate;
            }
        }

        if ($token === null) {
            $directories = glob(public_path('manuscript-review/*'), GLOB_ONLYDIR) ?: [];
            foreach ($directories as $dir) {
                $dirName = basename($dir);
                if (preg_match('/^[a-f0-9]{48}$/', $dirName) && file_exists("{$dir}/index.html")) {
                    $token = $dirName;
                    break;
                }
            }
        }
        if ($token === null && file_exists(public_path('manuscript-review/85733ec6bc596d730a1f49c07529efa40e5dc86980120222/index.html'))) {
            $token = '85733ec6bc596d730a1f49c07529efa40e5dc86980120222';
        }

        if ($token !== null) {
            return redirect("/manuscript-review/{$token}/index.html");
        }

        abort(404);
    }

    public function omrScoringWorkbench(): RedirectResponse
    {
        $batch = OmrCaptureBatch::query()
            ->where('status', OmrCaptureBatch::STATUS_OPEN)
            ->whereHas('gradingSession', fn ($query) => $query->where('status', 'open'))
            ->orderByDesc('id')
            ->first();

        if ($batch !== null) {
            return redirect()->route('scoring.sessions.omr', [
                'examSession' => $batch->gradingSession->exam_session_id,
            ]);
        }

        $gradingSessionId = GradingSession::query()
            ->where('status', 'open')
            ->orderByDesc('id')
            ->value('id');

        return $gradingSessionId === null
            ? redirect()->route('grading.index')
            : redirect()->route('scoring.sessions.omr', [
                'examSession' => GradingSession::query()->findOrFail($gradingSessionId)->exam_session_id,
            ]);
    }

    public function answerSheetRedirect(string $any): RedirectResponse
    {
        return redirect('/setup/exam-materials/answer-sheets/'.$any);
    }

    public function omrBookletRedirect(OmrQuestionBooklet $booklet): RedirectResponse
    {
        return redirect()->route('setup.exam-materials.booklets.show', $booklet);
    }

    public function messagesRedirect(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null && $user->staffProfile()->exists()) {
            return redirect()->route('communications.messages.index');
        }

        return redirect()->route('applicant.admission-support');
    }

    public function capabilityProbe(): JsonResponse
    {
        return response()->json(['ok' => true, 'capability' => 'foundation.probe']);
    }

    public function capstoneOfficeGuide(): BinaryFileResponse
    {
        return response()->file(public_path('capstone-office-field-guide.html'));
    }

    public function capstonePrototype(): BinaryFileResponse
    {
        return response()->file(public_path('capstone-admission-support-prototype.html'));
    }
}
