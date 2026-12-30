<td><a href="{{ route('recruitment.candidates.show', $candidate) }}">{{ $candidate->full_name }}</a></td>
@foreach(array_keys($candidate::STAGES) as $stage)<td>@include('recruitment.stage', ['info' => $candidate->stageInfo($stage)])</td>@endforeach
<td>{{ $candidate::STATUSES[$candidate->status] }}</td>
