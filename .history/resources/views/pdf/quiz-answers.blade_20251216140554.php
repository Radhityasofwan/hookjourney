<!DOCTYPE html>
<html>
<head>
    <title>Kunci Jawaban - {{ $quiz->title }}</title>
    <style>
        body { font-family: sans-serif; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 1px solid #ccc; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #eee; }
    </style>
</head>
<body>
    <div class="header">
        <h3>Kunci Jawaban: {{ $quiz->title }}</h3>
    </div>

    <table>
        <thead>
            <tr>
                <th width="10%">No</th>
                <th width="60%">Pertanyaan</th>
                <th width="30%">Jawaban Benar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quiz->questions as $index => $q)
                <tr>
                    <td align="center">{{ $index + 1 }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($q->question, 100) }}</td>
                    <td style="font-weight: bold; color: #166534;">
                        @foreach($q->options->where('is_correct', true) as $opt)
                            {{ $opt->label }}<br>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>