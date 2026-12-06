<?php
/* Logo ASA (Proposta A - Clássica renovada). $logo_claro = true para fundo azul. */
$__l = !empty($logo_claro);
$__letra = $__l ? '#FFFFFF' : '#D62718';
$__sombra = $__l ? '#D62718' : '#F2B33D';
$__asa = $__l ? '#F2B33D' : '#12306E';
$__sub = $__l ? '#FFFFFF' : '#12306E';
?>
<svg class="logo-asa" viewBox="0 0 300 190" role="img" aria-label="ASA Vende Ônibus">
  <text x="153" y="91" text-anchor="middle" font-family="Archivo, 'Arial Black', sans-serif" font-weight="900" font-size="92" letter-spacing="2" fill="<?= $__sombra ?>">ASA</text>
  <text x="150" y="88" text-anchor="middle" font-family="Archivo, 'Arial Black', sans-serif" font-weight="900" font-size="92" letter-spacing="2" fill="<?= $__letra ?>">ASA</text>
  <g transform="translate(0,96)">
    <path d="M100 8 L150 62 L200 8" fill="none" stroke="<?= $__asa ?>" stroke-width="10"/>
    <path d="M10 14H104 M35 26H115 M60 38H126 M196 14H290 M185 26H265 M174 38H240" stroke="<?= $__asa ?>" stroke-width="6"/>
  </g>
  <text x="150" y="184" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-weight="600" font-size="15" letter-spacing="6" fill="<?= $__sub ?>">VENDE ÔNIBUS</text>
</svg>
