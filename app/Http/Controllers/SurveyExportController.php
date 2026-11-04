<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use Illuminate\Http\Request;
use App\Exports\SurveyExcelExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Str;

class SurveyExportController extends Controller
{
    public function export(Request $request, Survey $survey, $format)
    {
        // Must have access to view responses
        if ($survey->user_id !== auth()->id() && !auth()->user()->hasRole('Super Admin')) {
            $isCollaborator = $survey->collaborators()->where('user_id', auth()->id())->exists();
            if (!$isCollaborator) {
                abort(403, 'Unauthorized access.');
            }
        }

        $survey->load(['sections.questions.options', 'responses.answers.question', 'responses.user']);
        
        $filename = Str::slug($survey->title) . '-responses';

        switch ($format) {
            case 'xlsx':
                return $this->exportExcel($survey, $filename);
            case 'pdf':
                return $this->exportPdf($survey, $filename);
            case 'docx':
                return $this->exportDocx($survey, $filename);
            default:
                abort(404, 'Format not supported.');
        }
    }

    private function exportExcel(Survey $survey, $filename)
    {
        return Excel::download(new SurveyExcelExport($survey), $filename . '.xlsx');
    }

    private function exportPdf(Survey $survey, $filename)
    {
        // Calculate basic stats for the PDF
        $totalResponses = $survey->responses->count();
        $questions = $survey->sections->first()?->questions ?? collect();
        
        // Prepare question analytics
        $analytics = [];
        foreach ($questions as $q) {
            if (in_array($q->type, ['multiple_choice', 'checkbox', 'dropdown', 'rating'])) {
                $counts = [];
                if ($q->options) {
                    foreach ($q->options as $opt) {
                        $counts[$opt->label] = 0;
                    }
                }
                if ($q->type === 'rating') {
                    for ($i=1; $i<=5; $i++) $counts[(string)$i] = 0;
                }
                
                $totalAnswers = 0;
                foreach ($survey->responses as $r) {
                    $answer = $r->answers->firstWhere('survey_question_id', $q->id);
                    if ($answer) {
                        if ($answer->answer_json) {
                            $vals = is_string($answer->answer_json) ? json_decode($answer->answer_json, true) : $answer->answer_json;
                            if (is_array($vals)) {
                                foreach ($vals as $val) {
                                    if (!isset($counts[$val])) $counts[$val] = 0;
                                    $counts[$val]++;
                                    $totalAnswers++;
                                }
                            }
                        } else if ($answer->answer_text) {
                            if (!isset($counts[$answer->answer_text])) $counts[$answer->answer_text] = 0;
                            $counts[$answer->answer_text]++;
                            $totalAnswers++;
                        }
                    }
                }
                
                // Sort by count
                arsort($counts);
                
                $analytics[] = [
                    'question' => $q->label,
                    'type' => $q->type,
                    'counts' => $counts,
                    'totalAnswers' => $totalAnswers
                ];
            }
        }

        $pdf = Pdf::loadView('exports.survey_pdf', [
            'survey' => $survey,
            'totalResponses' => $totalResponses,
            'analytics' => $analytics
        ]);

        return $pdf->download($filename . '.pdf');
    }

    private function exportDocx(Survey $survey, $filename)
    {
        $phpWord = new PhpWord();
        
        $questions = $survey->sections->first()?->questions ?? collect();
        
        // Setup styles
        $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 16]);
        $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 14]);
        $phpWord->addFontStyle('qStyle', ['bold' => true]);
        
        foreach ($survey->responses as $index => $response) {
            $section = $phpWord->addSection();
            
            $section->addTitle($survey->title, 1);
            $section->addText("Tanggapan #" . ($index + 1) . " - " . ($response->user->name ?? 'Anonim'));
            $section->addText("Waktu: " . ($response->submitted_at ?? $response->created_at)->format('d M Y H:i'));
            $section->addTextBreak(1);
            
            foreach ($questions as $q) {
                if ($q->type === 'section_break') {
                    $section->addTitle($q->label, 2);
                    if ($q->description) {
                        $section->addText($q->description, ['italic' => true]);
                    }
                    $section->addTextBreak(1);
                    continue;
                }
                
                $answer = $response->answers->firstWhere('survey_question_id', $q->id);
                $answerText = '-';
                
                if ($answer) {
                    if ($answer->file_path) {
                        $answerText = "[File: " . $answer->file_path . "]";
                    } elseif ($answer->answer_json) {
                        $json = is_string($answer->answer_json) ? json_decode($answer->answer_json, true) : $answer->answer_json;
                        if (is_array($json)) {
                            // If associative array (grid)
                            if (array_keys($json) !== range(0, count($json) - 1)) {
                                $parts = [];
                                foreach ($json as $k => $v) {
                                    $parts[] = "$k: $v";
                                }
                                $answerText = implode(" | ", $parts);
                            } else {
                                $answerText = implode(", ", $json);
                            }
                        }
                    } elseif ($q->type === 'rating') {
                        $answerText = $answer->answer_text . " Bintang";
                    } else {
                        $answerText = $answer->answer_text;
                    }
                }
                
                $section->addText($q->label, 'qStyle');
                $section->addText($answerText);
                $section->addTextBreak(1);
            }
        }
        
        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $tempFile = tempnam(sys_get_temp_dir(), 'docx');
        $objWriter->save($tempFile);
        
        return response()->download($tempFile, $filename . '.docx')->deleteFileAfterSend(true);
    }
}
