<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\SurveySection;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionOption;
use App\Models\SurveyResponse;
use App\Models\SurveyAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\Channel;
use App\Models\User;
use App\Models\SurveyCollaborator;

class SurveyController extends Controller
{
    /**
     * Display a listing of the surveys.
     */
    public function index()
    {
        $user = auth()->user();

        $mySurveys = Survey::withCount('responses')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $forMeSurveys = Survey::withCount('responses')
            ->withExists(['responses as has_responded' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])
            ->where('status', 'published')
            ->where('user_id', '!=', $user->id) // don't show my own in "for me"
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Surveys/Index', [
            'mySurveys' => $mySurveys,
            'forMeSurveys' => $forMeSurveys,
            'canCreate' => $user->hasRole('Super Admin')
        ]);
    }

    /**
     * Show the form for creating a new survey.
     */
    public function create()
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat membuat survei.');
        }

        $channels = Channel::orderBy('name')->get();

        return Inertia::render('Surveys/Create', [
            'channels' => $channels
        ]);
    }

    /**
     * Store a newly created survey in storage.
     */
    public function store(Request $request)
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat membuat survei.');
        }

        \Log::info("Survey Submit Payload:", $request->all());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'channel_id' => 'nullable|exists:channels,id',
            'visibility' => 'nullable|string|in:public,internal,restricted',
        ]);

        $survey = Survey::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'channel_id' => $validated['channel_id'] ?? null,
            'visibility' => $validated['visibility'] ?? 'public',
            'user_id' => auth()->id(),
            'slug' => \Str::slug($validated['title']) . '-' . uniqid(),
            'status' => 'draft',
        ]);

        // Create default section
        $survey->sections()->create([
            'title' => 'Untitled Section',
            'sort_order' => 1
        ]);

        return redirect()->route('surveys.edit', $survey->id)->with('success', 'Survey created successfully.');
    }

    /**
     * Display the specified survey response form.
     */
    public function show(Survey $survey)
    {
        if ($survey->status !== 'published') {
            abort(404, 'Survey not found or not published.');
        }

        $survey->load(['sections.questions.options']);
        
        $hasResponded = false;
        $existingResponse = null;
        
        if (auth()->check()) {
            $existingResponse = SurveyResponse::with('answers')
                ->where('survey_id', $survey->id)
                ->where('user_id', auth()->id())
                ->first();
                
            if ($existingResponse) {
                $hasResponded = true;
            }
        }

        $now = now();
        $isWithinPeriod = true;
        $periodMessage = null;

        if ($survey->starts_at && $now->lt($survey->starts_at)) {
            $isWithinPeriod = false;
            $periodMessage = 'Survei belum dibuka. Periode pengisian dimulai pada: ' . \Carbon\Carbon::parse($survey->starts_at)->format('d M Y H:i');
        } elseif ($survey->ends_at && $now->gt($survey->ends_at)) {
            $isWithinPeriod = false;
            $periodMessage = 'Survei telah ditutup pada: ' . \Carbon\Carbon::parse($survey->ends_at)->format('d M Y H:i');
        }

        return Inertia::render('Surveys/Show', [
            'survey' => $survey,
            'hasResponded' => $hasResponded,
            'existingResponse' => $existingResponse,
            'allowEdit' => $survey->allow_edit_response,
            'isWithinPeriod' => $isWithinPeriod,
            'periodMessage' => $periodMessage,
        ]);
    }

    /**
     * Show the form for editing the specified survey.
     */
    public function edit(Survey $survey)
    {
        $isCollaborator = $survey->collaborators()->where('user_id', auth()->id())->exists();
        if ($survey->user_id !== auth()->id() && !$isCollaborator) {
            abort(403, 'Unauthorized access.');
        }

        $survey->load([
            'sections.questions.options', 
            'sections.questions.logic', 
            'sections.questions.validations',
            'responses.answers.question',
            'responses.user.kanwil',
            'responses.user.upt',
            'responses.user.roles',
            'collaborators.user'
        ]);

        $survey->loadCount('responses');

        $channels = Channel::orderBy('name')->get();

        $kanwils = $survey->responses->pluck('user.kanwil')->filter()->unique('id')->values();
        $upts = $survey->responses->pluck('user.upt')->filter()->unique('id')->values();
        $roles = $survey->responses->flatMap(fn($r) => $r->user?->roles ?? collect())->unique('id')->values();
        $respondents = $survey->responses->map(fn($r) => [
            'id' => $r->user_id,
            'name' => $r->user?->name ?? 'Anonim'
        ])->filter(fn($r) => $r['id'] !== null)->unique('id')->values();

        return Inertia::render('Surveys/Edit', [
            'survey' => $survey,
            'channels' => $channels,
            'filterOptions' => [
                'kanwils' => $kanwils,
                'upts' => $upts,
                'roles' => $roles,
                'respondents' => $respondents,
            ]
        ]);
    }

    /**
     * Update the specified survey in storage.
     */
    public function update(Request $request, Survey $survey)
    {
        if ($survey->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        // Validate basics
        \Log::info("Survey Submit Payload:", $request->all());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'requires_login' => 'boolean',
            'one_response_per_user' => 'boolean',
            'allow_edit_response' => 'boolean',
            'status' => 'nullable|string|in:draft,published,closed',
            'channel_id' => 'nullable|exists:channels,id',
            'visibility' => 'nullable|string|in:public,internal,restricted',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'questions' => 'array'
        ]);

        DB::transaction(function () use ($survey, $validated) {
            $survey->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'requires_login' => $validated['requires_login'] ?? false,
                'one_response_per_user' => $validated['one_response_per_user'] ?? false,
                'allow_edit_response' => $validated['allow_edit_response'] ?? false,
                'status' => $validated['status'] ?? $survey->status,
                'channel_id' => $validated['channel_id'] ?? null,
                'visibility' => $validated['visibility'] ?? $survey->visibility,
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
            ]);

            // We use a single default section for now.
            $section = $survey->sections()->firstOrCreate([
                'sort_order' => 1
            ], [
                'title' => 'Default Section'
            ]);

            // Clear existing questions for simplicity, or we could sync them.
            // For a robust builder, it's better to sync or recreate. Recreating is simpler for this prototype.
            // But deleting questions also deletes responses! 
            // In a real app we'd carefully update. For this version, let's sync by ID if possible, or recreate if new.
            
            $existingQuestionIds = [];
            $sortOrder = 1;

            if (isset($validated['questions'])) {
                foreach ($validated['questions'] as $qData) {
                    $questionId = null;

                    // If it's not a 'new-' ID, it exists
                    if (isset($qData['id']) && !str_starts_with($qData['id'], 'new-')) {
                        $question = SurveyQuestion::find($qData['id']);
                        if ($question && $question->survey_section_id === $section->id) {
                            $question->update([
                                'label' => $qData['label'] ?? 'Untitled',
                                'description' => $qData['description'] ?? null,
                                'type' => $qData['type'],
                                'is_required' => $qData['is_required'] ?? false,
                                'config' => isset($qData['config']) ? $qData['config'] : null,
                                'sort_order' => $sortOrder++
                            ]);
                            $questionId = $question->id;
                        }
                    }

                    if (!$questionId) {
                        $question = $section->questions()->create([
                            'label' => $qData['label'] ?? 'Untitled',
                            'description' => $qData['description'] ?? null,
                            'type' => $qData['type'],
                            'is_required' => $qData['is_required'] ?? false,
                            'config' => isset($qData['config']) ? $qData['config'] : null,
                            'sort_order' => $sortOrder++
                        ]);
                        $questionId = $question->id;
                    }

                    $existingQuestionIds[] = $questionId;

                    // Handle Options
                    if (in_array($qData['type'], ['multiple_choice', 'checkbox', 'dropdown'])) {
                        $existingOptionIds = [];
                        $optSortOrder = 1;
                        if (isset($qData['options'])) {
                            foreach ($qData['options'] as $optData) {
                                $optId = null;
                                if (isset($optData['id']) && !str_starts_with($optData['id'], 'opt-') && !str_starts_with((string)$optData['id'], 'new-')) {
                                    $option = SurveyQuestionOption::find($optData['id']);
                                    if ($option && $option->survey_question_id === $questionId) {
                                        $option->update([
                                            'label' => $optData['label'],
                                            'value' => $optData['label'],
                                            'sort_order' => $optSortOrder++
                                        ]);
                                        $optId = $option->id;
                                    }
                                }

                                if (!$optId) {
                                    $option = SurveyQuestionOption::create([
                                        'survey_question_id' => $questionId,
                                        'label' => $optData['label'],
                                        'value' => $optData['label'],
                                        'sort_order' => $optSortOrder++
                                    ]);
                                    $optId = $option->id;
                                }
                                $existingOptionIds[] = $optId;
                            }
                        }
                        // Delete removed options
                        SurveyQuestionOption::where('survey_question_id', $questionId)
                            ->whereNotIn('id', $existingOptionIds)
                            ->delete();
                    } else {
                        // Clear options if type changed to non-choice
                        SurveyQuestionOption::where('survey_question_id', $questionId)->delete();
                    }
                }
            }

            // Delete removed questions
            $section->questions()->whereNotIn('id', $existingQuestionIds)->delete();
        });

        return back()->with('success', 'Survey updated successfully.');
    }

    /**
     * Remove the specified survey from storage.
     */
    public function destroy(Survey $survey)
    {
        if ($survey->user_id !== auth()->id() && !auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized action.');
        }

        $survey->delete();

        return redirect()->route('surveys.index')->with('success', 'Formulir berhasil dihapus.');
    }

    /**
     * Submit survey answers.
     */
    public function submit(Request $request, Survey $survey)
    {
        if ($survey->status !== 'published') {
            abort(403, 'Survey is not published yet.');
        }

        $now = now();
        if ($survey->starts_at && $now->lt($survey->starts_at)) {
            abort(403, 'Survei belum dibuka.');
        }
        if ($survey->ends_at && $now->gt($survey->ends_at)) {
            abort(403, 'Survei telah ditutup.');
        }

        if ($survey->requires_login && !auth()->check()) {
            return redirect()->route('login')
                ->with('error', 'Anda harus login terlebih dahulu untuk mengisi survei ini.');
        }

        $existingResponse = null;
        if (auth()->check()) {
            $existingResponse = SurveyResponse::where('survey_id', $survey->id)
                ->where('user_id', auth()->id())
                ->first();

            if ($existingResponse && !$survey->allow_edit_response && $survey->one_response_per_user) {
                return back()->withErrors([
                    'duplicate' => 'Anda sudah pernah mengisi survei ini. Hanya diperbolehkan satu kali pengisian.'
                ]);
            }
        }

        \Log::info("Survey Submit Payload:", $request->all());

        $validated = $request->validate([
            'answers' => 'required|array',
        ]);

        DB::transaction(function () use ($request, $survey, $validated, $existingResponse) {
            $isUpdate = $existingResponse && $survey->allow_edit_response;
            
            if ($isUpdate) {
                $response = $existingResponse;
                $response->update([
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'updated_at' => now(),
                ]);
                // Delete old answers
                SurveyAnswer::where('survey_response_id', $response->id)->delete();
            } else {
                $response = SurveyResponse::create([
                    'survey_id' => $survey->id,
                    'user_id' => auth()->check() ? auth()->id() : null,
                    'submitted_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'completed',
                ]);
            }

            foreach ($validated['answers'] as $questionId => $answerData) {
                $type = $answerData['type'] ?? 'short_text';
                $value = $answerData['value'] ?? null;
                
                if (in_array($type, ['section_break', 'image_block', 'video_block'])) continue;
                
                // Handle file upload
                $filePath = null;
                if ($request->hasFile("answers.$questionId.value")) {
                    $file = $request->file("answers.$questionId.value");
                    $filePath = $file->store('survey_files', 'public');
                } else if ($type === 'file_upload' && is_string($value) && !empty($value)) {
                    // Retain existing file if string
                    $filePath = $value;
                }
                
                if ($filePath === null && ($value === null || $value === '')) continue;
                if (is_array($value) && empty($value) && $type !== 'grid') continue;
                // Grid allows empty array/object technically but shouldn't if required

                $answerRecord = [
                    'survey_response_id' => $response->id,
                    'survey_question_id' => $questionId,
                ];

                if ($filePath) {
                    $answerRecord['file_path'] = $filePath;
                } else if ($type === 'multiple_choice' || $type === 'dropdown') {
                    // $value is option text
                    $answerRecord['answer_text'] = $value;
                } elseif ($type === 'checkbox' || $type === 'grid') {
                    // $value is array of option texts (checkbox) or key-value pair of grid
                    $answerRecord['answer_json'] = $value;
                } else {
                    $answerRecord['answer_text'] = (string) $value;
                }

                SurveyAnswer::create($answerRecord);
            }
        });

        if (!$existingResponse || !$survey->allow_edit_response) {
            $survey->increment('response_count');
        }

        return to_route('surveys.thankyou', $survey->id);
    }

    /**
     * Show thank you page after submission.
     */
    public function thankyou(Survey $survey)
    {
        return Inertia::render('Surveys/ThankYou', [
            'survey' => [
                'id' => $survey->id,
                'title' => $survey->title,
                'allow_edit_response' => $survey->allow_edit_response
            ]
        ]);
    }

    /**
     * Preview the survey as creator.
     */
    public function preview(Survey $survey)
    {
        if ($survey->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $survey->load(['sections.questions.options']);

        return Inertia::render('Surveys/Show', [
            'survey' => $survey,
            'isPreview' => true
        ]);
    }

    public function addCollaborator(Request $request, Survey $survey)
    {
        if ($survey->user_id !== auth()->id()) {
            abort(403, 'Hanya pembuat survei yang dapat menambahkan editor.');
        }

        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->id === auth()->id()) {
            return back()->withErrors(['email' => 'Anda tidak bisa menambahkan diri sendiri.']);
        }

        $survey->collaborators()->firstOrCreate([
            'user_id' => $user->id
        ], [
            'role' => 'editor'
        ]);

        return back()->with('success', 'Kolaborator berhasil ditambahkan.');
    }

    public function removeCollaborator(Survey $survey, SurveyCollaborator $collaborator)
    {
        if ($survey->user_id !== auth()->id()) {
            abort(403, 'Hanya pembuat survei yang dapat menghapus editor.');
        }

        if ($collaborator->survey_id === $survey->id) {
            $collaborator->delete();
        }

        return back()->with('success', 'Kolaborator berhasil dihapus.');
    }
}
