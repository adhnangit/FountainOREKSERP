<?php

namespace App\Support;

use App\Models\ImportOrder;

/**
 * Money maths for an import PO: what the supplier is owed, what has been
 * paid, and the landed cost of every machine in LKR.
 *
 * Supplier goods (machines + wooden packing) are valued at the rates the
 * payments were actually made at; any unpaid balance is valued at the PO's
 * rate. Every shared cost — inland transport, port, cargo freight, clearance,
 * forklift, local transport, bank charges — is split across the machine lines
 * by gross weight, CBM or value (the PO's allocation_basis).
 */
class ImportCosting
{
    public const BASES = ['weight', 'cbm', 'value'];

    public static function summarize(ImportOrder $order): array
    {
        $order->loadMissing(['items', 'payments']);
        $rate = (float) $order->rate_inr_lkr;

        // ── Supplier side (INR) ──────────────────────────────────────────
        $machinesInr = 0.0;
        $packingInr = 0.0;
        foreach ($order->items as $item) {
            $machinesInr += $item->qty * (float) $item->unit_price_inr;
            $packingInr += (float) $item->packing_charge_inr;
        }
        $supplierInr = $machinesInr + $packingInr;

        $paidInr = (float) $order->payments->sum('amount_inr');
        $paidLkr = (float) $order->payments->sum('amount_lkr');
        $bankChargesLkr = (float) $order->payments->sum('bank_charges_lkr');
        $balanceInr = $supplierInr - $paidInr;

        $supplierLkr = $paidLkr + max(0, $balanceInr) * $rate;
        $effectiveRate = $supplierInr > 0 ? $supplierLkr / $supplierInr : $rate;

        // ── Shared costs (LKR) ───────────────────────────────────────────
        $freightLkr = (float) $order->cargo_weight_kg * (float) $order->cargo_rate_per_kg;
        $shared = [
            // INR charges convert at the rate of the day they were paid (falls back to the PO rate)
            'transport'       => (float) $order->transport_amount_inr * ((float) $order->transport_rate ?: $rate),
            'port'            => (float) $order->port_charge_inr * ((float) $order->port_rate ?: $rate),
            'freight'         => $freightLkr,
            'clearance'       => (float) $order->cargo_clearance_charge,
            'cargo_other'     => (float) $order->cargo_other_charges,
            'forklift'        => (float) $order->forklift_charge,
            'local_transport' => (float) $order->local_transport_charge,
            'bank_charges'    => $bankChargesLkr,
        ];

        // ── Allocation weights per line ──────────────────────────────────
        $basis = in_array($order->allocation_basis, self::BASES, true) ? $order->allocation_basis : 'weight';
        $weights = self::lineWeights($order, $basis);
        $usedBasis = $basis;
        if (array_sum($weights) <= 0 && $basis !== 'value') {
            $weights = self::lineWeights($order, 'value');
            $usedBasis = 'value';
        }
        if (array_sum($weights) <= 0) {
            $weights = $order->items->mapWithKeys(fn ($i) => [$i->id => (float) $i->qty])->all();
            $usedBasis = 'qty';
        }
        $weightTotal = array_sum($weights) ?: 1;

        // ── Per machine ──────────────────────────────────────────────────
        $lines = [];
        foreach ($order->items as $item) {
            $lineInr = $item->qty * (float) $item->unit_price_inr;
            $share = ($weights[$item->id] ?? 0) / $weightTotal;
            $costs = [
                'machine' => $lineInr * $effectiveRate,
                'packing' => (float) $item->packing_charge_inr * $effectiveRate,
            ];
            foreach ($shared as $key => $amount) {
                $costs[$key] = $amount * $share;
            }
            $landed = array_sum($costs);

            $lines[] = [
                'item_id'         => $item->id,
                'name'            => $item->name,
                'model'           => $item->model,
                'qty'             => $item->qty,
                'unit_price_inr'  => round((float) $item->unit_price_inr, 2),
                'line_inr'        => round($lineInr, 2),
                'line_lkr_po'     => round($lineInr * $rate, 2),
                'share_percent'   => round($share * 100, 2),
                'costs'           => array_map(fn ($v) => round($v, 2), $costs),
                'landed_lkr'      => round($landed, 2),
                'landed_unit_lkr' => round($item->qty > 0 ? $landed / $item->qty : $landed, 2),
                'net_weight_kg'   => $item->net_weight_kg !== null ? round($item->qty * (float) $item->net_weight_kg, 2) : null,
                'gross_weight_kg' => $item->gross_weight_kg !== null ? round($item->qty * (float) $item->gross_weight_kg, 2) : null,
                'cbm'             => $item->cbm !== null ? round($item->qty * (float) $item->cbm, 4) : null,
            ];
        }

        $sharedTotal = array_sum($shared);
        $goodsLkr = $supplierInr * $effectiveRate;

        return [
            'rate'             => $rate,
            'effective_rate'   => round($effectiveRate, 6),
            'basis'            => $basis,
            'basis_used'       => $usedBasis,
            'machines_inr'     => round($machinesInr, 2),
            'packing_inr'      => round($packingInr, 2),
            'supplier_inr'     => round($supplierInr, 2),
            'supplier_lkr_po'  => round($supplierInr * $rate, 2),
            'paid_inr'         => round($paidInr, 2),
            'paid_lkr'         => round($paidLkr, 2),
            'balance_inr'      => round($balanceInr, 2),
            'balance_lkr'      => round(max(0, $balanceInr) * $rate, 2),
            'paid_percent'     => $supplierInr > 0 ? round(min(100, $paidInr / $supplierInr * 100), 1) : 0,
            'shared'           => array_map(fn ($v) => round($v, 2), $shared),
            'shared_total'     => round($sharedTotal, 2),
            'goods_lkr'        => round($goodsLkr, 2),
            'landed_lkr'       => round($goodsLkr + $sharedTotal, 2),
            'units'            => (int) $order->items->sum('qty'),
            'gross_weight_kg'  => round((float) $order->items->sum(fn ($i) => $i->qty * (float) $i->gross_weight_kg), 2),
            'net_weight_kg'    => round((float) $order->items->sum(fn ($i) => $i->qty * (float) $i->net_weight_kg), 2),
            'cbm'              => round((float) $order->items->sum(fn ($i) => $i->qty * (float) $i->cbm), 4),
            'lines'            => $lines,
        ];
    }

    /** item id => allocation weight for one basis. */
    private static function lineWeights(ImportOrder $order, string $basis): array
    {
        $out = [];
        foreach ($order->items as $item) {
            $out[$item->id] = match ($basis) {
                'weight' => $item->qty * (float) ($item->gross_weight_kg ?? $item->net_weight_kg ?? 0),
                'cbm'    => $item->qty * (float) ($item->cbm ?? 0),
                default  => $item->qty * (float) $item->unit_price_inr,
            };
        }
        return $out;
    }
}
