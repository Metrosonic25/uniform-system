\
<?php
/**
 * AAFC S/R/L sizing helpers (inseam in CM).
 * Drop this file into: /includes/aafc_sizing.php
 *
 * Usage in your cadets/view.php:
 *   require_once $APP_ROOT . '/includes/aafc_sizing.php';
 *   $lenCode   = aafc_len_code($inseam, $height ?? null);
 *   $sizeLabel = aafc_apply_srl_if_needed($uniformItem, $sizeLabel, $lenCode);
 */

/**
 * Decide S/R/L based on INSEAM (cm) first, then optional HEIGHT (cm) fallback.
 */
function aafc_len_code($inseam_cm, $height_cm = null): string {
  if ($inseam_cm !== null && trim((string)$inseam_cm) !== '') {
    $in = (float)$inseam_cm;

    // Inseam (cm) -> S/R/L (adjust to match your official guide if needed)
    if ($in < 75) return 'S';
    if ($in <= 82) return 'R';
    return 'L';
  }

  if ($height_cm !== null && trim((string)$height_cm) !== '') {
    $h = (float)$height_cm;

    // Height (cm) fallback
    if ($h < 170) return 'S';
    if ($h <= 183) return 'R';
    return 'L';
  }

  return '';
}

/**
 * Append S/R/L suffix if the item uses S/R/L and the size doesn't already end with S/R/L.
 * Example: size_label "80" + lenCode "R" => "80R"
 */
function aafc_apply_srl_if_needed(string $uniformItem, string $sizeLabel, string $lenCode): string {
  $sizeLabel = trim($sizeLabel);
  $lenCode   = strtoupper(trim($lenCode));

  if ($lenCode === '') return $sizeLabel;

  // Already has S/R/L at the end? leave it
  if ($sizeLabel !== '' && preg_match('/[SRL]$/i', $sizeLabel)) return $sizeLabel;

  // Only apply to items that actually use S/R/L sizing in your stock list.
  // Add/remove names to match YOUR item names exactly.
  $needs = [
    'Trousers, Male, SD, RAAF Blue, Heavy Weight',
    'TROUSERS, CAMOUFLAGE PATTERN, FIELD, GPUAF',
    'COAT, CAMOUFLAGE PATTERN, GPUAF',
  ];

  foreach ($needs as $n) {
    if (strcasecmp($uniformItem, $n) === 0) {
      return $sizeLabel . $lenCode;
    }
  }

  return $sizeLabel;
}
