@php
    $nextOrderStep = match ($order->preparation_status) {
        'pending' => ['accepted', 'Accepter'],
        'accepted' => ['preparing', 'Commencer la préparation'],
        'preparing' => ['ready', 'Marquer prête'],
        'ready' => ['served', 'Marquer servie'],
        'served' => ['completed', 'Terminer'],
        default => null,
    };
@endphp
@if($nextOrderStep && in_array($nextOrderStep[0], $allowedOrderStatuses ?? [], true))
    <button type="button" class="btn-advance-order order-step-alarm rounded-brand px-3 py-2 text-xs font-bold disabled:cursor-wait" data-id="{{ $order->id }}" data-status="{{ $nextOrderStep[0] }}">{{ $nextOrderStep[1] }}</button>
@endif
