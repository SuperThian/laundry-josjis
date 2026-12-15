<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\ServiceVariant;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh perhitungan harga dilakukan di server. Nominal dalam integer rupiah,
 * kuantitas dalam string desimal (bcmath) agar bebas floating point.
 */
class PricingService
{
    public static function money(string|int|float $price, string|int|float $qty): int
    {
        return (int) bcadd(bcmul((string) $price, (string) $qty, 4), '0.5', 0);
    }

    public static function normQty(string|int|float|null $qty): string
    {
        $q = str_replace(',', '.', trim((string) $qty));

        return is_numeric($q) && bccomp($q, '0', 4) >= 0 ? bcadd($q, '0', 2) : '0.00';
    }

    /** Berat/jumlah yang ditagihkan: pembulatan (jika ada) lalu minimum pembayaran. */
    public function billedQty(string $qty, ?string $minQty, string|float $roundingStep = 0): string
    {
        $qty = self::normQty($qty);
        $step = (string) $roundingStep;
        if (is_numeric($step) && bccomp($step, '0', 2) > 0) {
            $div = bcdiv($qty, $step, 6);
            $whole = bcadd($div, '0', 0);
            if (bccomp($div, $whole, 6) > 0) {
                $whole = bcadd($whole, '1', 0);
            }
            $qty = bcmul($whole, $step, 2);
        }
        if ($minQty !== null && bccomp((string) $minQty, '0', 2) > 0 && bccomp($qty, (string) $minQty, 2) < 0) {
            $qty = bcadd((string) $minQty, '0', 2);
        }

        return $qty;
    }

    /**
     * Hitung satu item.
     *
     * @param  array{price_unit:string,unit_price:int,min_qty:?string,rounding_step:string|float}  $snap
     * @param  list<array{addon_id:?int,name:string,unit:string,unit_price:int,qty:string|int|float}>  $addons
     * @return array{billed_qty:string,line_total:int,addons:list<array>,addons_total:int}
     */
    public function priceItem(array $snap, string $qty, array $addons): array
    {
        $min = $snap['price_unit'] === 'kg' ? ($snap['min_qty'] ?? null) : null;
        $billed = $this->billedQty($qty, $min !== null ? (string) $min : null, $snap['rounding_step'] ?? 0);
        if ($snap['price_unit'] === 'pcs') {
            $billed = bcadd((string) max(0, (int) ceil((float) $qty)), '0', 2);
        }
        $line = self::money($snap['unit_price'], $billed);

        $rows = [];
        $sum = 0;
        foreach ($addons as $a) {
            $aq = match ($a['unit']) {
                'kg' => $billed,
                'pcs' => bcadd((string) max(1, (int) $a['qty']), '0', 2),
                default => '1.00',
            };
            $total = self::money($a['unit_price'], $aq);
            $rows[] = $a + ['qty' => $aq, 'total' => $total];
            $sum += $total;
        }

        return ['billed_qty' => $billed, 'line_total' => $line, 'addons' => $rows, 'addons_total' => $sum];
    }

    /**
     * Normalisasi input add-on [addon_id => qty] menjadi daftar snapshot, memvalidasi kompatibilitas.
     *
     * @return list<array>
     */
    public function resolveAddons(\App\Models\Service $service, array $selection, string $field = 'items'): array
    {
        $allowed = $service->addons()->where('addons.is_active', true)->get()->keyBy('id');
        $out = [];
        $scentSeen = false;
        foreach ($selection as $addonId => $qty) {
            $addon = $allowed[(int) $addonId] ?? null;
            if (! $addon) {
                throw ValidationException::withMessages([$field => 'Add-on tidak tersedia untuk layanan '.$service->name.'.']);
            }
            if ($addon->unit === 'kg' && $service->price_unit !== 'kg') {
                throw ValidationException::withMessages([$field => $addon->name.' hanya untuk layanan per kg.']);
            }
            if ($addon->group === 'scent') {
                if ($scentSeen) {
                    throw ValidationException::withMessages([$field => 'Pilih satu jenis pewangi saja.']);
                }
                $scentSeen = true;
            }
            $out[] = [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'unit' => $addon->unit,
                'unit_price' => (int) $addon->price,
                'qty' => $addon->unit === 'pcs' ? max(1, (int) $qty) : 1,
            ];
        }

        return $out;
    }

    /** Snapshot harga/paket dari master (disimpan pada order_items). */
    public function snapshot(ServiceVariant $v): array
    {
        $v->loadMissing('service.category', 'speed');
        $s = $v->service;

        return [
            'service_id' => $s->id,
            'service_variant_id' => $v->id,
            'category_name' => $s->category->name,
            'service_name' => $s->name,
            'speed_code' => $v->speed->code,
            'speed_name' => $v->speed->name,
            'speed_kind' => $v->speed->kind,
            'duration_hours' => $v->speed->duration_hours,
            'price_unit' => $s->price_unit,
            'unit_price' => (int) $v->price,
            'min_qty' => $s->price_unit === 'kg' ? $s->min_qty : null,
            'rounding_step' => $s->rounding_step ?? 0,
        ];
    }

    /**
     * Gabungkan baris identik (layanan+paket yang sama) lalu hitung estimasi.
     * Input: [['variant_id'=>, 'qty'=>, 'addons'=>[id=>qty], 'notes'=>?]].
     *
     * @return list<array> item siap disimpan (snapshot + estimasi)
     */
    public function quote(array $lines): array
    {
        $merged = [];
        foreach ($lines as $l) {
            $vid = (int) ($l['variant_id'] ?? 0);
            $qty = self::normQty($l['qty'] ?? 0);
            if ($vid <= 0 || bccomp($qty, '0', 2) <= 0) {
                throw ValidationException::withMessages(['items' => 'Jumlah/berat setiap layanan harus lebih dari 0.']);
            }
            if (isset($merged[$vid])) {
                $merged[$vid]['qty'] = bcadd($merged[$vid]['qty'], $qty, 2);
                foreach (($l['addons'] ?? []) as $aid => $aq) {
                    $merged[$vid]['addons'][$aid] = max((int) ($merged[$vid]['addons'][$aid] ?? 0), (int) $aq);
                }
                $merged[$vid]['notes'] = trim(($merged[$vid]['notes'] ?? '').' '.($l['notes'] ?? ''));
            } else {
                $merged[$vid] = ['variant_id' => $vid, 'qty' => $qty, 'addons' => $l['addons'] ?? [], 'notes' => $l['notes'] ?? null];
            }
        }

        $variants = ServiceVariant::with('service.category', 'service.steps', 'speed')->whereIn('id', array_keys($merged))->get()->keyBy('id');
        $items = [];
        foreach ($merged as $vid => $m) {
            $v = $variants[$vid] ?? null;
            if (! $v) {
                throw ValidationException::withMessages(['items' => 'Layanan tidak ditemukan.']);
            }
            $snap = $this->snapshot($v);
            $addons = $this->resolveAddons($v->service, $m['addons']);
            $items[] = ['variant' => $v, 'snapshot' => $snap, 'estimated_qty' => $m['qty'], 'addon_inputs' => $addons, 'notes' => $m['notes'] ?: null];
        }

        return $this->priceAll($items, 'estimated_qty');
    }

    /**
     * Hitung seluruh item dan hilangkan pengenaan ganda add-on per-order.
     *
     * @param  list<array>  $items  tiap item memiliki 'snapshot', 'addon_inputs', dan kunci kuantitas $qtyKey
     */
    public function priceAll(array $items, string $qtyKey): array
    {
        $seenOrderAddons = [];
        foreach ($items as &$it) {
            $priced = $this->priceItem($it['snapshot'], (string) $it[$qtyKey], $it['addon_inputs']);
            foreach ($priced['addons'] as &$a) {
                if ($a['unit'] === 'order') {
                    if (isset($seenOrderAddons[$a['addon_id']])) {
                        $a['total'] = 0;      // sudah dikenakan pada item lain
                    }
                    $seenOrderAddons[$a['addon_id']] = true;
                }
            }
            unset($a);
            $priced['addons_total'] = array_sum(array_column($priced['addons'], 'total'));
            $it['priced'] = $priced;
        }
        unset($it);

        return $items;
    }

    public static function totals(array $items): array
    {
        $sub = array_sum(array_map(fn ($i) => $i['priced']['line_total'], $items));
        $add = array_sum(array_map(fn ($i) => $i['priced']['addons_total'], $items));

        return ['subtotal' => $sub, 'addons_total' => $add, 'total' => $sub + $add];
    }
}
