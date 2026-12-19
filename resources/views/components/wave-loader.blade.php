<span class="wave-loader {{ $class ?? '' }}" aria-hidden="true" @if ($hidden ?? false) hidden @endif>
  @for ($segment = 0; $segment < 60; $segment++)
    <span style="--wave-delay: {{ -abs($segment - 29.5) * 35 }}ms"></span>
  @endfor
</span>
