<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Visit statistics
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Total visits</div>
                    <div class="text-3xl font-semibold mt-1">{{ number_format($totals['all_time'], 0, '.', ' ') }}</div>
                </div>
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Last 24 hours</div>
                    <div class="text-3xl font-semibold mt-1">{{ number_format($totals['last_24h'], 0, '.', ' ') }}</div>
                </div>
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Unique IPs (24h)</div>
                    <div class="text-3xl font-semibold mt-1">{{ number_format($totals['unique_ips_24h'], 0, '.', ' ') }}</div>
                </div>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-base font-semibold text-gray-700 mb-4">Unique visits per hour (last 24h)</h3>
                <canvas id="hourly-chart" height="120"></canvas>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-base font-semibold text-gray-700 mb-4">Visits by city</h3>
                <div class="max-w-md mx-auto">
                    <canvas id="cities-chart"></canvas>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const hourly = {!! json_encode($hourly, JSON_UNESCAPED_UNICODE) !!};
            const cities = {!! json_encode($cities, JSON_UNESCAPED_UNICODE) !!};

            new Chart(document.getElementById('hourly-chart'), {
                type: 'bar',
                data: {
                    labels: hourly.labels,
                    datasets: [{
                        label: 'Unique IPs',
                        data: hourly.values,
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1,
                    }]
                },
                options: {
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                    plugins: { legend: { display: false } },
                }
            });

            if (cities.values.length) {
                new Chart(document.getElementById('cities-chart'), {
                    type: 'pie',
                    data: {
                        labels: cities.labels,
                        datasets: [{ data: cities.values }]
                    },
                });
            } else {
                document.getElementById('cities-chart').replaceWith(
                    Object.assign(document.createElement('p'),
                        { textContent: 'No city data yet', className: 'text-gray-500 text-sm' })
                );
            }
        })();
    </script>
</x-app-layout>
