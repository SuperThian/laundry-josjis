@props(['status'])
@php($tone = ['unpaid' => 'red', 'pending' => 'amber', 'paid' => 'green', 'failed' => 'red', 'expired' => 'gray', 'partially_refunded' => 'amber', 'refunded' => 'gray'][$status] ?? 'gray')
<x-ui.badge :tone="$tone">{{ \App\Models\Order::PAYMENT_LABELS[$status] ?? $status }}</x-ui.badge>
