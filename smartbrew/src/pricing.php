<?php
declare(strict_types=1);

const SB_SIZE_DELTA = ['S' => 0, 'M' => 800, 'L' => 1600];
const SB_MILK_DELTA = ['dairy' => 0, 'oat' => 500, 'almond' => 500, 'soy' => 400, 'none' => 0];
const SB_SHOT_MMK = 800;
const SB_SYRUP_MMK = 500;
const SB_WHIP_MMK = 600;
const SB_SYRUPS = ['none' => 'No extra syrup', 'caramel' => 'Caramel', 'vanilla' => 'Vanilla', 'hazelnut' => 'Hazelnut'];
const SB_SWEETNESS = ['none' => 'No sugar', 'low' => 'Lightly sweet', 'medium' => 'Balanced', 'high' => 'Extra sweet'];
const SB_MILKS = ['dairy' => 'Dairy milk', 'oat' => 'Oat', 'almond' => 'Almond', 'soy' => 'Soy', 'none' => 'No milk'];

function sb_price_rules(): array
{
    return [
        'size' => SB_SIZE_DELTA,
        'milk' => SB_MILK_DELTA,
        'shot' => SB_SHOT_MMK,
        'syrup' => SB_SYRUP_MMK,
        'whip' => SB_WHIP_MMK,
    ];
}

function sb_temps(array $product): array
{
    $raw = trim((string) ($product['temperatures'] ?? ''));
    if ($raw === '') {
        return [];
    }
    return array_values(array_filter(explode(',', $raw)));
}

function sb_quote(array $product, array $selection): array
{
    $unit = (int) $product['base_price_mmk'];
    $size = null;
    $temp = null;
    $sweet = null;
    $milk = null;
    $extras = [];

    if ((int) $product['allow_size'] === 1) {
        $size = strtoupper((string) ($selection['size'] ?? 'M'));
        if (!isset(SB_SIZE_DELTA[$size])) {
            return ['error' => 'Choose a cup size.'];
        }
        $unit += SB_SIZE_DELTA[$size];
    }

    $temps = sb_temps($product);
    if ($temps) {
        $temp = (string) ($selection['temperature'] ?? $temps[0]);
        if (!in_array($temp, $temps, true)) {
            return ['error' => 'That temperature is not served for this drink.'];
        }
    }

    if ((int) $product['allow_sweet'] === 1) {
        $sweet = (string) ($selection['sweetness'] ?? 'medium');
        if (!isset(SB_SWEETNESS[$sweet])) {
            return ['error' => 'Choose a sweetness level.'];
        }
    }

    if ((int) $product['allow_milk'] === 1) {
        $milk = (string) ($selection['milk'] ?? 'dairy');
        if (!isset(SB_MILK_DELTA[$milk])) {
            return ['error' => 'Choose a milk option.'];
        }
        $unit += SB_MILK_DELTA[$milk];
    }

    if ((int) $product['allow_shot'] === 1 && !empty($selection['shot'])) {
        $unit += SB_SHOT_MMK;
        $extras[] = 'Extra shot';
    }

    if ((int) $product['allow_syrup'] === 1) {
        $syrup = (string) ($selection['syrup'] ?? 'none');
        if (!isset(SB_SYRUPS[$syrup])) {
            return ['error' => 'Choose a syrup.'];
        }
        if ($syrup !== 'none') {
            $unit += SB_SYRUP_MMK;
            $extras[] = SB_SYRUPS[$syrup] . ' syrup';
        }
    }

    if ((int) $product['allow_whip'] === 1 && !empty($selection['whip'])) {
        $unit += SB_WHIP_MMK;
        $extras[] = 'Whipped cream';
    }

    $qty = (int) ($selection['qty'] ?? 1);
    if ($qty < 1 || $qty > 6) {
        return ['error' => 'Quantity must be between 1 and 6.'];
    }

    return [
        'error' => null,
        'qty' => $qty,
        'unit_price' => $unit,
        'line_total' => $unit * $qty,
        'size' => $size,
        'temperature' => $temp,
        'sweetness' => $sweet,
        'milk' => $milk,
        'extras' => $extras ? implode(', ', $extras) : null,
        'shot' => (int) $product['allow_shot'] === 1 && !empty($selection['shot']) ? 1 : 0,
        'syrup' => (string) ($selection['syrup'] ?? 'none'),
        'whip' => (int) $product['allow_whip'] === 1 && !empty($selection['whip']) ? 1 : 0,
    ];
}

function sb_default_selection(array $product, ?array $customer): array
{
    $temps = sb_temps($product);
    $prefTemp = $customer['temperature'] ?? 'either';
    $temperature = $temps[0] ?? null;
    if ($temps) {
        if ($prefTemp === 'hot' && in_array('hot', $temps, true)) {
            $temperature = 'hot';
        } elseif ($prefTemp === 'iced' && in_array('iced', $temps, true)) {
            $temperature = 'iced';
        } elseif (in_array('iced', $temps, true) && (int) date('G') >= 12) {
            $temperature = 'iced';
        }
    }
    $milk = 'dairy';
    if ((int) $product['allow_milk'] === 1 && isset(SB_MILK_DELTA[(string) ($customer['milk'] ?? '')])) {
        $milk = (string) $customer['milk'];
    }
    $sweet = 'medium';
    if ((int) $product['allow_sweet'] === 1 && isset(SB_SWEETNESS[(string) ($customer['sweetness'] ?? '')])) {
        $sweet = (string) $customer['sweetness'];
    }
    return [
        'size' => (int) $product['allow_size'] === 1 ? 'M' : '',
        'temperature' => (string) $temperature,
        'sweetness' => $sweet,
        'milk' => $milk,
        'shot' => 0,
        'syrup' => 'none',
        'whip' => 0,
        'qty' => 1,
    ];
}

function sb_reward_discount(array $reward, int $subtotal, bool $hasSizedDrink): int
{
    $type = $reward['reward_type'];
    $value = (int) $reward['reward_value'];
    if ($type === 'discount_mmk') {
        return min($value, $subtotal);
    }
    if ($type === 'size_upgrade') {
        return $hasSizedDrink ? min($value, $subtotal) : 0;
    }
    if ($type === 'free_drink') {
        return min($value, $subtotal);
    }
    return 0;
}

function sb_option_label(array $line): string
{
    $parts = [];
    if (!empty($line['size'])) {
        $parts[] = ['S' => 'Small', 'M' => 'Medium', 'L' => 'Large'][$line['size']] ?? $line['size'];
    }
    if (!empty($line['temperature'])) {
        $parts[] = ucfirst((string) $line['temperature']);
    }
    if (!empty($line['sweetness']) && isset(SB_SWEETNESS[$line['sweetness']])) {
        $parts[] = SB_SWEETNESS[$line['sweetness']];
    }
    if (!empty($line['milk']) && isset(SB_MILKS[$line['milk']]) && $line['milk'] !== 'dairy') {
        $parts[] = SB_MILKS[$line['milk']];
    }
    if (!empty($line['extras'])) {
        $parts[] = (string) $line['extras'];
    }
    return $parts ? implode(' · ', $parts) : 'Standard';
}
