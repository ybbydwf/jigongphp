<?php
/**
 * 导出人员资料：Word(.docx) / Excel(.xlsx) / PDF
 * 含身份证号、银行卡/身份证照片（不含头像）
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';

require_login();
ensure_schema();

$uid = current_uid();
$format = isset($_GET['format']) ? strtolower($_GET['format']) : 'excel';
if (!in_array($format, array('word', 'excel', 'pdf'), true)) { $format = 'excel'; }

$ids = array();
if (isset($_GET['ids']) && trim($_GET['ids']) !== '') {
    foreach (explode(',', $_GET['ids']) as $v) {
        $v = (int)trim($v);
        if ($v > 0) { $ids[] = $v; }
    }
    $ids = array_values(array_unique($ids));
    if (!$ids) {
        header('HTTP/1.1 400 Bad Request');
        header('Content-Type: text/plain; charset=utf-8');
        echo '未选择要导出的成员';
        exit;
    }
}

$where = 'm.user_id = :u3 AND m.status = 1';
$params = array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid, ':u4' => $uid);
if ($ids) {
    $ph = array();
    foreach ($ids as $k => $v) {
        $name = ':mid' . $k;
        $ph[] = $name;
        $params[$name] = $v;
    }
    $where .= ' AND m.id IN (' . implode(',', $ph) . ')';
}

$pdo = db();
$stmt = $pdo->prepare('SELECT m.name, m.phone, m.job_type, m.id_card, m.bank_card, m.bank_name, m.bank_code,
                              m.bank_card_photo, m.id_card_front, m.id_card_back,
                              COALESCE((SELECT SUM(i.amount) FROM work_record_items i
                                        JOIN work_records r ON r.id = i.record_id
                                        WHERE i.member_id = m.id AND r.user_id = :u1 AND r.status = 1), 0)
                              + COALESCE((SELECT SUM(e.amount) FROM record_expenses e
                                        JOIN work_records r2 ON r2.id = e.record_id
                                        WHERE r2.user_id = :u4 AND r2.status = 1
                                          AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r2.id AND i2.member_id = m.id)), 0) AS earn,
                              COALESCE((SELECT SUM(pay.amount) FROM payments pay
                                        WHERE pay.member_id = m.id AND pay.user_id = :u2), 0) AS paid
                       FROM members m
                       WHERE ' . $where . '
                       ORDER BY m.is_default DESC, m.id ASC');
$stmt->execute($params);
$list = $stmt->fetchAll();

$headers = array('姓名', '手机号', '工种', '身份证号', '银行卡号', '开户行', '支付行号', '未付工资(元)', '银行卡照片', '身份证正面', '身份证反面');

/* 照片相对路径转绝对路径，且必须位于 uploads/ 内 */
function member_photo_abs($rel)
{
    $rel = trim((string)$rel);
    if ($rel === '' || strpos($rel, 'uploads/') !== 0) { return ''; }
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    return is_file($abs) ? $abs : '';
}

$rows = array();
$people = array();
$photosByRow = array();
foreach ($list as $m) {
    $unpaid = round((float)$m['earn'] - (float)$m['paid'], 2);
    $photos = array(
        member_photo_abs($m['bank_card_photo']),
        member_photo_abs($m['id_card_front']),
        member_photo_abs($m['id_card_back']),
    );
    $photosByRow[] = $photos;
    $rows[] = array(
        (string)$m['name'],
        (string)$m['phone'],
        (string)$m['job_type'],
        (string)$m['id_card'],
        (string)$m['bank_card'],
        (string)$m['bank_name'],
        (string)$m['bank_code'],
        $unpaid,
        $photos[0] !== '' ? '' : '未上传',
        $photos[1] !== '' ? '' : '未上传',
        $photos[2] !== '' ? '' : '未上传',
    );
    $people[] = array(
        'name' => (string)$m['name'],
        'fields' => array(
            array('姓名', (string)$m['name']),
            array('手机号', (string)$m['phone']),
            array('工种', (string)$m['job_type']),
            array('身份证号', (string)$m['id_card']),
            array('银行卡号', (string)$m['bank_card']),
            array('开户行', (string)$m['bank_name']),
            array('支付行号', (string)$m['bank_code']),
            array('未付工资', money_text($unpaid) . ' 元'),
        ),
        'photos' => array(
            array('label' => '银行卡照片', 'path' => $photos[0]),
            array('label' => '身份证正面', 'path' => $photos[1]),
            array('label' => '身份证反面', 'path' => $photos[2]),
        ),
    );
}

$cnName = '人员资料_' . date('Ymd') . ($format === 'word' ? '.docx' : ($format === 'excel' ? '.xlsx' : '.pdf'));
$asciiName = 'members_' . date('Ymd') . ($format === 'word' ? '.docx' : ($format === 'excel' ? '.xlsx' : '.pdf'));

function xesc($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function col_letter($n)
{
    $s = '';
    while ($n > 0) {
        $n--;
        $s = chr(65 + $n % 26) . $s;
        $n = (int)floor($n / 26);
    }
    return $s;
}

/* 手写 zip（仅存储不压缩），避免依赖 PHP zip 扩展 */
function zip_bytes($files)
{
    $body = '';
    $central = '';
    $offset = 0;
    $count = 0;
    $dosDate = 33;
    foreach ($files as $name => $content) {
        $crc = crc32($content);
        $size = strlen($content);
        $nameLen = strlen($name);
        $local = pack('V', 0x04034b50) . pack('v', 20) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', $nameLen) . pack('v', 0) . $name . $content;
        $body .= $local;
        $central .= pack('V', 0x02014b50) . pack('v', 20) . pack('v', 20)
            . pack('v', 0) . pack('v', 0) . pack('v', 0) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', $nameLen) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', 0) . pack('V', 0) . pack('V', $offset) . $name;
        $offset += strlen($local);
        $count++;
    }
    $end = pack('V', 0x06054b50) . pack('v', 0) . pack('v', 0)
        . pack('v', $count) . pack('v', $count)
        . pack('V', strlen($central)) . pack('V', strlen($body)) . pack('v', 0);
    return $body . $central . $end;
}

function img_ext($type)
{
    if ($type === IMAGETYPE_JPEG) { return 'jpg'; }
    if ($type === IMAGETYPE_PNG) { return 'png'; }
    if ($type === IMAGETYPE_GIF) { return 'gif'; }
    return '';
}

function img_content_type($ext)
{
    if ($ext === 'jpg' || $ext === 'jpeg') { return 'image/jpeg'; }
    if ($ext === 'png') { return 'image/png'; }
    return 'image/gif';
}

/**
 * Excel：文字表格 + 三张照片浮动在 J/K/L 列
 */
function build_xlsx($headers, $rows, $photosByRow)
{
    $media = array();      // 文件名 => 二进制
    $mediaByPath = array(); // 绝对路径 => 文件名
    $drawRels = array();    // rId => media 文件名
    $anchors = '';
    $imgId = 0;
    $rid = 0;

    $sheetRows = '';
    $r = 1;
    $cells = '';
    foreach ($headers as $i => $h) {
        $cells .= '<c r="' . col_letter($i + 1) . $r . '" t="inlineStr"><is><t>' . xesc($h) . '</t></is></c>';
    }
    $sheetRows .= '<row r="' . $r . '">' . $cells . '</row>';

    foreach ($rows as $ri => $row) {
        $r++;
        $cells = '';
        foreach ($row as $i => $v) {
            $ref = col_letter($i + 1) . $r;
            if ($i === 7) {
                $cells .= '<c r="' . $ref . '"><v>' . (0 + $v) . '</v></c>';
            } else {
                $cells .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . xesc($v) . '</t></is></c>';
            }
        }
        $sheetRows .= '<row r="' . $r . '" ht="46" customHeight="1">' . $cells . '</row>';

        if (isset($photosByRow[$ri])) {
            foreach ($photosByRow[$ri] as $ci => $abs) {
                if ($abs === '') { continue; }
                $info = @getimagesize($abs);
                if (!$info) { continue; }
                $ext = img_ext($info[2]);
                if ($ext === '') { continue; }
                if (!isset($mediaByPath[$abs])) {
                    $fileName = 'image' . (++$imgId) . '.' . $ext;
                    $media[$fileName] = @file_get_contents($abs);
                    if ($media[$fileName] === false) { unset($media[$fileName]); $imgId--; continue; }
                    $mediaByPath[$abs] = $fileName;
                }
                $fileName = $mediaByPath[$abs];
                $relKey = '';
                foreach ($drawRels as $k => $v) {
                    if ($v === $fileName) { $relKey = $k; break; }
                }
                if ($relKey === '') {
                    $relKey = 'rId' . (++$rid);
                    $drawRels[$relKey] = $fileName;
                }

                $max = 60.0; // 像素
                $scale = min($max / $info[0], $max / $info[1]);
                $cx = (int)round($info[0] * $scale) * 9525;
                $cy = (int)round($info[1] * $scale) * 9525;
                $col = 8 + $ci;
                $rowIdx = $ri + 1;

                $anchors .= '<xdr:oneCellAnchor>'
                    . '<xdr:from><xdr:col>' . $col . '</xdr:col><xdr:colOff>38100</xdr:colOff><xdr:row>' . $rowIdx . '</xdr:row><xdr:rowOff>38100</xdr:rowOff></xdr:from>'
                    . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/>'
                    . '<xdr:pic>'
                    . '<xdr:nvPicPr><xdr:cNvPr id="' . ($imgId) . '" name="Picture ' . ($imgId) . '"/><xdr:cNvPicPr/></xdr:nvPicPr>'
                    . '<xdr:blipFill><a:blip r:embed="' . $relKey . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                    . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
                    . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                    . '</xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
            }
        }
    }

    $hasDrawing = $anchors !== '';
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<cols><col min="1" max="3" width="16" customWidth="1"/><col min="4" max="4" width="24" customWidth="1"/>'
        . '<col min="5" max="6" width="20" customWidth="1"/><col min="7" max="8" width="14" customWidth="1"/>'
        . '<col min="9" max="11" width="14" customWidth="1"/></cols>'
        . '<sheetData>' . $sheetRows . '</sheetData>'
        . ($hasDrawing ? '<drawing r:id="rId1"/>' : '')
        . '</worksheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Default Extension="jpg" ContentType="image/jpeg"/>'
        . '<Default Extension="jpeg" ContentType="image/jpeg"/>'
        . '<Default Extension="png" ContentType="image/png"/>'
        . '<Default Extension="gif" ContentType="image/gif"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . ($hasDrawing ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '')
        . '</Types>';

    $files = array(
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="人员资料" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="宋体"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf xfId="0"/></cellXfs>'
            . '</styleSheet>',
        'xl/worksheets/sheet1.xml' => $sheet,
    );

    if ($hasDrawing) {
        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
            . '</Relationships>';
        $files['xl/worksheets/_rels/sheet1.xml.rels'] = $relsXml;

        $files['xl/drawings/drawing1.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"'
            . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . $anchors . '</xdr:wsDr>';

        $drawRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($drawRels as $key => $fileName) {
            $drawRelsXml .= '<Relationship Id="' . $key . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $fileName . '"/>';
        }
        $drawRelsXml .= '</Relationships>';
        $files['xl/drawings/_rels/drawing1.xml.rels'] = $drawRelsXml;

        foreach ($media as $fileName => $bytes) {
            $files['xl/media/' . $fileName] = $bytes;
        }
    }

    return zip_bytes($files);
}

/* Word 表格单元格 */
function wcell($text, $bold = false)
{
    return '<w:tc><w:p><w:r>' . ($bold ? '<w:rPr><w:b/></w:rPr>' : '')
        . '<w:t xml:space="preserve">' . xesc($text) . '</w:t></w:r></w:p></w:tc>';
}

function wtable_borders()
{
    return '<w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblBorders>'
        . '<w:top w:val="single" w:sz="4" w:color="999999"/>'
        . '<w:left w:val="single" w:sz="4" w:color="999999"/>'
        . '<w:bottom w:val="single" w:sz="4" w:color="999999"/>'
        . '<w:right w:val="single" w:sz="4" w:color="999999"/>'
        . '<w:insideH w:val="single" w:sz="4" w:color="999999"/>'
        . '<w:insideV w:val="single" w:sz="4" w:color="999999"/>'
        . '</w:tblBorders></w:tblPr>';
}

/**
 * Word：一人一页，资料 + 三张照片
 */
function build_docx($people)
{
    $media = array();
    $rels = '';
    $rid = 0;
    $imgId = 0;
    $body = '';

    $imageXml = function ($abs, &$media, &$rels, &$rid, &$imgId) {
        $info = @getimagesize($abs);
        if (!$info) { return ''; }
        $ext = img_ext($info[2]);
        if ($ext === '') { return ''; }
        $fileName = 'image' . (++$imgId) . '.' . $ext;
        $bytes = @file_get_contents($abs);
        if ($bytes === false) { return ''; }
        $media[$fileName] = $bytes;
        $relId = 'rId' . (++$rid);
        $rels .= '<Relationship Id="' . $relId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $fileName . '"/>';

        $maxW = 1944000; // 5.4cm
        $maxH = 2232000; // 6.2cm
        $cx = $maxW;
        $cy = (int)round($info[1] * $maxW / $info[0]);
        if ($cy > $maxH) {
            $cy = $maxH;
            $cx = (int)round($info[0] * $maxH / $info[1]);
        }
        return '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<wp:docPr id="' . ($imgId) . '" name="Photo ' . ($imgId) . '"/>'
            . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic><pic:nvPicPr><pic:cNvPr id="' . ($imgId) . '" name="p' . ($imgId) . '"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $relId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            . '</a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
    };

    foreach ($people as $pi => $p) {
        if ($pi > 0) {
            $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        }
        $body .= '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr>'
            . '<w:t>人员资料 · ' . xesc($p['name']) . '</w:t></w:r></w:p>';

        $body .= '<w:tbl>' . wtable_borders();
        foreach (array_chunk($p['fields'], 2) as $pair) {
            $body .= '<w:tr>';
            $body .= wcell($pair[0][0], true) . wcell((string)$pair[0][1]);
            if (isset($pair[1])) {
                $body .= wcell($pair[1][0], true) . wcell((string)$pair[1][1]);
            } else {
                $body .= wcell('', true) . wcell('');
            }
            $body .= '</w:tr>';
        }
        $body .= '</w:tbl>';

        $body .= '<w:p/>';
        $body .= '<w:tbl>' . wtable_borders();
        $labels = array();
        foreach ($p['photos'] as $ph) { $labels[] = $ph['label']; }
        $body .= '<w:tr>';
        foreach ($labels as $label) { $body .= wcell($label, true); }
        $body .= '</w:tr><w:tr>';

        foreach ($p['photos'] as $ph) {
            $img = $ph['path'] !== '' ? $imageXml($ph['path'], $media, $rels, $rid, $imgId) : '';
            if ($img === '') {
                $img = '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:t>未上传</w:t></w:r></w:p>';
            }
            $body .= '<w:tc>' . $img . '</w:tc>';
        }
        $body .= '</w:tr></w:tbl>';
    }

    $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
        . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
        . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
        . ' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<w:body>' . $body . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="851" w:footer="992" w:gutter="0"/></w:sectPr>'
        . '</w:body></w:document>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Default Extension="jpg" ContentType="image/jpeg"/>'
        . '<Default Extension="jpeg" ContentType="image/jpeg"/>'
        . '<Default Extension="png" ContentType="image/png"/>'
        . '<Default Extension="gif" ContentType="image/gif"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rIdDoc" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';

    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>';

    $files = array(
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $relsXml,
        'word/document.xml' => $document,
        'word/_rels/document.xml.rels' => $docRels,
    );
    foreach ($media as $fileName => $bytes) {
        $files['word/media/' . $fileName] = $bytes;
    }
    return zip_bytes($files);
}

function send_download($data, $mime, $asciiName, $cnName)
{
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($data));
    header('Content-Disposition: attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($cnName));
    header('Cache-Control: no-store');
    echo $data;
    exit;
}

if ($format === 'excel') {
    $data = build_xlsx($headers, $rows, $photosByRow);
    if ($data === '') { header('HTTP/1.1 500 Internal Server Error'); echo '导出失败'; exit; }
    send_download($data, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $asciiName, $cnName);
}

if ($format === 'word') {
    $data = build_docx($people);
    if ($data === '') { header('HTTP/1.1 500 Internal Server Error'); echo '导出失败'; exit; }
    send_download($data, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', $asciiName, $cnName);
}

/* ---------- PDF：纯 PHP 生成，嵌入系统中文字体 ---------- */
require __DIR__ . '/../inc/pdf.php';

$fontPath = pdf_font_path();

if ($fontPath === '') {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PDF 生成失败：服务器缺少中文字体，请改用 Excel 或 Word 导出。';
    exit;
}

try {
    $pdf = new SimplePdfCjk($fontPath);
    $data = $pdf->buildMemberPages('人员资料', '导出时间：' . date('Y-m-d H:i'), $people)->output();
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PDF 生成失败：' . $e->getMessage();
    exit;
}

send_download($data, 'application/pdf', $asciiName, $cnName);
