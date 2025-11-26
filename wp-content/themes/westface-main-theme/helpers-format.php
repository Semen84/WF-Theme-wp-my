<?php

function wf_format_meta_value($key, $value)
{
    if ($value === '' || $value === null) {
    return '';
    }
    $normalized = is_string($value) ? str_replace(',', '.', $value) : $value;

    if ($key === '_area_m2') {
    $num = floatval($normalized);
    return number_format($num, 2, ',', '') . ' m²';
    }

    if ($key === '_width_mm' || $key === '_height_mm' || $key === '_available_lengths_mm' || $key === '_available_heights_mm' || $key === '_available_thicknesses_mm') {
    $num = floatval($normalized);
    return number_format($num, 0, ',', '') . ' mm';
    }

    if (in_array($key, array('_structural_durability', '_warranty', '_maintenance_interval'), true)) {
    $val = trim((string) $value);
    if (!preg_match('/\\bvuotta$/iu', $val)) {
        $val .= ' vuotta';
    }
    return esc_html($val);
    }
    if ($key === '_delivery_time') {
    $val = trim((string) $value);
    if (!preg_match('/\\bpäivää$/iu', $val)) {
        $val .= ' päivää';
    }
    return esc_html($val);
    }
    if ($key === 'rgb_color_etu' || $key === 'rgb_color_taka' || $key === '_vkoodi' || $key === '_vkoodi_taka') {
    $color = trim($value);
    $chip  = '<span style="display:inline-block;width:12px;height:12px;border:1px solid #ddd;border-radius:2px;margin-right:6px;vertical-align:middle;background:'
        . esc_attr($color) . '"></span>';
    return $chip . '<span>' . esc_html($value) . '</span>';
    }
    return esc_html($value);
}

// Helper to format attribute values based on their label
function wf_format_attribute_value($label, $value)
{
  $val = trim((string) $value);
  if (preg_match('/paksu.*\\(mm\\)/i', (string) $label)) {
    $parts = preg_split('/\\s*,\\s*/', $val);
    foreach ($parts as &$p) {
      if ($p !== '' && !preg_match('/mm\\b/i', $p)) {
        $p .= ' mm';
      }
    }
    $val = implode(', ', $parts);
  }
  return esc_html($val);
}