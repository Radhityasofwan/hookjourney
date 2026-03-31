<!DOCTYPE html>
<html>
<head>
    <title>{{ $quiz->title }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12pt; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .question-item { margin-bottom: 15px; page-break-inside: avoid; }
        .q-text { font-weight: bold; margin-bottom: 5px; }
        .options { margin-left: 20px; list-style-type: upper-alpha; }
        .options li { margin-bottom: 2px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $quiz->title }}</h2>
        <p>Total Soal: {{ $quiz->questions->count() }} | Waktu: _______ Menit</p>
    </div>

    @foreach($quiz->questions as $index => $q)
        <div class="question-item">
            <div class="q-text">{{ $index + 1 }}. {{ $q->question }}</div>
            
            @if($q->type === 'boolean')
                <div style="margin-left: 20px;">
                    [ ] Benar &nbsp;&nbsp;&nbsp;&nbsp; [ ] Salah
                </div>
            @else
                <ol class="options">
                    @foreach($q->options as $opt)
                        <li>{{ $opt->label }}</li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endforeach
</body>
</html>