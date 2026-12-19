@if (($clockClass ?? '') === 'dashboard-header-live-clock')
  <div class="dashboard-header-clock" data-dashboard-flip-clock aria-label="Bangladesh local time">
    @foreach (['hour' => 'Hours', 'minute' => 'Minutes', 'second' => 'Seconds'] as $unit => $label)
      <span class="dashboard-flip-piece" data-clock-unit="{{ $unit }}" aria-hidden="true">
        <b class="dashboard-flip-card">
          <b class="dashboard-flip-top" data-clock-top>00</b>
          <b class="dashboard-flip-bottom" data-clock-bottom></b>
          <b class="dashboard-flip-back" data-clock-back>
            <b class="dashboard-flip-bottom" data-clock-back-bottom></b>
          </b>
        </b>
        <span class="dashboard-flip-label">{{ $label }}</span>
      </span>
    @endforeach
    <span class="dashboard-flip-period" data-clock-period>AM</span>
  </div>
@else
  <div class="dashboard-live-clock {{ $clockClass ?? '' }}" aria-label="Current Bangladesh time">
    <time data-dashboard-live-clock aria-live="off">--:--:--</time>
  </div>
@endif
