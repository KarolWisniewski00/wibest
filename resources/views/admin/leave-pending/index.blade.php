<x-app-layout class="flex">
    @include('admin.elements.alerts')
    @if ($company)
    <!--SIDE BAR-->
    <x-sidebar-left>
        <x-search-filter />
        <x-filter-date-user loader="pending">
            {{ route('api.v1.leave.pending.set.date') }}
        </x-filter-date-user>
        <input type="hidden" id="start_date" value="{{ $startDate }}">
        <input type="hidden" id="end_date" value="{{ $endDate }}">
    </x-sidebar-left>
    <!--SIDE BAR-->
    <x-main>
        <x-leave.nav :role="$role" :leavePending="$leavePending" />
        <!--HEADER-->
        <x-leave.header-pending>
            <span>📋</span> Do rozpatrzenia
        </x-leave.header-pending>
        <!--HEADER-->
                        @php
                    $start = \Carbon\Carbon::parse($startDate);
                    $end = \Carbon\Carbon::parse($endDate);

                    $allYear =
                        $start->month === 1 &&
                        $start->day === 1 &&
                        $end->month === 12 &&
                        $end->day === 31 &&
                        $start->year === $end->year;
                @endphp

                <div class="flex items-center justify-center sm:justify-start gap-2 mb-4 mx-4">

                    {{-- Poprzedni miesiąc --}}
                    <button type="button" id="prev-month-bt" class="@if($allYear) hidden @endif w-9 h-9 flex items-center justify-center
                                                           rounded-xl
                                                           bg-gray-100 dark:bg-gray-800
                                                           text-gray-700 dark:text-gray-200
                                                           hover:bg-gray-200 dark:hover:bg-gray-700
                                                           transition-all duration-200">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>

                    {{-- Aktualny miesiąc --}}
                    <div id="current-month-bt" class="min-w-[180px] text-center
                                                           px-5 py-2
                                                           h-9
                                                           @if($allYear)
                                                           sm:ml-[44px]
                                                           @endif
                                                           rounded-xl
                                                           bg-gray-100 dark:bg-gray-800
                                                           text-gray-900 dark:text-white
                                                           font-semibold
                                                           tracking-wide
                                                           select-none">
@if($allYear)
Cały rok 
{{ ucfirst(
                    \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)
                        ->locale('pl')
                        ->translatedFormat('Y')
                ) }}
@else
                        {{ ucfirst(
                    \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)
                        ->locale('pl')
                        ->translatedFormat('F Y')
                ) }}
@endif
                    </div>

                    {{-- Następny miesiąc --}}
                    <button type="button" id="next-month-bt" class="@if($allYear) hidden @endif w-9 h-9 flex items-center justify-center
                                                           rounded-xl
                                                           bg-gray-100 dark:bg-gray-800
                                                           text-gray-700 dark:text-gray-200
                                                           hover:bg-gray-200 dark:hover:bg-gray-700
                                                           transition-all duration-200">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>

                </div>
                <div class="px-4 flex w-full">
                    <button id="btn-year-bt" class="@if($allYear) !hidden @endif mb-4 btn-year w-full px-2 py-2 rounded-lg hover:bg-green-300 dark:bg-gray-700 dark:hover:bg-green-300 dark:text-white col-span-3 dark:hover:text-gray-900 tracking-widest bg-gray-100">
                        Pokaż cały rok
                    </button>
                </div>

        <!--CONTENT-->
        <x-container-content>
            <!--MOBILE VIEW-->
            <x-list :items="$leaves" emptyMessage="Brak użytkowników do wyświetlenia.">
                @foreach ($leaves as $leave)
                <x-card-leave-pending :leave="$leave" />
                @endforeach
                <x-loader-leave-pending-card id="loader-card" />
            </x-list>
            <!--MOBILE VIEW-->

            <!--PC VIEW-->
            <x-table :separated-header="true"
                :headers="['Pracownik', 'Status', 'Ikona', 'Wniosek', 'Kiedy', 'Zrealizowano', 'Edycja', 'Akceptuj', 'Odrzuć', '']"
                :items="$leaves"
                :checkBox="false"
                emptyMessage="Brak użytkowników do wyświetlenia.">
                @foreach($leaves as $leave)
                <x-row-leave-pending :leave="$leave" />
                @endforeach
                <x-loader-leave-pending id="loader" />
            </x-table>
            <!--PC VIEW-->
            <x-loader-script>
                {{ route('api.v1.leave.pending.get') }}
            </x-loader-script>
            <script>
                $(document).ready(function() {
                    // Nasłuchujemy na zmianę (kliknięcie) na każdym elemencie z klasą 'toggle-status'
                    $(document).on('change', '.toggle-status', function() {
                        var leaveId = $(this).data('leave-id'); // Pobieramy ID z atrybutu data-leave-id
                        var isChecked = $(this).is(':checked'); // Sprawdzamy nowy stan przełącznika
                        console.log(leaveId);
                        $.ajax({
                            url: '{{ route("leave.pending.toggle", "")}}/' + leaveId,
                            type: 'GET',
                            success: function(response) {
                                if (response.success) {
                                    if (response.new_status == true) {
                                        $('.is_used_'+ leaveId).addClass('hidden')
                                        $('.status_'+ leaveId).text('zrealizowane')
                                    } else {
                                        $('.is_used_'+ leaveId).removeClass('hidden')
                                        $('.status_'+ leaveId).text('zaakceptowane')
                                    }
                                    toastr.success('Status wniosku zmieniony');
                                    window.location.reload();
                                    console.log('Status wniosku zmieniony');
                                    // Opcjonalnie: możesz wyświetlić komunikat dla użytkownika
                                } else {
                                    toastr.error('Błąd podczas zmiany statusu.');
                                    // Cofamy stan przełącznika, jeśli operacja się nie powiodła
                                    $(this).prop('checked', !isChecked);
                                }
                            },
                            error: function(xhr, status, error) {
                                toastr.error('Błąd podczas zmiany statusu.');
                                console.error(error);
                                // Cofamy stan przełącznika
                                $(this).prop('checked', !isChecked);
                                var $togglesToRevert = $('.sync-toggle[data-leave-id="' + id + '"]');
                                $togglesToRevert.prop('checked', !isChecked);
                            }
                        });
                    });
                    $('.sync-toggle').on('change', function() {
                        var leaveId = $(this).data('leave-id');
                        var newState = $(this).is(':checked');
                        var $relatedToggles = $('.sync-toggle[data-leave-id="' + leaveId + '"]');
                        $relatedToggles.prop('checked', newState);
                        sendToggleRequest(leaveId, newState);
                    });
                });
            </script>
        </x-container-content>
    </x-main>
    @else
    @include('admin.elements.end_config')
    @endif
<x-leave.details-modal />
</x-app-layout>
