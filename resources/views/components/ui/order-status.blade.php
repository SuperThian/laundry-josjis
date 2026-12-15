@props(['status'])
@php($tone = ['pending_confirmation' => 'amber', 'awaiting_arrival' => 'blue', 'received' => 'blue', 'weighing' => 'blue', 'invoice_approved' => 'blue', 'in_production' => 'amber', 'quality_control' => 'amber', 'packing' => 'amber', 'ready_for_pickup' => 'lime', 'completed' => 'green', 'cancelled' => 'red', 'no_show' => 'gray'][$status] ?? 'gray')
<x-ui.badge :tone="$tone">{{ \App\Models\Order::STATUS_LABELS[$status] ?? $status }}</x-ui.badge>
