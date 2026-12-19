(() => {
  const data = window.scaleDashboardData;
  if (!data || typeof window.ApexCharts !== 'function') return;

  const root = document.documentElement;
  const css = getComputedStyle(root);
  const ink = css.getPropertyValue('--ui-muted').trim() || '#60757b';
  const line = css.getPropertyValue('--ui-line').trim() || '#d7e5e2';
  const dark = root.classList.contains('dark-theme');
  const palette = ['#0e9f8b', '#f2a541', '#4774e8', '#ec6a62', '#8b5bd6', '#18a5bd', '#7aa63d'];
  const base = {
    chart: { foreColor: ink, fontFamily: 'inherit', background: 'transparent', toolbar: { show: false }, animations: { speed: 550 } },
    dataLabels: { enabled: false },
    grid: { borderColor: line, strokeDashArray: 4 },
    tooltip: { theme: dark ? 'dark' : 'light' },
    legend: { labels: { colors: ink } }
  };

  const trendNode = document.querySelector('#weighing-trend-chart');
  if (trendNode) {
    new ApexCharts(trendNode, {
      ...base,
      series: [
        { name: 'Transactions', type: 'column', data: data.transactions },
        { name: 'Net weight (kg)', type: 'area', data: data.netWeight }
      ],
      chart: { ...base.chart, type: 'line', height: 350, stacked: false },
      colors: ['#f2a541', '#087c70'],
      stroke: { width: [0, 3], curve: 'smooth' },
      fill: { type: ['solid', 'gradient'], opacity: [.92, .28], gradient: { shadeIntensity: .45, opacityFrom: .42, opacityTo: .04, stops: [0, 88, 100] } },
      plotOptions: { bar: { columnWidth: '38%', borderRadius: 4 } },
      xaxis: { categories: data.months, axisBorder: { color: line }, axisTicks: { color: line } },
      yaxis: [
        { title: { text: 'Transactions', style: { color: ink } }, labels: { formatter: value => Math.round(value) } },
        { opposite: true, title: { text: 'Net weight (kg)', style: { color: ink } }, labels: { formatter: value => Number(value).toLocaleString() } }
      ],
      legend: { ...base.legend, position: 'top', horizontalAlign: 'right' },
      noData: { text: 'No weighing records for this year' }
    }).render();
  }

  const statusNode = document.querySelector('#weighing-status-chart');
  if (statusNode) {
    new ApexCharts(statusNode, {
      ...base,
      series: data.statusCounts,
      labels: data.statuses,
      chart: { ...base.chart, type: 'donut', height: 265 },
      colors: palette,
      stroke: { colors: [dark ? '#192833' : '#fff'], width: 3 },
      dataLabels: { enabled: true, formatter: (percent) => `${percent.toFixed(0)}%`, style: { fontSize: '11px', fontWeight: 700 } },
      plotOptions: { pie: { expandOnClick: false, donut: { size: '67%', labels: { show: true, name: { show: true, color: ink }, value: { show: true, color: ink, fontWeight: 800 }, total: { show: true, label: 'Records', color: ink, formatter: w => w.globals.seriesTotals.reduce((sum, value) => sum + value, 0).toLocaleString() } } } } },
      legend: { ...base.legend, position: 'bottom' },
      noData: { text: 'No transactions recorded' }
    }).render();
  }

  const materialNode = document.querySelector('#weighing-material-chart');
  if (materialNode) {
    new ApexCharts(materialNode, {
      ...base,
      series: [{ name: 'Transactions', data: data.materialCounts }],
      chart: { ...base.chart, type: 'bar', height: 250 },
      colors: palette,
      plotOptions: { bar: { horizontal: true, barHeight: '54%', borderRadius: 4, distributed: true } },
      xaxis: { categories: data.materials, labels: { formatter: value => Math.round(value) }, axisBorder: { color: line } },
      yaxis: { labels: { maxWidth: 145 } },
      legend: { show: false },
      noData: { text: 'No materials recorded this year' }
    }).render();
  }
})();
