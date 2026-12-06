<?php
/**
 * Transforma $_FILES['campo'] (simples ou múltiplo) numa lista de arquivos.
 */
function lista_uploads($campo)
{
    if (empty($_FILES[$campo])) {
        return [];
    }
    $f = $_FILES[$campo];
    if (!is_array($f['name'])) {
        return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $lista = [];
    foreach ($f['name'] as $i => $nome) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $lista[] = [
            'name' => $nome, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $lista;
}

function garantir_pasta($dir)
{
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('Não foi possível criar a pasta de imagens: ' . $dir);
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('A pasta de imagens não permite gravação: ' . $dir);
    }
}

/**
 * Valida e grava uma imagem enviada, reduzindo o tamanho se for grande.
 * $formato: 'jpg' converte para JPG; 'manter' mantém PNG/WebP (logos com fundo transparente).
 * Devolve o nome do arquivo gravado.
 */
function salvar_imagem(array $arq, $destDir, $prefixo, $maxLado, $formato = 'jpg', $sufixo = '')
{
    if ($arq['error'] !== UPLOAD_ERR_OK) {
        $erros = [
            UPLOAD_ERR_INI_SIZE => 'é maior que o limite do servidor',
            UPLOAD_ERR_FORM_SIZE => 'é muito grande',
            UPLOAD_ERR_PARTIAL => 'chegou incompleta',
        ];
        throw new RuntimeException('A imagem "' . $arq['name'] . '" ' . ($erros[$arq['error']] ?? 'não pôde ser enviada') . '.');
    }
    if ($arq['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('A imagem "' . $arq['name'] . '" passa de 15 MB.');
    }
    $info = @getimagesize($arq['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($tipos[$info[2]])) {
        throw new RuntimeException('O arquivo "' . $arq['name'] . '" não é uma imagem JPG, PNG, WebP ou GIF.');
    }
    garantir_pasta($destDir);

    $extOrig = $tipos[$info[2]];
    $base = $prefixo . date('Ymd-His') . '-' . bin2hex(random_bytes(4));

    // Sem a biblioteca GD: grava o arquivo como veio.
    if (!function_exists('imagecreatetruecolor')) {
        $nome = $base . $sufixo . '.' . $extOrig;
        if (!move_uploaded_file($arq['tmp_name'], $destDir . '/' . $nome) && !copy($arq['tmp_name'], $destDir . '/' . $nome)) {
            throw new RuntimeException('Não foi possível gravar a imagem "' . $arq['name'] . '".');
        }
        return $nome;
    }

    $origem = carregar_imagem_gd($arq['tmp_name'], $info[2]);
    $res = gravar_imagem_gd($origem, $destDir, $base . $sufixo, $maxLado, $formato === 'jpg' ? 'jpg' : ($extOrig === 'gif' ? 'png' : $extOrig));
    imagedestroy($origem);
    return $res;
}

/** Grava duas versões (grande e miniatura) de uma foto de veículo. */
function salvar_foto_veiculo(array $arq)
{
    if (!function_exists('imagecreatetruecolor')) {
        $nome = salvar_imagem($arq, FOTOS_DIR, 'v-', 1600, 'jpg');
        return ['full' => $nome, 'mini' => $nome];
    }
    $info = @getimagesize($arq['tmp_name']);
    $full = salvar_imagem($arq, FOTOS_DIR, 'v-', 1600, 'jpg');
    $img = carregar_imagem_gd(FOTOS_DIR . '/' . $full, IMAGETYPE_JPEG);
    $mini = gravar_imagem_gd($img, FOTOS_DIR, pathinfo($full, PATHINFO_FILENAME) . '_mini', 480, 'jpg');
    imagedestroy($img);
    return ['full' => $full, 'mini' => $mini];
}

function carregar_imagem_gd($caminho, $tipo)
{
    switch ($tipo) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($caminho); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($caminho); break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($caminho) : false; break;
        case IMAGETYPE_GIF:  $img = @imagecreatefromgif($caminho); break;
        default: $img = false;
    }
    if (!$img) {
        throw new RuntimeException('Não foi possível ler a imagem.');
    }
    // Fotos de celular: corrige a rotação
    if ($tipo === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($caminho);
        $o = isset($exif['Orientation']) ? (int)$exif['Orientation'] : 1;
        $graus = [3 => 180, 6 => -90, 8 => 90];
        if (isset($graus[$o])) {
            $girada = imagerotate($img, $graus[$o], 0);
            if ($girada) {
                imagedestroy($img);
                $img = $girada;
            }
        }
    }
    return $img;
}

function gravar_imagem_gd($img, $destDir, $nomeSemExt, $maxLado, $ext)
{
    $w = imagesx($img);
    $h = imagesy($img);
    $escala = min(1, $maxLado / max($w, $h));
    $nw = max(1, (int)round($w * $escala));
    $nh = max(1, (int)round($h * $escala));

    $nova = imagecreatetruecolor($nw, $nh);
    if ($ext === 'jpg') {
        imagefill($nova, 0, 0, imagecolorallocate($nova, 255, 255, 255));
    } else {
        imagealphablending($nova, false);
        imagesavealpha($nova, true);
        imagefill($nova, 0, 0, imagecolorallocatealpha($nova, 0, 0, 0, 127));
    }
    imagecopyresampled($nova, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $nome = $nomeSemExt . '.' . $ext;
    $destino = $destDir . '/' . $nome;
    if ($ext === 'png') {
        $ok = imagepng($nova, $destino, 7);
    } elseif ($ext === 'webp' && function_exists('imagewebp')) {
        $ok = imagewebp($nova, $destino, 85);
    } else {
        $nome = $nomeSemExt . '.jpg';
        $destino = $destDir . '/' . $nome;
        $ok = imagejpeg($nova, $destino, 82);
    }
    imagedestroy($nova);
    if (!$ok) {
        throw new RuntimeException('Não foi possível gravar a imagem.');
    }
    return $nome;
}

/** Apaga um arquivo de imagem só se ele estiver dentro da pasta indicada. */
function apagar_arquivo($dir, $nome)
{
    $nome = basename((string)$nome);
    if ($nome === '' || $nome === '.' || $nome === '..') {
        return;
    }
    $c = $dir . '/' . $nome;
    if (is_file($c)) {
        @unlink($c);
    }
}
