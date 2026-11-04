<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $survey->title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #666;
        }
        .section-title {
            background-color: #f3f4f6;
            padding: 8px;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .response-box {
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
            padding: 15px;
            page-break-inside: avoid;
        }
        .response-header {
            font-weight: bold;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 5px;
            margin-bottom: 10px;
            color: #4b5563;
        }
        .qa-item {
            margin-bottom: 10px;
        }
        .question {
            font-weight: bold;
            margin-bottom: 3px;
        }
        .answer {
            color: #1f2937;
        }
        .analytics {
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #f9fafb;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $survey->title }}</h1>
        <p>Total Respons: {{ $totalResponses }}</p>
    </div>

    @if(count($analytics) > 0)
    <div class="analytics">
        <h2>Ringkasan Jawaban</h2>
        @foreach($analytics as $stat)
            <div class="qa-item">
                <div class="question">{{ $stat['question'] }}</div>
                <table>
                    <thead>
                        <tr>
                            <th>Jawaban</th>
                            <th style="width: 20%;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stat['counts'] as $label => $count)
                        @if($count > 0)
                        <tr>
                            <td>{{ $stat['type'] === 'rating' ? $label . ' Bintang' : $label }}</td>
                            <td>{{ $count }}</td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
    @endif

    <h2>Daftar Tanggapan</h2>

    @foreach($survey->responses as $index => $response)
        <div class="response-box">
            <div class="response-header">
                Tanggapan #{{ $index + 1 }} - {{ $response->user->name ?? 'Anonim' }}
                <span style="float: right;">{{ ($response->submitted_at ?? $response->created_at)->format('d M Y H:i') }}</span>
            </div>
            
            @php
                $questions = $survey->sections->first()?->questions ?? collect();
            @endphp
            
            @foreach($questions as $q)
                @if($q->type === 'section_break')
                    <div class="section-title">{{ $q->label }}</div>
                    @if($q->description)
                        <div style="font-style: italic; margin-bottom: 10px; font-size: 11px;">{{ $q->description }}</div>
                    @endif
                    @continue
                @endif
                
                @php
                    $answer = $response->answers->firstWhere('survey_question_id', $q->id);
                    $answerText = '-';
                    if ($answer) {
                        if ($answer->file_path) {
                            $answerText = "[File: " . $answer->file_path . "]";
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
                @endphp
                
                <div class="qa-item">
                    <div class="question">{{ $q->label }}</div>
                    <div class="answer">{{ $answerText }}</div>
                </div>
            @endforeach
        </div>
    @endforeach

</body>
</html>
