<?php

namespace App\Exports;

use App\Models\Survey;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SurveyExcelExport implements WithMultipleSheets
{
    protected $survey;

    public function __construct(Survey $survey)
    {
        $this->survey = $survey;
    }

    public function sheets(): array
    {
        return [
            new SurveyDataSheet($this->survey),
            new SurveySummarySheet($this->survey)
        ];
    }
}

class SurveyDataSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected $survey;
    protected $questions;

    public function __construct(Survey $survey)
    {
        $this->survey = $survey;
        $this->questions = $survey->sections->first()?->questions->where('type', '!=', 'section_break') ?? collect();
    }

    public function title(): string
    {
        return 'Data Responden';
    }

    public function collection()
    {
        return $this->survey->responses;
    }

    public function headings(): array
    {
        $headings = [
            'ID Respons',
            'Waktu Pengisian',
            'Nama Responden',
        ];

        foreach ($this->questions as $q) {
            $headings[] = $q->label;
        }

        return $headings;
    }

    public function map($response): array
    {
        $row = [
            $response->id,
            ($response->submitted_at ?? $response->created_at)->format('Y-m-d H:i:s'),
            $response->user->name ?? 'Anonim',
        ];

        foreach ($this->questions as $q) {
            $answer = $response->answers->firstWhere('survey_question_id', $q->id);
            $answerText = '';
            
            if ($answer) {
                if ($answer->file_path) {
                    $answerText = asset('storage/' . $answer->file_path);
                } elseif ($answer->answer_json) {
                    $json = is_string($answer->answer_json) ? json_decode($answer->answer_json, true) : $answer->answer_json;
                    if (is_array($json)) {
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
            $row[] = $answerText;
        }

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1    => ['font' => ['bold' => true]],
        ];
    }
}

class SurveySummarySheet implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected $survey;
    protected $stats;

    public function __construct(Survey $survey)
    {
        $this->survey = $survey;
        $this->stats = collect();
        
        $questions = $survey->sections->first()?->questions ?? collect();
        foreach ($questions as $q) {
            if (in_array($q->type, ['multiple_choice', 'checkbox', 'dropdown', 'rating'])) {
                $counts = [];
                if ($q->type === 'rating') {
                    for ($i=1; $i<=5; $i++) $counts[(string)$i] = 0;
                }
                
                foreach ($survey->responses as $r) {
                    $answer = $r->answers->firstWhere('survey_question_id', $q->id);
                    if ($answer) {
                        if ($answer->answer_json) {
                            $vals = is_string($answer->answer_json) ? json_decode($answer->answer_json, true) : $answer->answer_json;
                            if (is_array($vals)) {
                                foreach ($vals as $val) {
                                    if (!isset($counts[$val])) $counts[$val] = 0;
                                    $counts[$val]++;
                                }
                            }
                        } else if ($answer->answer_text) {
                            if (!isset($counts[$answer->answer_text])) $counts[$answer->answer_text] = 0;
                            $counts[$answer->answer_text]++;
                        }
                    }
                }
                arsort($counts);
                
                foreach ($counts as $label => $count) {
                    $this->stats->push([
                        'Pertanyaan' => $q->label,
                        'Pilihan/Jawaban' => $q->type === 'rating' ? "$label Bintang" : $label,
                        'Jumlah' => $count
                    ]);
                }
            }
        }
    }

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function collection()
    {
        return $this->stats;
    }

    public function headings(): array
    {
        return [
            'Pertanyaan',
            'Pilihan/Jawaban',
            'Jumlah',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1    => ['font' => ['bold' => true]],
        ];
    }
}
