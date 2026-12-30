@if($info)<span style="white-space:nowrap;">{{ $info[0]->format('d/m/Y') }}</span><br><span class="pill {{ $info[2] }}">{{ $info[1] }}</span>@else<span class="text-soft">—</span>@endif
